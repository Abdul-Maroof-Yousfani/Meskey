<?php

namespace App\Http\Controllers\API\Sales;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Tickets, ticket details, store and list for a QC step. Sales QC and Dispatch QC extend it. */
abstract class QcApiController extends Controller
{
    use SalesApiAccess, TicketOrders;

    /** Ticket data and saving go through the web controller, so both follow the same rules. */
    public function __construct(private Controller $web, string $permission, private string $label)
    {
        $this->requirePermission($permission, $label);
    }

    /** Tickets this QC can be made for. */
    abstract protected function tickets(): Builder;

    /** Saved QCs of this step. */
    abstract protected function qcs(): Builder;

    abstract protected function qcStatus(Model $qc): string;

    public function availableTickets()
    {
        $tickets = $this->availableTicketsQuery()
            ->with([
                'deliveryOrders.customer',
                'saleOrders.customer',
                'loadingProgram.deliveryOrder.customer',
                'loadingProgram.saleOrder.customer',
            ])
            ->latest('id')
            ->get()
            ->map(fn($ticket) => [
                'id' => $ticket->id,
                'transaction_number' => $ticket->transaction_number,
                'truck_number' => $ticket->truck_number,
                'party_name' => $ticket->party_name,
            ]);

        return ApiResponse::success($tickets, 'Available tickets fetched successfully');
    }

    /** Orders of the selected ticket. */
    public function ticketDetails(int $id)
    {
        $ticket = $this->availableTicketsQuery()->find($id);
        if (!$ticket) {
            return ApiResponse::error("Ticket not found or not available for a {$this->label}", 404);
        }

        return ApiResponse::success([
            'loading_program_item_id' => $ticket->id,
            'transaction_number' => $ticket->transaction_number,
            'truck_number' => $ticket->truck_number,
            'orders' => array_map(fn($order) => [
                'type' => $order['type'],
                'number' => $order['number'],
                'is_dummy' => (bool) ($order['is_auto'] ?? false),
                'customer' => $order['customer'],
                'commodity' => $order['commodity'],
                'so_qty' => (float) $order['so_qty'],
                'do_qty' => (float) $order['do_qty'],
                'factories' => $order['factory_names'],
                'galas' => $order['gala_names'],
            ], $this->ticketData($id)['orders']),
        ], 'Ticket details fetched successfully');
    }

    /** Send as multipart/form-data when there are attachments. */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'loading_program_item_id' => 'required|integer',
            'status' => 'required|in:accept,reject',
            'qc_remarks' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:jpeg,jpg,png,pdf,doc,docx|max:10240',
        ]);

        if ($validator->fails()) {
            return ApiResponse::validationError($validator->errors());
        }

        $ticketId = (int) $request->loading_program_item_id;
        if (!$this->availableTicketsQuery()->whereKey($ticketId)->exists()) {
            return ApiResponse::validationError([
                'loading_program_item_id' => ["This ticket is not available for a {$this->label}."],
            ]);
        }

        // Everything except the user's own inputs comes from the ticket
        $data = $this->ticketData($ticketId);

        $response = $this->web->store(new Request([
            'loading_program_item_id' => $ticketId,
            'status' => $request->status,
            'qc_remarks' => $request->qc_remarks,
            'customer' => $data['customer'],
            'commodity' => $data['commodity'],
            'so_qty' => $data['so_qty'],
            'do_qty' => $data['do_qty'],
            'factory' => implode(', ', $data['factory_names']),
            'gala' => implode(', ', $data['gala_names']),
            'company_id' => auth()->user()->current_company_id,
        ], files: array_filter(['attachments' => $request->file('attachments')])));

        $result = $response->getData(true);

        if (isset($result['errors'])) {
            return ApiResponse::validationError(array_map(fn($messages) => (array) $messages, $result['errors']));
        }
        if (!$response->isSuccessful()) {
            return ApiResponse::error($result['error'] ?? "Failed to create {$this->label}.", $response->status());
        }

        $qc = $this->qcs()->with($this->listRelations())->find($result['data']['id']);

        return ApiResponse::success($this->formatQc($qc), "{$this->label} created successfully", 201);
    }

    /** QCs, newest first. Accepts search, page and per_page. */
    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $qcs = $this->qcs()->with($this->listRelations())
            ->when(!$this->isSuperAdmin(), function ($query) {
                $query->whereHas('loadingProgramItem', function ($q) {
                    $q->whereIn('arrival_location_id', $this->userArrivalLocations());
                });
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                $query->where(function ($sq) use ($searchTerm) {
                    $sq->whereHas('loadingProgramItem', function ($q) use ($searchTerm) {
                        $q->where('transaction_number', 'like', $searchTerm)
                            ->orWhere('truck_number', 'like', $searchTerm);
                    })
                        ->orWhere('customer', 'like', $searchTerm)
                        ->orWhere('commodity', 'like', $searchTerm);
                });
            })
            ->latest()
            ->latest('id')
            ->paginate($perPage);

        return ApiResponse::success([
            'records' => $qcs->getCollection()->map(fn($qc) => $this->formatQc($qc)),
            'pagination' => [
                'current_page' => $qcs->currentPage(),
                'last_page' => $qcs->lastPage(),
                'per_page' => $qcs->perPage(),
                'total' => $qcs->total(),
            ],
        ], "{$this->label}s fetched successfully");
    }

    private function availableTicketsQuery()
    {
        return $this->tickets()
            ->when(!$this->isSuperAdmin(), function ($query) {
                $query->whereIn('arrival_location_id', $this->userArrivalLocations());
            });
    }

    private function ticketData(int $ticketId): array
    {
        $response = $this->web->getTicketRelatedData(new Request(['loading_program_item_id' => $ticketId]));

        return $response->getData(true)['data'];
    }

    private function listRelations(): array
    {
        return ['attachments', ...$this->orderRelations()];
    }

    private function formatQc(Model $qc): array
    {
        return [
            'id' => $qc->id,
            'loading_program_item_id' => $qc->loading_program_item_id,
            'transaction_number' => $qc->loadingProgramItem?->transaction_number,
            'truck_number' => $qc->loadingProgramItem?->truck_number,
            'customer' => $qc->customer,
            'commodity' => $qc->commodity,
            'so_qty' => (float) $qc->so_qty,
            'do_qty' => $this->totalDoQty($qc->loadingProgramItem, $qc->do_qty),
            'factory' => $qc->factory,
            'gala' => $qc->gala,
            'qc_remarks' => $qc->qc_remarks,
            'status' => $this->qcStatus($qc),
            'attachments' => $qc->attachments->map(fn($file) => [
                'name' => $file->file_name,
                'type' => $file->file_type,
                'url' => url($file->file_path),
            ]),
            'created_at' => $qc->created_at->format('Y-m-d H:i:s'),
            'orders' => $this->formatOrders($qc->loadingProgramItem),
        ];
    }
}
