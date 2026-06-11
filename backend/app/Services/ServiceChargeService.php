<?php
namespace App\Services;

use App\Models\Tenant;
use App\Models\ServiceCharge;

class ServiceChargeService
{
    public function generateMonthlyCharges(string $period = null): void
    {
        $period = $period ?? now()->format('Y-m');
        Tenant::where('status', 'active')->each(function ($tenant) use ($period) {
            ServiceCharge::firstOrCreate(
                ['tenant_id' => $tenant->id, 'period_month' => $period],
                [
                    'unit_id'      => $tenant->unit_id,
                    'apartment_id' => $tenant->apartment_id,
                    'landlord_id'  => $tenant->landlord_id,
                    'amount'       => 200.00,
                    'is_paid'      => false,
                ]
            );
        });
    }
}
