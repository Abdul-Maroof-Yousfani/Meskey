<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\LoanDocument;
use App\Models\Finance\LoanSettlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

// Loan > SBP Documentation: upload documents against disbursements that are fully settled (nothing left to pay)
class LoanDocumentController extends Controller
{
    public function index()
    {
        return view('management.finance.loan_document.index');
    }

    public function getList(Request $request)
    {
        $search = trim((string) $request->search);

        $rows = LoanSettlement::with(['bank', 'loanType', 'repayments'])
            ->withCount('documents')
            ->where('company_id', $request->company_id)
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . $search . '%';
                $q->where(function ($sq) use ($term, $search) {
                    $sq->where('loan_amount', 'like', $term)
                        ->orWhereHas('bank', fn ($bq) => $bq->where('name', 'like', $term)->orWhere('short_name', 'like', $term));
                    if (ctype_digit(ltrim($search, '#'))) {
                        $sq->orWhere('id', (int) ltrim($search, '#'));
                    }
                });
            })
            ->latest('disbursement_date')
            ->latest('id')
            ->get()
            // Only disbursements with nothing left to pay (principal and interest both 0)
            ->map(function ($d) {
                $schedule = $d->buildSchedule($d->repayments);
                $d->settled_on = $schedule['last_date'];
                $d->total_paid = round($schedule['principal_paid_total'] + $schedule['interest_paid_total'] + $schedule['exchange_diff_total'], 2);
                $d->is_settled = $schedule['principal_outstanding'] <= 0.004 && $schedule['interest_till_end'] <= 0.004;
                $d->status = $d->loanStatus($schedule);
                return $d;
            })
            // Only loan types that close after SBP documentation (Loan Type > Loan Closes On)
            ->filter(fn ($d) => $d->is_settled && $d->loanType && $d->loanType->requiresSbpDocumentation())
            ->values();

        $perPage = (int) $request->input('per_page', 25);
        $page = max(1, (int) $request->input('page', 1));
        $disbursements = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('management.finance.loan_document.getList', compact('disbursements'));
    }

    // Side panel: disbursement detail + its documents + upload form
    public function show(Request $request, $id)
    {
        $disbursement = $this->settledDisbursement($request, $id);
        $documents = $disbursement->documents()->with('uploader')->latest('id')->get();
        $schedule = $disbursement->buildSchedule();

        return view('management.finance.loan_document.show', compact('disbursement', 'documents', 'schedule'));
    }

    public function store(Request $request, $id): JsonResponse
    {
        $disbursement = $this->settledDisbursement($request, $id);
        abort_if($disbursement->isClosed(), 422, 'This loan is closed. New documents cannot be added.');

        $rows = $this->uploadRows($request);
        $this->validateRows($rows);

        $saved = [];
        $stored = [];

        try {
            DB::transaction(function () use ($rows, $disbursement, &$saved, &$stored) {
                foreach ($rows as $row) {
                    foreach ($row['files'] as $file) {
                        $original = $file->getClientOriginalName();
                        $name = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
                        $path = $file->storeAs('loan_documents/' . $disbursement->id, $name, 'public');
                        $stored[] = $path;

                        $saved[] = LoanDocument::create([
                            'company_id' => $disbursement->company_id,
                            'loan_settlement_id' => $disbursement->id,
                            'title' => $row['title'],
                            'file_path' => 'storage/' . $path,
                            'file_name' => $original,
                            'file_type' => $file->getClientMimeType(),
                            'file_size' => $file->getSize(),
                            'uploaded_by' => auth()->user()->id,
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            // Remove what was written. Rows are deleted by hand too: on MyISAM tables
            // DB::transaction does not roll back.
            foreach ($saved as $doc) {
                LoanDocument::whereKey($doc->id)->delete();
            }
            foreach ($stored as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        // Rows for the panel's document list (JS adds them at the top, modal stays open)
        $html = '';
        foreach (array_reverse($saved) as $doc) {
            $doc->setRelation('uploader', auth()->user());
            $html .= view('management.finance.loan_document._doc_row', ['doc' => $doc, 'closed' => false])->render();
        }

        return response()->json([
            'success' => count($saved) . ' document(s) uploaded successfully.',
            'html' => $html,
            'count' => count($saved),
        ], 201);
    }

    public function destroy(Request $request, $documentId): JsonResponse
    {
        $document = LoanDocument::with('disbursement')->where('company_id', $request->company_id)->findOrFail($documentId);
        abort_if($document->disbursement && $document->disbursement->isClosed(), 422, 'This loan is closed. Documents cannot be deleted.');

        Storage::disk('public')->delete($document->disk_path);
        $document->delete();

        return response()->json(['success' => 'Document deleted successfully.']);
    }

    // "Close Loan": SBP documentation done, documents are locked from now on
    public function close(Request $request, $id): JsonResponse
    {
        $disbursement = $this->settledDisbursement($request, $id);
        abort_if($disbursement->isClosed(), 422, 'This loan is already closed.');
        abort_unless($disbursement->documents()->exists(), 422, 'Upload at least one document before closing the loan.');

        $disbursement->update(['is_close' => true]);

        return response()->json(['success' => 'Loan closed successfully.']);
    }

    /**
     * Upload form rows (Add More): items[i][title] + items[i][files][].
     * A row with no title and no file (extra "Add More" left empty) is skipped.
     *
     * @return array<int, array{row: int, title: ?string, files: array}>
     */
    private function uploadRows(Request $request): array
    {
        $inputs = (array) $request->input('items', []);
        $uploads = (array) $request->file('items', []);
        $indexes = array_unique(array_merge(array_keys($inputs), array_keys($uploads)));
        sort($indexes);

        $rows = [];
        foreach (array_values($indexes) as $position => $i) {
            $title = trim((string) ($inputs[$i]['title'] ?? ''));
            $files = array_values(array_filter((array) ($uploads[$i]['files'] ?? [])));
            if ($title === '' && !$files) {
                continue;
            }
            // same number the form shows ("Document 1, 2, ...")
            $rows[] = ['row' => $position + 1, 'title' => $title !== '' ? $title : null, 'files' => $files];
        }

        return $rows;
    }

    private function validateRows(array $rows): void
    {
        $attributes = [];
        foreach ($rows as $i => $row) {
            $attributes["items.$i.title"] = 'Document ' . $row['row'] . ' title';
            $attributes["items.$i.files"] = 'Document ' . $row['row'];
            foreach ($row['files'] as $j => $file) {
                $attributes["items.$i.files.$j"] = 'Document ' . $row['row'] . ' (' . $file->getClientOriginalName() . ')';
            }
        }

        Validator::make(['items' => $rows], [
            'items' => 'required|array|min:1',
            'items.*.title' => 'nullable|string|max:255',
            'items.*.files' => 'required|array|min:1',
            'items.*.files.*' => 'file|mimes:jpeg,jpg,png,pdf,doc,docx,xls,xlsx|max:10240',
        ], [
            'items.required' => 'Please select at least one document.',
            'items.*.files.required' => ':attribute: please select a file.',
            'items.*.files.*.mimes' => ':attribute: only JPG, PNG, PDF, Word and Excel files are allowed.',
            'items.*.files.*.max' => ':attribute: each file must be 10 MB or less.',
            'items.*.files.*.file' => ':attribute: file could not be uploaded.',
            'items.*.title.max' => ':attribute may not be longer than 255 characters.',
        ], $attributes)->validate();
    }

    // Disbursement of this company that is fully settled, else 404 / error
    private function settledDisbursement(Request $request, $id): LoanSettlement
    {
        $disbursement = LoanSettlement::with(['bank', 'loanType', 'loanRequest'])
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        abort_unless(
            $disbursement->loanType && $disbursement->loanType->requiresSbpDocumentation(),
            422,
            'This loan type closes after settlement, it does not need SBP documentation.'
        );
        abort_unless($disbursement->isFullySettled(), 422, 'This disbursement is not fully settled yet.');

        return $disbursement;
    }
}
