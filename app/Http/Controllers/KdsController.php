<?php

namespace App\Http\Controllers;

use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Services\BranchContextService;
use App\Services\OrderService;
use App\Services\SettingService;
use Illuminate\Http\Request;

class KdsController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $station = $request->query('station', 'all');
        $stations = ['Main Kitchen', 'Wok Station', 'Kottu Grill', 'Grill Station', 'Pizza Oven', 'Bar Station', 'Dessert Bar'];
        $delayedMinutes = (int) SettingService::get('kds_delayed_minutes', 15, $branchId);

        $tickets = $this->fetchTickets($branchId, $station);
        $completedTickets = KitchenTicket::with(['items', 'order'])
            ->where('branch_id', $branchId)
            ->whereIn('status', ['ready', 'served', 'completed'])
            ->latest('updated_at')
            ->limit(15)
            ->get();

        return view('kds.index', compact('tickets', 'completedTickets', 'station', 'stations', 'delayedMinutes', 'branchId'));
    }

    public function feed(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $station = $request->query('station', 'all');
        $delayedMinutes = (int) SettingService::get('kds_delayed_minutes', 15, $branchId);
        $tickets = $this->fetchTickets($branchId, $station)->map(function ($t) use ($delayedMinutes) {
            $elapsed = (int) $t->created_at->diffInMinutes(now());
            return [
                'id' => $t->id,
                'order_id' => $t->order_id,
                'order_number' => $t->order?->order_number,
                'ticket_number' => $t->ticket_number,
                'station' => $t->kitchen_station,
                'table_label' => $t->table_label,
                'order_type' => $t->order_type,
                'status' => $t->status,
                'is_priority' => $t->is_priority,
                'notes' => $t->notes,
                'elapsed_minutes' => $elapsed,
                'is_delayed' => $elapsed >= $delayedMinutes && !in_array($t->status, ['ready', 'completed'], true),
                'created_at' => $t->created_at->format('H:i'),
                'items' => $t->items->map(fn ($i) => [
                    'id' => $i->id,
                    'item_name' => $i->item_name,
                    'variation_name' => $i->variation_name,
                    'modifiers_summary' => $i->modifiers_summary,
                    'quantity' => (float) $i->quantity,
                    'special_instructions' => $i->special_instructions,
                    'status' => $i->status,
                ])->values(),
            ];
        })->values();

        return response()->json(['tickets' => $tickets, 'server_time' => now()->format('H:i:s')]);
    }

    public function updateTicketStatus(Request $request, KitchenTicket $ticket)
    {
        BranchContextService::assertCanAccess($ticket->branch_id, $request->user());
        $data = $request->validate(['status' => ['required', 'in:accepted,preparing,ready,completed,cancelled']]);
        $status = $data['status'];

        $updates = ['status' => $status];
        if ($status === 'accepted') { $updates['accepted_at'] = now(); }
        if ($status === 'preparing') { $updates['started_at'] = $ticket->started_at ?? now(); }
        if ($status === 'ready') {
            $updates['ready_at'] = now();
            $ticket->items()->where('status', '!=', 'cancelled')->update(['status' => 'ready', 'ready_at' => now()]);
        }
        if ($status === 'completed') { $updates['completed_at'] = now(); }
        $ticket->update($updates);

        // Sync parent order status
        $order = $ticket->order;
        if ($order && !in_array($order->status, ['completed', 'cancelled'], true)) {
            $orderStatus = $status === 'completed' ? 'served' : $status;
            $this->orderService->updateStatus($order, $orderStatus);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $ticket->status]);
        }
        return back()->with('success', "Ticket {$ticket->ticket_number} marked as {$status}.");
    }

    public function updateItemStatus(Request $request, KitchenTicketItem $item)
    {
        $ticket = $item->ticket;
        BranchContextService::assertCanAccess($ticket->branch_id, $request->user());
        $data = $request->validate(['status' => ['required', 'in:preparing,ready,served']]);
        $item->update([
            'status' => $data['status'],
            'started_at' => $data['status'] === 'preparing' ? now() : $item->started_at,
            'ready_at' => $data['status'] === 'ready' ? now() : $item->ready_at,
        ]);
        $item->orderItem?->update(['status' => $data['status']]);

        // If all items ready, mark ticket & order ready
        if ($ticket->items()->whereNotIn('status', ['ready', 'served', 'cancelled'])->doesntExist()) {
            $ticket->update(['status' => 'ready', 'ready_at' => now()]);
            $this->orderService->updateStatus($ticket->order, 'ready');
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }
        return back()->with('success', 'Item status updated.');
    }

    private function fetchTickets(?int $branchId, string $station)
    {
        return KitchenTicket::with(['items', 'order'])
            ->where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'accepted', 'preparing'])
            ->when($station !== 'all', fn ($q) => $q->where('kitchen_station', $station))
            ->orderByDesc('is_priority')
            ->orderBy('created_at')
            ->get();
    }
}
