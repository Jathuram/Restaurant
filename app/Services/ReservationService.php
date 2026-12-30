<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\Auth;

class ReservationService
{
    public function hasConflict(
        int $branchId,
        int $tableId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreId = null
    ): bool {
        return Reservation::where('branch_id', $branchId)
            ->where('restaurant_table_id', $tableId)
            ->whereDate('reservation_date', $date)
            ->whereIn('status', ['pending', 'confirmed', 'seated'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($startTime, $endTime) {
                $q->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
            })
            ->exists();
    }

    public function create(array $data): Reservation
    {
        if (!empty($data['restaurant_table_id'])) {
            $conflict = $this->hasConflict(
                (int) $data['branch_id'],
                (int) $data['restaurant_table_id'],
                $data['reservation_date'],
                $data['start_time'],
                $data['end_time']
            );
            if ($conflict) {
                throw new \RuntimeException('This table is already reserved during the selected time window.');
            }
        }

        $reservation = Reservation::create([
            ...$data,
            'reservation_code' => SettingService::generateSequence('reservations', 'reservation_code', 'RES'),
            'created_by' => Auth::id(),
        ]);

        NotificationService::notify(
            'reservation',
            "New Reservation {$reservation->reservation_code}",
            "{$reservation->customer_name} for {$reservation->guest_count} guests on {$reservation->reservation_date->format('Y-m-d')} at {$reservation->start_time}.",
            route('reservations.index'),
            'info',
            $reservation->branch_id
        );

        return $reservation;
    }
}
