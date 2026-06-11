<?php
namespace App\Services;

use App\Models\Tenant;
use App\Models\Notification;

class NotificationService
{
    public function sendRentReminders(): void
    {
        $period = now()->format('Y-m');
        Tenant::where('status', 'active')->with('unit.apartment.caretakers')->each(function ($tenant) use ($period) {
            $caretaker = $tenant->unit?->apartment?->caretakers()?->first();
            if (!$caretaker) return;
            Notification::create([
                'user_id'         => $caretaker->id,
                'title'           => 'Rent Due Reminder',
                'message'         => "Please remind {$tenant->name} (Unit {$tenant->unit->unit_number}) that rent is due by the 5th.",
                'type'            => 'rent_due',
                'notifiable_type' => Tenant::class,
                'notifiable_id'   => $tenant->id,
            ]);
        });
    }

    public function sendOverdueAlerts(): void
    {
        if (now()->day <= 5) return;
        $period = now()->format('Y-m');
        Tenant::where('status', 'active')->with('unit.apartment.caretakers')->each(function ($tenant) use ($period) {
            $paid = (float)$tenant->payments()->where('period_month', $period)->where('payment_type', 'rent')->sum('amount');
            if ($paid >= $tenant->getRentAmount()) return;
            Notification::create([
                'user_id'         => $tenant->landlord_id,
                'title'           => 'Rent Overdue',
                'message'         => "{$tenant->name} (Unit {$tenant->unit->unit_number}) has not paid rent for {$period}.",
                'type'            => 'rent_overdue',
                'notifiable_type' => Tenant::class,
                'notifiable_id'   => $tenant->id,
            ]);
        });
    }
}
