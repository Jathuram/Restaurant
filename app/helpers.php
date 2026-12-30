<?php

use App\Services\BranchContextService;
use App\Services\SettingService;

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null, ?int $branchId = null): mixed
    {
        return SettingService::get($key, $default, $branchId);
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount, bool $withSymbol = true): string
    {
        return SettingService::money($amount, $withSymbol);
    }
}

if (!function_exists('active_branch_id')) {
    function active_branch_id(): ?int
    {
        return BranchContextService::activeBranchId();
    }
}
