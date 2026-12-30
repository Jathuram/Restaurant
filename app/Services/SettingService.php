<?php

namespace App\Services;

use App\Models\RestaurantSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingService
{
    public static function get(string $key, mixed $default = null, ?int $branchId = null): mixed
    {
        $cacheKey = 'r365_setting_' . ($branchId ?? 'global') . '_' . $key;

        return Cache::remember($cacheKey, 300, function () use ($key, $default, $branchId) {
            if ($branchId) {
                $branchSetting = RestaurantSetting::where('branch_id', $branchId)->where('key', $key)->first();
                if ($branchSetting) {
                    return self::castValue($branchSetting->value, $branchSetting->type);
                }
            }
            $global = RestaurantSetting::whereNull('branch_id')->where('key', $key)->first();
            if ($global) {
                return self::castValue($global->value, $global->type);
            }
            return $default;
        });
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string', ?int $branchId = null): void
    {
        $stored = is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        RestaurantSetting::updateOrCreate(
            ['branch_id' => $branchId, 'key' => $key],
            ['value' => $stored, 'group' => $group, 'type' => $type]
        );

        Cache::forget('r365_setting_' . ($branchId ?? 'global') . '_' . $key);
        Cache::forget('r365_setting_global_' . $key);
    }

    public static function allGrouped(?int $branchId = null): array
    {
        $rows = RestaurantSetting::whereNull('branch_id')->get();
        $result = [];
        foreach ($rows as $row) {
            $result[$row->group][$row->key] = self::castValue($row->value, $row->type);
        }
        if ($branchId) {
            $branchRows = RestaurantSetting::where('branch_id', $branchId)->get();
            foreach ($branchRows as $row) {
                $result[$row->group][$row->key] = self::castValue($row->value, $row->type);
            }
        }
        return $result;
    }

    public static function currency(): string
    {
        return (string) self::get('currency', 'LKR');
    }

    public static function money(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 2, '.', ',');
        return $withSymbol ? self::currency() . ' ' . $formatted : $formatted;
    }

    public static function generateSequence(string $table, string $column, string $prefix, ?int $pad = 5): string
    {
        $datePart = now()->format('ymd');
        $like = $prefix . '-' . $datePart . '-%';
        $last = DB::table($table)
            ->where($column, 'like', $like)
            ->orderByDesc('id')
            ->value($column);

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return sprintf('%s-%s-%0' . $pad . 'd', $prefix, $datePart, $seq);
    }

    private static function castValue(?string $value, string $type): mixed
    {
        return match ($type) {
            'boolean' => in_array($value, ['1', 'true', 'yes', 'on'], true),
            'number' => is_numeric($value) ? (str_contains((string) $value, '.') ? (float) $value : (int) $value) : 0,
            'json' => $value ? json_decode($value, true) : [],
            default => $value,
        };
    }
}
