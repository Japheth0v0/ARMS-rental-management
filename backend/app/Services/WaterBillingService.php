<?php
namespace App\Services;

use App\Models\Unit;
use App\Models\WaterReading;

class WaterBillingService
{
    public function recordReading(Unit $unit, float $current, int $recordedBy, string $period, string $readingDate): WaterReading
    {
        $previous = (float)$unit->previous_water_reading;
        $used     = max(0, $current - $previous);
        $rate     = (float)$unit->apartment->water_rate;
        $bill     = round($used * $rate, 2);

        $reading = WaterReading::create([
            'unit_id'          => $unit->id,
            'apartment_id'     => $unit->apartment_id,
            'landlord_id'      => $unit->apartment->landlord_id,
            'recorded_by'      => $recordedBy,
            'previous_reading' => $previous,
            'current_reading'  => $current,
            'units_used'       => $used,
            'rate_per_unit'    => $rate,
            'amount_billed'    => $bill,
            'period_month'     => $period,
            'reading_date'     => $readingDate,
            'is_paid'          => false,
        ]);

        $unit->update(['previous_water_reading' => $current]);
        return $reading;
    }
}
