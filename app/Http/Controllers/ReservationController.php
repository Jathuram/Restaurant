<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\BranchContextService;
use App\Services\ReservationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $reservationService) {}

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $reservations = Reservation::with(['table', 'customer'])
            ->where('branch_id', $branchId)
            ->when($request->filled('date'), fn ($q) => $q->whereDate('reservation_date', $request->date))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('reservation_date')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        $tables = RestaurantTable::where('branch_id', $branchId)->where('is_active', true)->orderBy('table_number')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone', 'email']);

        return view('reservations.index', compact('reservations', 'tables', 'customers'));
    }

    public function store(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'restaurant_table_id' => ['nullable', 'exists:restaurant_tables,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:40'],
            'reservation_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required', 'after:start_time'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_paid' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $res = $this->reservationService->create([
                ...$data,
                'branch_id' => $branchId,
                'deposit_amount' => $data['deposit_amount'] ?? 0,
                'deposit_paid' => $request->boolean('deposit_paid'),
                'status' => 'confirmed',
            ]);
            return back()->with('success', "Reservation {$res->reservation_code} confirmed.");
        } catch (\Throwable $e) {
            return back()->withErrors(['restaurant_table_id' => $e->getMessage()])->withInput();
        }
    }

    public function updateStatus(Request $request, Reservation $reservation)
    {
        BranchContextService::assertCanAccess($reservation->branch_id, $request->user());
        $data = $request->validate(['status' => ['required', 'in:pending,confirmed,seated,completed,cancelled,no_show']]);
        $reservation->update(['status' => $data['status']]);

        if ($reservation->restaurant_table_id) {
            $table = RestaurantTable::find($reservation->restaurant_table_id);
            if ($data['status'] === 'seated') {
                $table?->update(['status' => 'occupied']);
            } elseif (in_array($data['status'], ['completed', 'cancelled', 'no_show'], true)) {
                $table?->refreshStatusFromOperations();
            }
        }
        return back()->with('success', "Reservation marked as {$data['status']}.");
    }
}
