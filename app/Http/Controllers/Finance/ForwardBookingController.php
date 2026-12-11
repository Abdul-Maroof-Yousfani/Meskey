<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Export\Bank;
use App\Models\Export\Currency;
use App\Models\Finance\ForwardBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ForwardBookingController extends Controller
{
    /** Booking Form page */
    public function index()
    {
        $bookings = ForwardBooking::forCurrentCompany()
            ->withTotals()
            ->with('bankAccount')
            ->orderByDesc('booking_date')
            ->orderByDesc('id')
            ->get();

        return view('management.finance.forward_booking.index', compact('bookings'));
    }

    /** Date-wise booking no. like RV/PV: FB-m-d-Y-000001 */
    public function generateBookingNo(Request $request)
    {
        $request->validate(['booking_date' => ['nullable', 'date']]);

        return response()->json([
            'success' => true,
            'booking_no' => $this->nextBookingNo($request->booking_date),
        ]);
    }

    public function modal($mode, $id = null)
    {
        $booking = $mode === 'edit'
            ? ForwardBooking::forCurrentCompany()->withTotals()->findOrFail($id)
            : new ForwardBooking(['booking_date' => now()]);

        abort_if($booking->is_closed_out, 403, 'A closed out booking cannot be edited.');

        return view('management.finance.forward_booking.partials.booking-form', [
            'mode' => $mode,
            'booking' => $booking,
            'currencies' => self::currencies(),
            'banks' => self::banks(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            ForwardBooking::create($data + [
                'company_id' => getCurrentCompany()?->id,
                // Generated again on save so two users cannot get the same number.
                'booking_no' => $this->nextBookingNo($data['booking_date']),
                'status' => ForwardBooking::STATUS_OPEN,
                'created_by' => auth()->user()?->id,
            ]);
        });

        return response()->json([
            'success' => 'Forward booking created successfully.',
            'redirect' => route('forward-booking.index'),
        ]);
    }

    public function update(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->findOrFail($id);
        $data = $this->validated($request, $booking);

        $booking->update($data + ['updated_by' => auth()->user()?->id]);

        return response()->json([
            'success' => 'Forward booking updated successfully.',
            'redirect' => route('forward-booking.index'),
        ]);
    }

    public function destroy($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->findOrFail($id);

        if ($booking->realization_count > 0) {
            return response()->json(['success' => false, 'message' => 'This booking has realizations. Delete them first.'], 422);
        }

        $booking->delete();

        return response()->json(['success' => true, 'message' => 'Forward booking deleted.']);
    }

    /** Letter to the bank confirming the forward cover obtained. ?embed=1 hides its print bar (preview inside the view modal). */
    public function letter(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->with('bankAccount')->findOrFail($id);

        return view('management.finance.forward_booking.booking-letter', [
            'booking' => $booking,
            'company' => getCurrentCompany(),
            'embed' => $request->boolean('embed'),
        ]);
    }

    /** View modal: booking details, its realizations and the booking letter with print. */
    public function show($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with(['bankAccount', 'createdBy'])->findOrFail($id);

        $lines = $booking->realizationLines()
            ->whereHas('realization')
            ->with(['realization.eforms', 'realization.receiptVoucher:id,unique_no'])
            ->get()
            ->sortBy(fn ($line) => [$line->realization->realization_date, $line->id]);

        return view('management.finance.forward_booking.partials.booking-view', compact('booking', 'lines'));
    }

    public function closeOutModal($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with('bankAccount')->findOrFail($id);
        abort_unless($booking->can_close_out, 404);

        return view('management.finance.forward_booking.partials.close-out-form', compact('booking'));
    }

    /** Closes the unrealized balance at the spot rate; profit/loss = (forward rate - spot) x balance. */
    public function closeOut(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->findOrFail($id);

        if (!$booking->can_close_out) {
            throw ValidationException::withMessages(['spot_rate' => 'Only a booking with realizations and a remaining balance can be closed out.']);
        }

        $validated = $request->validate([
            'spot_rate' => ['required', 'numeric', 'gt:0'],
            'close_out_date' => ['required', 'date', 'after_or_equal:' . $booking->booking_date->format('Y-m-d')],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $closeOutAmount = $booking->remaining;

        $booking->update([
            'status' => ForwardBooking::STATUS_CLOSED_OUT,
            'close_out_date' => $validated['close_out_date'],
            'close_out_spot_rate' => $validated['spot_rate'],
            'close_out_amount' => $closeOutAmount,
            'close_out_profit_loss' => round(((float) $booking->rate - (float) $validated['spot_rate']) * $closeOutAmount, 2),
            'close_out_remarks' => $validated['remarks'] ?? null,
            'closed_out_by' => auth()->user()?->id,
        ]);

        return response()->json([
            'success' => 'Booking closed out successfully.',
            'redirect' => route('forward-booking.index'),
        ]);
    }

    /** Saved close out prints its own values; an open booking prints a preview from the query string. */
    public function closeOutLetter(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with('bankAccount')->findOrFail($id);

        if ($booking->is_closed_out) {
            $spotRate = (float) $booking->close_out_spot_rate;
            $closeOutAmount = (float) $booking->close_out_amount;
            $closeOutDate = $booking->close_out_date;
            $remarks = $booking->close_out_remarks;
        } else {
            abort_unless($booking->can_close_out, 404);

            $validated = $request->validate([
                'spot_rate' => ['required', 'numeric', 'gt:0'],
                'close_out_date' => ['nullable', 'date'],
                'remarks' => ['nullable', 'string', 'max:500'],
            ]);

            $spotRate = (float) $validated['spot_rate'];
            $closeOutAmount = $booking->remaining;
            $closeOutDate = Carbon::parse($validated['close_out_date'] ?? now());
            $remarks = $validated['remarks'] ?? null;
        }

        return view('management.finance.forward_booking.close-out-letter', [
            'booking' => $booking,
            'company' => getCurrentCompany(),
            'spotRate' => $spotRate,
            'closeOutAmount' => $closeOutAmount,
            'profitLoss' => round(((float) $booking->rate - $spotRate) * $closeOutAmount, 2),
            'closeOutDate' => $closeOutDate,
            'remarks' => $remarks,
        ]);
    }

    public static function currencies()
    {
        return Currency::query()
            ->where('status', 'active')
            ->when(getCurrentCompany(), fn ($q, $company) => $q->where('company_id', $company->id))
            ->orderBy('currency_name')
            ->get(['id', 'currency_name', 'currency_code', 'rate']);
    }

    public static function banks()
    {
        return Bank::query()
            ->where('status', 'active')
            ->when(getCurrentCompany(), fn ($q, $company) => $q->where('company_id', $company->id))
            ->orderBy('bank_name')
            ->get(['id', 'bank_name', 'branch', 'account_title', 'account_no', 'bank_address']);
    }

    private function nextBookingNo($date = null): string
    {
        $prefix = 'FB-' . Carbon::parse($date ?: 'today')->format('m-d-Y') . '-';

        return generateUniqueNumberByDate('forward_bookings', $prefix, getCurrentCompany()?->id, 'booking_no');
    }

    private function validated(Request $request, ?ForwardBooking $booking = null): array
    {
        $currencyCodes = self::currencies()->map(fn ($c) => $c->currency_code ?: $c->currency_name)->all();
        $bankIds = self::banks()->pluck('id')->all();

        $data = $request->validate([
            'contract_no' => ['nullable', 'string', 'max:100'],
            'bank_id' => ['required', Rule::in($bankIds)],
            'booking_date' => ['required', 'date'],
            'currency' => ['required', Rule::in($booking ? array_merge($currencyCodes, [$booking->currency]) : $currencyCodes)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'option_date' => ['required', 'date', 'after_or_equal:booking_date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:option_date'],
            'rate' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ], [
            'bank_id.in' => 'Select an active bank from the bank master.',
            'currency.in' => 'Select an active currency.',
        ]);

        if ($booking) {
            if ($booking->is_closed_out) {
                throw ValidationException::withMessages(['amount' => 'A closed out booking cannot be edited.']);
            }

            if ($booking->realization_count > 0) {
                $errors = [];

                if ($data['currency'] !== $booking->currency) {
                    $errors['currency'] = 'Currency cannot be changed after realizations are recorded.';
                }
                if ((float) $data['amount'] < $booking->realized) {
                    $errors['amount'] = 'Amount cannot be less than the realized amount (' . number_format($booking->realized, 2) . ').';
                }

                $firstRealization = $booking->realizationLines()
                    ->join('forward_booking_realizations as r', 'r.id', '=', 'forward_booking_realization_lines.forward_booking_realization_id')
                    ->min('r.realization_date');
                if ($firstRealization && $data['booking_date'] > $firstRealization) {
                    $errors['booking_date'] = 'Booking date cannot be after its first realization (' . Carbon::parse($firstRealization)->format('d-M-Y') . ').';
                }

                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
            }
        }

        return $data;
    }
}
