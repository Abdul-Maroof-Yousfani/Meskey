<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\ForwardBooking;
use App\Models\Finance\ForwardBookingRealization;
use App\Models\Finance\ForwardBookingRealizationEform;
use App\Models\Finance\ForwardBookingRealizationLine;
use App\Models\Sales\PaymentIntimation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ForwardBookingRealizationController extends Controller
{
    /** Value of the "Self" choice: exchange rate typed without a forward booking. */
    public const SELF = 'self';

    /** Booking Realization list: one row per realization. ?booking_id= (or "self") pre-sets the booking filter. */
    public function index(Request $request)
    {
        $realizations = ForwardBookingRealization::forCurrentCompany()
            ->with(['eforms', 'lines.booking.bankAccount', 'adjustments', 'receiptVoucher:id,unique_no'])
            ->orderByDesc('realization_date')
            ->orderByDesc('id')
            ->get();

        // Booking filter: bookings that have realizations (plus the one asked for), and Self when used.
        $usedBookingIds = $realizations->flatMap(fn ($r) => $r->lines->pluck('forward_booking_id'))->filter()->unique();
        $bookings = ForwardBooking::forCurrentCompany()
            ->where(fn ($q) => $q->whereIn('id', $usedBookingIds)->orWhere('id', (int) $request->booking_id))
            ->orderByDesc('booking_date')->orderByDesc('id')
            ->get(['id', 'booking_no', 'contract_no', 'currency']);
        $hasSelf = $realizations->contains(fn ($r) => $r->lines->contains(fn ($line) => !$line->forward_booking_id));

        $selectedBooking = $request->booking_id === self::SELF
            ? self::SELF
            : ($bookings->contains('id', (int) $request->booking_id) ? (string) (int) $request->booking_id : '');

        return view('management.finance.forward_booking.realization', compact('realizations', 'bookings', 'hasSelf', 'selectedBooking'));
    }

    /** View modal of one realization, with its letter printed from there. */
    public function show($id)
    {
        $realization = ForwardBookingRealization::forCurrentCompany()
            ->with(['eforms.bankAccount', 'lines.booking.bankAccount', 'adjustments.bankAccount', 'receiptVoucher:id,unique_no', 'createdBy'])
            ->findOrFail($id);

        return view('management.finance.forward_booking.partials.realization-view', compact('realization'));
    }

    public function modal(Request $request, $mode, $id = null)
    {
        if ($mode === 'edit') {
            $realization = ForwardBookingRealization::forCurrentCompany()->with(['eforms.bankAccount', 'lines', 'adjustments'])->findOrFail($id);
        } else {
            $realization = new ForwardBookingRealization(['realization_date' => now()]);
        }

        $ownLines = $realization->exists ? $realization->lines : collect();

        // While editing, this realization's own lines are still available to their bookings.
        // Fully realized and closed out bookings are left out, unless this realization already uses them.
        $bookings = ForwardBooking::forCurrentCompany()->withTotals()->with('bankAccount')
            ->orderByDesc('booking_date')->orderByDesc('id')->get()
            ->map(function (ForwardBooking $booking) use ($ownLines) {
                $own = (float) $ownLines->where('forward_booking_id', $booking->id)->sum('amount');
                $booking->setAttribute('available_amount', $booking->is_closed_out ? 0 : round($booking->remaining + $own, 2));

                return $booking;
            })
            ->filter(fn ($booking) => $booking->available_amount > 0 || $ownLines->contains('forward_booking_id', $booking->id))
            ->map(function (ForwardBooking $booking) {
                return [
                    'id' => $booking->id,
                    'label' => $booking->booking_no . ($booking->contract_no ? ' | ' . $booking->contract_no : ''),
                    'bank_label' => $booking->bank_label,
                    'currency' => $booking->currency,
                    'bank_id' => $booking->bank_id ? (int) $booking->bank_id : null,
                    'from' => $booking->option_date->format('Y-m-d'),
                    'to' => $booking->expiry_date->format('Y-m-d'),
                    'period' => $booking->option_date->format('d-M-Y') . ' to ' . $booking->expiry_date->format('d-M-Y'),
                    'rate' => (float) $booking->rate,
                    'available' => $booking->available_amount,
                ];
            })
            ->values();

        $lines = $ownLines->map(fn ($line) => [
            'payment_intimation_id' => $line->payment_intimation_id,
            'forward_booking_id' => $line->forward_booking_id ?: self::SELF,
            'amount' => (float) $line->amount,
            'rate' => (float) $line->rate,
            'rate_detail' => $line->rate_detail,
            'charges' => $line->charges !== null ? (float) $line->charges : null,
        ])->values()->all()
            ?: [['forward_booking_id' => $request->booking_id ?: '']];

        $adjustments = $realization->adjustments->map(fn ($adjustment) => [
            'payment_intimation_id' => $adjustment->payment_intimation_id,
            'bank_id' => $adjustment->bank_id,
            'amount' => (float) $adjustment->amount,
            'detail' => $adjustment->detail,
        ])->values()->all();

        // New realization opened from a booking: today, pulled inside that booking's dates so it stays listed.
        $realizationDate = $realization->realization_date?->format('Y-m-d') ?? now()->format('Y-m-d');
        if (!$realization->exists && ($picked = $bookings->firstWhere('id', (int) $request->booking_id))) {
            $realizationDate = min(max($realizationDate, $picked['from']), $picked['to']);
        }

        return view('management.finance.forward_booking.partials.realization-form', [
            'mode' => $mode,
            'realization' => $realization,
            'realizationDate' => $realizationDate,
            'eforms' => array_values(self::intimationOptions($realization)),
            'selectedEforms' => $realization->eforms->pluck('payment_intimation_id')->map(fn ($id) => (int) $id)->values()->all(),
            'bookings' => $bookings,
            'lines' => $lines,
            'adjustments' => $adjustments,
            'banks' => ForwardBookingController::banks(),
        ]);
    }

    public function store(Request $request)
    {
        $realization = new ForwardBookingRealization([
            'company_id' => getCurrentCompany()?->id,
            'created_by' => auth()->user()?->id,
        ]);

        $this->save($request, $realization);

        return response()->json([
            'success' => 'Realization saved successfully.',
            'redirect' => route('forward-booking.realization.index'),
        ]);
    }

    public function update(Request $request, $id)
    {
        $realization = ForwardBookingRealization::forCurrentCompany()->with(['eforms.bankAccount', 'lines.booking'])->findOrFail($id);
        $this->ensureEditable($realization);
        $realization->updated_by = auth()->user()?->id;

        $this->save($request, $realization);

        return response()->json([
            'success' => 'Realization updated successfully.',
            'redirect' => route('forward-booking.realization.index'),
        ]);
    }

    public function destroy($id)
    {
        $realization = ForwardBookingRealization::forCurrentCompany()->with('lines.booking')->findOrFail($id);

        try {
            $this->ensureEditable($realization);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        }

        DB::transaction(function () use ($realization) {
            $realization->lines()->delete();
            $realization->adjustments()->delete();
            $realization->eforms()->delete();
            $realization->delete();
        });

        return response()->json(['success' => true, 'message' => 'Realization deleted.']);
    }

    /** Letter to the bank. ?embed=1 hides its print bar (printed from the view modal). */
    public function letter(Request $request, $id)
    {
        $realization = ForwardBookingRealization::forCurrentCompany()
            ->with(['eforms.bankAccount', 'lines.booking.bankAccount', 'adjustments.bankAccount'])
            ->findOrFail($id);

        $booking = $realization->lines->first(fn ($line) => $line->booking)?->booking;
        $eformBank = $realization->eforms->first(fn ($eform) => $eform->bankAccount)?->bankAccount;

        return view('management.finance.forward_booking.realization-letter', [
            'realization' => $realization,
            'eforms' => $realization->eforms->keyBy('payment_intimation_id'),
            'lines' => $realization->lines,
            'adjustments' => $realization->adjustments,
            // To the bank of the booking the proceeds are converted against; Self only: the bank the payment came in.
            'bankLabel' => $booking?->bank_label
                ?? ($eformBank ? trim($eformBank->bank_name . ($eformBank->branch ? ', ' . $eformBank->branch : '')) : null),
            'bankAddress' => $booking ? $booking->bank_address : $eformBank?->bank_address,
            'company' => getCurrentCompany(),
            'embed' => $request->boolean('embed'),
        ]);
    }

    /**
     * Verified export payment intimations with an amount still left, keyed by intimation id.
     * Left = intimation amount - what other realizations used, so one intimation is used over
     * several realizations until it reaches zero. The realization's own intimations are always
     * included, with their saved remarks.
     */
    public static function intimationOptions(?ForwardBookingRealization $realization = null): array
    {
        $company = getCurrentCompany();
        $exceptId = $realization?->id;

        $used = ForwardBookingRealizationEform::query()
            ->whereHas('realization', fn ($q) => $q->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId)))
            ->groupBy('payment_intimation_id')
            ->selectRaw('payment_intimation_id, SUM(amount) as used')
            ->pluck('used', 'payment_intimation_id');

        $own = $realization?->exists ? $realization->eforms->keyBy('payment_intimation_id') : collect();

        $options = PaymentIntimation::ofType(PaymentIntimation::TYPE_EXPORT)
            ->where('status', 'verified')
            ->when($company, function ($query, $company) {
                // Older intimations were saved without company_id.
                $query->where(fn ($q) => $q->where('company_id', $company->id)->orWhereNull('company_id'));
            })
            ->with(['customer:id,name', 'formEs.exportOrder.currency', 'bank_relation:id,bank_name,branch'])
            ->latest()
            ->get()
            ->map(function (PaymentIntimation $intimation) use ($used, $own) {
                $total = round((float) $intimation->payment_deposit, 2);
                $left = round($total - (float) ($used[$intimation->id] ?? 0), 2);

                return self::intimationSnapshot($intimation) + [
                    'total' => $total,
                    'available' => max($left, 0),
                    'remarks' => (string) ($own->get($intimation->id)?->remarks ?? ''),
                ];
            })
            ->filter(fn ($option) => $option['available'] > 0 || $own->has($option['payment_intimation_id']))
            ->keyBy('payment_intimation_id');

        // Own intimations no longer verified keep their saved snapshot, limited to what they used here.
        foreach ($own as $piId => $eform) {
            if (!$options->has($piId)) {
                $bank = $eform->bankAccount;
                $options->put((int) $piId, [
                    'payment_intimation_id' => (int) $piId,
                    'reference' => $eform->reference,
                    'sub_reference' => $eform->sub_reference,
                    'form_e_no' => $eform->form_e_no,
                    'currency' => (string) $eform->currency,
                    'bank_id' => $eform->bank_id ? (int) $eform->bank_id : null,
                    'bank_label' => $bank ? trim($bank->bank_name . ($bank->branch ? ' - ' . $bank->branch : '')) : '-',
                    'total' => (float) ($eform->total_amount ?? $eform->amount),
                    'available' => (float) $eform->amount,
                    'remarks' => (string) $eform->remarks,
                ]);
            }
        }

        return $options->all();
    }

    private static function intimationSnapshot(PaymentIntimation $intimation): array
    {
        $formENos = $intimation->formEs->map(fn ($formE) => $formE->form_e_no ?: 'Form-E #' . $formE->id)->implode(', ');
        $bank = $intimation->bank_relation;

        return [
            'payment_intimation_id' => $intimation->id,
            'reference' => 'Form-E ' . ($formENos ?: 'N/A'),
            'sub_reference' => trim(($intimation->customer->name ?? 'N/A') . ' | PI #' . $intimation->id
                . ' | ' . $intimation->created_at?->format('d-M-Y')),
            'form_e_no' => $formENos,
            'currency' => (string) ($intimation->export_currency ?? ''),
            'bank_id' => $intimation->bank_id ? (int) $intimation->bank_id : null,
            'bank_label' => $bank ? trim($bank->bank_name . ($bank->branch ? ' - ' . $bank->branch : '')) : '-',
        ];
    }

    /** Lines on a closed out booking are final. */
    private function ensureEditable(ForwardBookingRealization $realization): void
    {
        $closed = $realization->lines->pluck('booking')->filter(fn ($booking) => $booking?->is_closed_out);

        if ($closed->isNotEmpty()) {
            throw ValidationException::withMessages([
                'lines' => 'Booking ' . $closed->pluck('booking_no')->implode(', ') . ' is closed out, so this realization cannot be changed.',
            ]);
        }
    }

    /**
     * Validates and saves the realization with its E-Forms, lines and adjustments.
     * Returns the first line's booking id (or "self") to open on the realization page.
     */
    private function save(Request $request, ForwardBookingRealization $realization): int|string
    {
        $request->validate([
            'realization_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'eforms' => ['required', 'array', 'min:1'],
            'eforms.*.payment_intimation_id' => ['required', 'integer', 'distinct'],
            'eforms.*.remarks' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.payment_intimation_id' => ['required', 'integer'],
            'lines.*.forward_booking_id' => ['required', 'string'],
            'lines.*.amount' => ['required', 'numeric', 'gt:0'],
            'lines.*.rate' => ['required', 'numeric', 'gt:0'],
            'lines.*.rate_detail' => ['nullable', 'string', 'max:255'],
            'lines.*.charges' => ['nullable', 'numeric', 'min:0'],
            'adjustments' => ['nullable', 'array'],
            'adjustments.*.payment_intimation_id' => ['required', 'integer'],
            'adjustments.*.bank_id' => ['required', 'integer'],
            'adjustments.*.amount' => ['required', 'numeric', 'gt:0'],
            'adjustments.*.detail' => ['nullable', 'string', 'max:255'],
        ], [
            'eforms.required' => 'Select at least one E-Form.',
            'lines.*.payment_intimation_id.required' => 'Select the E-Form on every exchange rate line.',
            'lines.*.forward_booking_id.required' => 'Select a forward booking (or Self) on every exchange rate line.',
        ]);

        $date = $request->realization_date;
        $adjustmentRows = collect($request->input('adjustments', []))->values();
        $errors = [];

        // ---- E-Forms: verified intimations with an amount left, all in one currency ----
        $options = self::intimationOptions($realization);
        $eforms = collect($request->input('eforms'))->values()->map(function ($row) use ($options) {
            $piId = (int) $row['payment_intimation_id'];

            if (!isset($options[$piId])) {
                throw ValidationException::withMessages([
                    'eforms' => "Payment intimation #{$piId} is not verified or has no amount left.",
                ]);
            }

            return $options[$piId] + ['remarks_input' => $row['remarks'] ?? null];
        })->keyBy('payment_intimation_id');

        $currencies = $eforms->pluck('currency')->unique()->values();
        if ($currencies->count() > 1) {
            throw ValidationException::withMessages([
                'eforms' => 'Select E-Forms of one currency only (' . $currencies->implode(' / ') . ' selected).',
            ]);
        }
        $currency = (string) $currencies->first();

        // ---- Lines: from a selected E-Form, against a booking (or Self) ----
        $ownLines = $realization->exists ? $realization->lines : collect();
        $requestLines = collect($request->input('lines'))->values();
        $bookingIds = $requestLines->pluck('forward_booking_id')->reject(fn ($id) => $id === self::SELF)->map(fn ($id) => (int) $id);
        $bookings = ForwardBooking::forCurrentCompany()->withTotals()->whereIn('id', $bookingIds)->get()->keyBy('id');

        $lineRows = $requestLines->map(function ($row, $index) use ($eforms, $bookings, &$errors) {
            $no = 'Line ' . ($index + 1);
            $eform = $eforms->get((int) $row['payment_intimation_id']);
            $isSelf = $row['forward_booking_id'] === self::SELF;
            $booking = $isSelf ? null : $bookings->get((int) $row['forward_booking_id']);

            if (!$eform) {
                $errors['lines'][] = "{$no}: select one of the E-Forms above.";
            }
            if (!$isSelf && !$booking) {
                $errors['lines'][] = "{$no}: selected forward booking was not found.";
            }

            // Charges only when the booking is with another bank than the one the payment came in.
            $needsCharges = $booking && $eform && (int) $booking->bank_id !== (int) $eform['bank_id'];

            return [
                'payment_intimation_id' => (int) $row['payment_intimation_id'],
                'forward_booking_id' => $booking?->id,
                'amount' => round((float) $row['amount'], 2),
                'rate' => $row['rate'],
                'rate_detail' => $row['rate_detail'] ?? null,
                'charges' => $needsCharges && ($row['charges'] ?? '') !== '' && $row['charges'] !== null ? round((float) $row['charges'], 2) : null,
            ];
        });

        // ---- Bookings: same currency, valid on the realization date, within the available amount ----
        foreach ($lineRows->whereNotNull('forward_booking_id')->groupBy('forward_booking_id') as $bookingId => $rows) {
            $booking = $bookings[$bookingId];

            if ($booking->is_closed_out) {
                $errors['lines'][] = "Booking {$booking->booking_no} is closed out.";
                continue;
            }
            if ($booking->currency !== $currency) {
                $errors['lines'][] = "Booking {$booking->booking_no} is in {$booking->currency}; the E-Forms are in {$currency}.";
            }
            if ($date < $booking->option_date->format('Y-m-d') || $date > $booking->expiry_date->format('Y-m-d')) {
                $errors['lines'][] = "Booking {$booking->booking_no} is valid from its option date " . $booking->option_date->format('d-M-Y')
                    . ' to ' . $booking->expiry_date->format('d-M-Y') . ', not on the realization date.';
            }

            $limit = $booking->remaining + (float) $ownLines->where('forward_booking_id', $booking->id)->sum('amount');
            $usedAmount = (float) $rows->sum('amount');

            if (round($usedAmount, 2) > round($limit, 2)) {
                $errors['lines'][] = "Booking {$booking->booking_no}: " . number_format($usedAmount, 2)
                    . ' is more than its available amount ' . number_format($limit, 2) . " {$booking->currency}.";
            }
        }

        // ---- Adjustments: against a selected E-Form, to an active bank account (currency = the E-Forms') ----
        $bankIds = ForwardBookingController::banks()->pluck('id')->all();

        foreach ($adjustmentRows as $index => $row) {
            if (!$eforms->has((int) $row['payment_intimation_id'])) {
                $errors['adjustments'][] = 'Adjustment ' . ($index + 1) . ': select one of the E-Forms above.';
            }
            if (!in_array((int) $row['bank_id'], $bankIds, true)) {
                $errors['adjustments'][] = 'Adjustment ' . ($index + 1) . ': select an active bank account.';
            }
        }

        // ---- Each E-Form: its lines (amount + charges) stay within what is left of it. Adjustments are only shown in the letter, never deducted ----
        $usedByEform = $eforms->map(function ($eform, $piId) use ($lineRows) {
            $lines = $lineRows->where('payment_intimation_id', $piId);

            return round($lines->sum('amount') + $lines->sum('charges'), 2);
        });

        foreach ($eforms as $piId => $eform) {
            if ($usedByEform[$piId] <= 0) {
                $errors['eforms'][] = "{$eform['reference']} (PI #{$piId}): nothing is converted against it. Remove it or add a line for it.";
            } elseif ($usedByEform[$piId] > round($eform['available'], 2)) {
                $errors['eforms'][] = "{$eform['reference']} (PI #{$piId}): " . number_format($usedByEform[$piId], 2)
                    . ' is more than its remaining amount ' . number_format($eform['available'], 2) . " {$currency}.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $remarks = trim((string) $request->input('remarks')) ?: null;

        DB::transaction(function () use ($realization, $date, $currency, $remarks, $eforms, $usedByEform, $lineRows, $adjustmentRows) {
            $realization->realization_date = $date;
            $realization->currency = $currency;
            $realization->remarks = $remarks;
            $realization->save();

            // Children are rewritten on every save.
            $realization->eforms()->delete();
            $realization->lines()->delete();
            $realization->adjustments()->delete();

            $realization->eforms()->createMany($eforms->map(fn ($eform, $piId) => [
                'payment_intimation_id' => $piId,
                'reference' => $eform['reference'],
                'sub_reference' => $eform['sub_reference'],
                'form_e_no' => $eform['form_e_no'],
                'amount' => $usedByEform[$piId],
                'total_amount' => $eform['total'],
                'currency' => $currency,
                'bank_id' => $eform['bank_id'],
                'remarks' => $eform['remarks_input'],
            ])->values()->all());

            $realization->lines()->createMany($lineRows->all());

            $realization->adjustments()->createMany($adjustmentRows->map(fn ($row) => [
                'payment_intimation_id' => (int) $row['payment_intimation_id'],
                'bank_id' => (int) $row['bank_id'],
                'currency' => $currency,
                'amount' => $row['amount'],
                'detail' => $row['detail'] ?? null,
            ])->all());
        });

        return $lineRows->whereNotNull('forward_booking_id')->first()['forward_booking_id'] ?? self::SELF;
    }
}
