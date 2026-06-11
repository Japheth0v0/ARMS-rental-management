<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Apartment;
use App\Models\Tenant;
use App\Models\Payment;
use App\Models\MaintenanceRequest;
use App\Models\WaterReading;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user   = $request->user();
        $period = now()->format('Y-m');

        if ($user->isSuperAdmin()) {
            return response()->json([
                'role'              => 'super_admin',
                'total_landlords'   => User::where('role', 'landlord')->count(),
                'active_landlords'  => User::where('role', 'landlord')->where('is_active', true)->count(),
                'total_caretakers'  => User::where('role', 'caretaker')->count(),
                'total_apartments'  => Apartment::count(),
                'active_apartments' => Apartment::where('is_active', true)->count(),
                'total_tenants'     => Tenant::where('status', 'active')->count(),
                'recent_landlords'  => User::where('role', 'landlord')->latest()->take(5)
                    ->get(['id', 'name', 'email', 'phone', 'is_active', 'created_at']),
            ]);
        }

        if ($user->isLandlord()) {
            $apartments = Apartment::where('landlord_id', $user->id)->with('units')->get();
            $aptIds     = $apartments->pluck('id');
            $tenants    = Tenant::whereIn('apartment_id', $aptIds)->where('status', 'active')->with('unit.unitType')->get();

            $allUnits = $apartments->flatMap(fn($a) => $a->units);
            $occupied = $allUnits->where('status', 'occupied')->count();
            $vacant   = $allUnits->where('status', 'vacant')->count();

            $rentCollected    = (float)Payment::whereIn('apartment_id', $aptIds)->where('period_month', $period)->where('payment_type', 'rent')->sum('amount');
            $waterCollected   = (float)Payment::whereIn('apartment_id', $aptIds)->where('period_month', $period)->where('payment_type', 'water')->sum('amount');
            $serviceCollected = (float)Payment::whereIn('apartment_id', $aptIds)->where('period_month', $period)->where('payment_type', 'service_charge')->sum('amount');
            $penaltyCollected = (float)Payment::whereIn('apartment_id', $aptIds)->where('period_month', $period)->where('payment_type', 'penalty')->sum('amount');

            $defaulters = $tenants->filter(function ($t) use ($period) {
                $paid = (float)$t->payments()->where('period_month', $period)->where('payment_type', 'rent')->sum('amount');
                return $paid < $t->getRentAmount();
            })->count();

            return response()->json([
                'role'               => 'landlord',
                'period'             => $period,
                'total_apartments'   => $apartments->count(),
                'total_units'        => $allUnits->count(),
                'occupied_units'     => $occupied,
                'vacant_units'       => $vacant,
                'total_tenants'      => $tenants->count(),
                'defaulters'         => $defaulters,
                'rent_collected'     => $rentCollected,
                'water_collected'    => $waterCollected,
                'service_collected'  => $serviceCollected,
                'penalty_collected'  => $penaltyCollected,
                'total_collected'    => $rentCollected + $waterCollected + $serviceCollected + $penaltyCollected,
                'pending_maintenance'=> MaintenanceRequest::whereIn('apartment_id', $aptIds)->where('status', 'pending')->count(),
                'apartments_summary' => $apartments->map(fn($a) => [
                    'id'       => $a->id,
                    'name'     => $a->name,
                    'location' => $a->location,
                    'occupied' => $a->units->where('status', 'occupied')->count(),
                    'vacant'   => $a->units->where('status', 'vacant')->count(),
                    'total'    => $a->units->count(),
                ]),
            ]);
        }

        if ($user->isCaretaker()) {
            $apartments = $user->assignedApartments()->with('units')->get();
            $aptIds     = $apartments->pluck('id');
            $tenants    = Tenant::whereIn('apartment_id', $aptIds)->where('status', 'active')->with('unit.unitType')->get();

            $defaulters = $tenants->filter(function ($t) use ($period) {
                $paid = (float)$t->payments()->where('period_month', $period)->where('payment_type', 'rent')->sum('amount');
                return $paid < $t->getRentAmount();
            })->values();

            return response()->json([
                'role'                => 'caretaker',
                'period'              => $period,
                'apartments'          => $apartments->map(fn($a) => ['id' => $a->id, 'name' => $a->name, 'location' => $a->location]),
                'total_units'         => $apartments->sum(fn($a) => $a->units->count()),
                'occupied_units'      => $apartments->sum(fn($a) => $a->units->where('status', 'occupied')->count()),
                'vacant_units'        => $apartments->sum(fn($a) => $a->units->where('status', 'vacant')->count()),
                'total_tenants'       => $tenants->count(),
                'rent_collected'      => (float)Payment::whereIn('apartment_id', $aptIds)->where('period_month', $period)->where('payment_type', 'rent')->sum('amount'),
                'pending_maintenance' => MaintenanceRequest::whereIn('apartment_id', $aptIds)->where('status', 'pending')->count(),
                'water_unread'        => WaterReading::whereIn('apartment_id', $aptIds)->where('period_month', $period)->where('is_paid', false)->count(),
                'defaulters'          => $defaulters->map(fn($t) => [
                    'id'   => $t->id,
                    'name' => $t->name,
                    'unit' => $t->unit?->unit_number,
                    'owed' => $t->getRentAmount() - (float)$t->payments()->where('period_month', $period)->where('payment_type', 'rent')->sum('amount'),
                ]),
            ]);
        }

        return response()->json([]);
    }
}
