<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class BranchContextService
{
    public static function accessibleBranches(?User $user = null): Collection
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return collect();
        }
        if ($user->isGlobalAdmin()) {
            return Branch::query()->orderByDesc('is_default')->orderBy('name')->get();
        }
        return Branch::query()
            ->whereIn('id', $user->accessibleBranchIds())
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    public static function activeBranchId(?User $user = null): ?int
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return Branch::where('is_default', true)->value('id') ?? Branch::value('id');
        }

        $sessionId = session('active_branch_id');
        if ($sessionId && $user->canAccessBranch((int) $sessionId)) {
            return (int) $sessionId;
        }

        $accessible = $user->accessibleBranchIds();
        $fallback = $user->default_branch_id && in_array($user->default_branch_id, $accessible, true)
            ? $user->default_branch_id
            : ($accessible[0] ?? Branch::value('id'));

        if ($fallback) {
            session(['active_branch_id' => $fallback]);
        }

        return $fallback ? (int) $fallback : null;
    }

    public static function activeBranch(?User $user = null): ?Branch
    {
        $id = self::activeBranchId($user);
        return $id ? Branch::find($id) : null;
    }

    public static function assertCanAccess(int $branchId, ?User $user = null): void
    {
        $user = $user ?? Auth::user();
        if (!$user || !$user->canAccessBranch($branchId)) {
            abort(403, 'You are not authorized to access records for this branch.');
        }
    }
}
