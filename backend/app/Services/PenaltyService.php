<?php
namespace App\Services;

use App\Models\Tenant;
use App\Models\RentPenalty;
use Carbon\Carbon;

class PenaltyService
{
    public function applyDailyPenalties(): void
    {
        $today       = Carbon::today();
        $period      = $today->format('Y-m');
        $dueDay      = 5;

        if ($today->day <= $dueDay) return;

        $daysOverdue = $today->day - $dueDay;

        Tenant::where('status', 'active')->with('unit.unitType', 'unit.apartment')->each(function ($tenant) use ($period, $daysOverdue, $today) {
            $paid = (float)$tenant->payments()->where('period_month', $period)->where('payment_type', 'rent')->sum('amount');
            if ($paid >= $tenant->getRentAmount()) return;

            RentPenalty::updateOrCreate(
                ['tenant_id' => $tenant->id, 'period_month' => $period],
                [
                    'unit_id'         => $tenant->unit_id,
                    'landlord_id'     => $tenant->landlord_id,
                    'days_overdue'    => $daysOverdue,
                    'penalty_per_day' => 500,
                    'total_penalty'   => $daysOverdue * 500,
                    'is_paid'         => false,
                    'calculated_date' => $today->toDateString(),
                ]
            );
        });
    }
}
