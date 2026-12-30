<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\BranchContextService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $notifications = AppNotification::query()
            ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $request->user()->id))
            ->latest()
            ->paginate(25);

        return view('notifications.index', compact('notifications'));
    }

    public function markRead(AppNotification $notification)
    {
        $notification->update(['read_at' => now()]);
        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        AppNotification::unread()
            ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $request->user()->id))
            ->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
