<?php

namespace App\Http\Controllers\API\Sales;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Sales\LoadingSlipController as WebLoadingSlipController;
use App\Models\Sales\LoadingProgramItem;
use App\Models\Sales\LoadingSlip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LoadingSlipController extends Controller
{
    use SalesApiAccess, TicketOrders;

    /** Ticket data and saving go through the web controller, so both follow the same rules. */
    public function __construct(private WebLoadingSlipController $web)
    {
        $this->requirePermission('loading-slip', 'Loading Slips');
    }

    /** Tickets a loading slip can be made for. */
    public function availableTickets()
    {
        $tickets = $this->availableTicketsQuery()
            ->latest('id')
            ->get(['id', 'transaction_number', 'truck_number']);

        return ApiResponse::success($tickets, 'Available tickets fetched successfully');
    }

    /** Orders and qty of the selected ticket. */
    public function ticketDetails(int $id)
    {
        $ticket = $this->availableTicketsQuery()->find($id);
        if (!$ticket) {
            return ApiResponse::error('Ticket not found or not available for a Loading Slip', 404);
        }

        $data = $this->ticketData($id);

        return ApiResponse::success([
            'loading_program_item_id' => $ticket->id,
            'transaction_number' => $ticket->transaction_number,
            'truck_number' => $ticket->truck_number,
            'bag_size' => (float) $data['bag_size'],
            'suggested_qty' => (float) $data['suggested_qty'],
            'orders' => array_map(fn($order) => [
                'type' => $order['type'],
                'number' => $order['number'],
                'is_dummy' => (bool) ($order['is_auto'] ?? false),
                'customer' => $order['customer'],
                'commodity' => $order['commodity'],
                'brand' => $order['brand'],
                'so_qty' => (float) $order['so_qty'],
                'do_qty' => (float) $order['do_qty'],
                'bag_size' => (float) $order['bag_size'],
                'factories' => $order['factory_names'],
                'galas' => $order['gala_names'],
            ], $data['orders']),
        ], 'Ticket details fetched successfully');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'loading_program_item_id' => 'required|integer',
            'no_of_bags' => 'required|integer|min:1',
            'labour' => 'required|in:paid,not_paid',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return ApiResponse::validationError($validator->errors());
        }

        $ticketId = (int) $request->loading_program_item_id;
        if (!$this->availableTicketsQuery()->whereKey($ticketId)->exists()) {
            return ApiResponse::validationError([
                'loading_program_item_id' => ['This ticket is not available for a Loading Slip.'],
            ]);
        }

        // Everything except the user's own inputs comes from the ticket
        $data = $this->ticketData($ticketId);

        $response = $this->web->store(new Request([
            'loading_program_item_id' => $ticketId,
            'no_of_bags' => $request->no_of_bags,
            'labour' => $request->labour,
            'remarks' => $request->remarks,
            'customer' => $data['customer'],
            'commodity' => $data['commodity'],
            'brand' => $data['brand'],
            'so_qty' => $data['so_qty'],
            'do_qty' => $data['do_qty'],
            'factory' => implode(', ', $data['factory_names']),
            'gala' => implode(', ', $data['gala_names']),
            'bag_size' => $data['bag_size'],
            'kilogram' => round($request->no_of_bags * (float) $data['bag_size'], 2),
            'company_id' => auth()->user()->current_company_id,
        ]));

        $result = $response->getData(true);

        if (isset($result['errors'])) {
            return ApiResponse::validationError($result['errors']);
        }
        if (!$response->isSuccessful()) {
            return ApiResponse::error($result['error'] ?? 'Failed to create Loading Slip.', $response->status());
        }

        $loadingSlip = LoadingSlip::with($this->listRelations())->find($result['data']['id']);

        return ApiResponse::success($this->formatSlip($loadingSlip), 'Loading Slip created successfully', 201);
    }

    /** Loading slips, newest first. Accepts search, page and per_page. */
    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $slips = LoadingSlip::with($this->listRelations())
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
            'records' => $slips->getCollection()->map(fn($slip) => $this->formatSlip($slip)),
            'pagination' => [
                'current_page' => $slips->currentPage(),
                'last_page' => $slips->lastPage(),
                'per_page' => $slips->perPage(),
                'total' => $slips->total(),
            ],
        ], 'Loading Slips fetched successfully');
    }

    private function availableTicketsQuery()
    {
        return LoadingProgramItem::availableForLoadingSlip()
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
        return [
            'logs',
            'secondWeighbridge',
            'loadingProgramItem.dispatchQc',
            ...$this->orderRelations(),
        ];
    }

    /** Everything the web view and print of a slip show. */
    private function formatSlip(LoadingSlip $slip): array
    {
        $ticket = $slip->loadingProgramItem;
        $weighbridge = $slip->secondWeighbridge;

        return [
            'id' => $slip->id,
            'loading_program_item_id' => $slip->loading_program_item_id,
            'transaction_number' => $ticket?->transaction_number,
            'truck_number' => $ticket?->truck_number,
            'customer' => $slip->customer,
            'brand' => $slip->brand ?? $ticket?->brand?->name,
            'commodity' => $slip->commodity,
            'no_of_bags' => $slip->no_of_bags,
            'bag_size' => (float) $slip->bag_size,
            'kilogram' => (float) $slip->kilogram,
            'labour' => $slip->labour,
            'remarks' => $slip->remarks,
            'dispatch_qc_status' => $this->dispatchQcStatus($slip),
            'created_at' => $slip->created_at->format('Y-m-d H:i:s'),
            'driver_name' => $ticket?->driver_name,
            'driver_contact' => $ticket?->contact_details,
            'location' => $ticket?->arrivalLocation?->name,
            'gala' => $ticket?->subArrivalLocation?->name,
            'seal_no' => $slip->seal_no,
            // null until the second weighbridge is done
            'first_weight' => $weighbridge ? (float) $weighbridge->first_weight : null,
            'second_weight' => $weighbridge ? (float) $weighbridge->second_weight : null,
            'net_weight' => $weighbridge ? (float) $weighbridge->net_weight : null,
            'suggested_qty' => (float) $ticket?->qty,
            'do_qty' => $this->totalDoQty($ticket, $slip->do_qty),
            'orders' => $this->formatOrders($ticket),
        ];
    }

    /** Same status as the web list: a slip edited after its rejection is pending again. */
    private function dispatchQcStatus(LoadingSlip $slip): string
    {
        $dispatchQc = $slip->loadingProgramItem?->dispatchQc;

        return match ($dispatchQc?->status) {
            null => 'pending',
            'accept' => 'accepted',
            'reject' => $slip->logs->contains('dispatch_qc_id', $dispatchQc->id) ? 'pending' : 'rejected',
            default => $dispatchQc->status,
        };
    }
}
