<?php
namespace App\Services;

use App\Models\Tenant;
use App\Models\Inspection;
use App\Models\Notification;

class DepositService
{
    public function processRefund(Tenant $tenant, Inspection $inspection): array
    {
        $deposit = (float)$tenant->deposit_amount;
        $repairs = (float)$inspection->repair_cost;
        $refund  = max(0, $deposit - $repairs);
        $status  = $repairs === 0.0 ? 'fully_refunded' : ($refund > 0 ? 'partially_refunded' : 'fully_refunded');

        $tenant->update(['deposit_status' => $status, 'deposit_refund_amount' => $refund]);

        Notification::create([
            'user_id'         => $tenant->landlord_id,
            'title'           => 'Deposit Refund Required',
            'message'         => "{$tenant->name}: Deposit KSh " . number_format($deposit, 2) . ". Deductions: KSh " . number_format($repairs, 2) . ". Refund due: KSh " . number_format($refund, 2) . ".",
            'type'            => 'deposit_pending',
            'notifiable_type' => Tenant::class,
            'notifiable_id'   => $tenant->id,
        ]);

        return ['refund_amount' => $refund, 'status' => $status];
    }
}
