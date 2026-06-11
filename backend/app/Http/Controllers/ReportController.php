<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Tenant;
use App\Models\WaterReading;
use App\Models\Apartment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    private function aptIds(Request $request): \Illuminate\Support\Collection
    {
        $user = $request->user();
        $query= Apartment::query();

        if ($user->isLandlord()) {
            $query->where('landlord_id', $user->id);
        } elseif ($user->isCaretaker()) {
            $ids = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('id', $ids);
        }
        if ($request->apartment_id) $query->where('id', $request->apartment_id);
        return $query->pluck('id');
    }

    // ── Rent Collection ──────────────────────────────
    public function rentCollection(Request $request): JsonResponse
    {
        $period = $request->get('period', now()->format('Y-m'));
        $aptIds = $this->aptIds($request);

        $tenants = Tenant::whereIn('apartment_id', $aptIds)
            ->where('status','active')
            ->with(['unit.unitType','apartment:id,name'])
            ->get();

        $rows = $tenants->map(function($t) use ($period) {
            $rent    = $t->getRentAmount();
            $paid    = (float)$t->payments()->where('period_month',$period)->where('payment_type','rent')->sum('amount');
            $penalty = (float)$t->penalties()->where('period_month',$period)->sum('total_penalty');
            $balance = max(0, $rent - $paid);
            return [
                'id'           => $t->id,
                'tenant'       => $t->name,
                'phone'        => $t->phone,
                'unit'         => $t->unit?->unit_number,
                'unit_type'    => $t->unit?->unitType?->name,
                'apartment'    => $t->apartment?->name,
                'rent_amount'  => $rent,
                'amount_paid'  => $paid,
                'balance'      => $balance,
                'penalty'      => $penalty,
                'is_defaulter' => $balance > 0,
            ];
        });

        return response()->json([
            'period'           => $period,
            'tenants'          => $rows->values(),
            'total_expected'   => $rows->sum('rent_amount'),
            'total_collected'  => $rows->sum('amount_paid'),
            'total_arrears'    => $rows->sum('balance'),
            'defaulter_count'  => $rows->where('is_defaulter',true)->count(),
        ]);
    }

    // ── Defaulters ───────────────────────────────────
    public function defaulters(Request $request): JsonResponse
    {
        $period  = $request->get('period', now()->format('Y-m'));
        $aptIds  = $this->aptIds($request);
        $today   = now()->day;
        $dueDay  = 5;

        $tenants = Tenant::whereIn('apartment_id', $aptIds)
            ->where('status','active')
            ->with(['unit.unitType','apartment:id,name'])
            ->get();

        $defaulters = $tenants->filter(function($t) use ($period) {
            $paid = (float)$t->payments()->where('period_month',$period)->where('payment_type','rent')->sum('amount');
            return $paid < $t->getRentAmount();
        })->map(function($t) use ($period, $today, $dueDay) {
            $paid      = (float)$t->payments()->where('period_month',$period)->where('payment_type','rent')->sum('amount');
            $rent      = $t->getRentAmount();
            $penalty   = (float)$t->penalties()->where('period_month',$period)->sum('total_penalty');
            $daysOverdue = max(0, $today - $dueDay);
            return [
                'id'           => $t->id,
                'name'         => $t->name,
                'phone'        => $t->phone,
                'unit'         => $t->unit?->unit_number,
                'unit_type'    => $t->unit?->unitType?->name,
                'apartment'    => $t->apartment?->name,
                'rent_amount'  => $rent,
                'amount_paid'  => $paid,
                'balance'      => $rent - $paid,
                'penalty'      => $penalty,
                'total_owed'   => ($rent - $paid) + $penalty,
                'days_overdue' => $daysOverdue,
            ];
        })->values();

        return response()->json($defaulters);
    }

    // ── Occupancy ────────────────────────────────────
    public function occupancy(Request $request): JsonResponse
    {
        $aptIds = $this->aptIds($request);
        $apts   = Apartment::whereIn('id', $aptIds)->with('units.unitType')->get();

        $data = $apts->map(function($apt) {
            $total    = $apt->units->count();
            $occupied = $apt->units->where('status','occupied')->count();

            $byType = $apt->units->groupBy('unit_type_id')->map(function($units) {
                $type = $units->first()->unitType;
                return [
                    'type_name'   => $type?->name,
                    'rent_amount' => $type?->rent_amount,
                    'total'       => $units->count(),
                    'occupied'    => $units->where('status','occupied')->count(),
                    'vacant'      => $units->where('status','vacant')->count(),
                ];
            })->values();

            return [
                'id'             => $apt->id,
                'name'           => $apt->name,
                'location'       => $apt->location,
                'total_units'    => $total,
                'occupied'       => $occupied,
                'vacant'         => $total - $occupied,
                'occupancy_pct'  => $total ? round(($occupied/$total)*100) : 0,
                'by_type'        => $byType,
            ];
        });

        return response()->json($data);
    }

    // ── Financial Summary ────────────────────────────
    public function financialSummary(Request $request): JsonResponse
    {
        $period = $request->get('period', now()->format('Y-m'));
        $aptIds = $this->aptIds($request);

        $base = Payment::whereIn('apartment_id', $aptIds)->where('period_month', $period);

        return response()->json([
            'period'         => $period,
            'rent'           => (float)$base->clone()->where('payment_type','rent')->sum('amount'),
            'water'          => (float)$base->clone()->where('payment_type','water')->sum('amount'),
            'service_charge' => (float)$base->clone()->where('payment_type','service_charge')->sum('amount'),
            'penalties'      => (float)$base->clone()->where('payment_type','penalty')->sum('amount'),
            'deposits'       => (float)$base->clone()->where('payment_type','deposit')->sum('amount'),
            'total'          => (float)$base->clone()->sum('amount'),
            'by_mode' => [
                'mpesa'         => (float)$base->clone()->where('payment_mode','mpesa')->sum('amount'),
                'cash'          => (float)$base->clone()->where('payment_mode','cash')->sum('amount'),
                'bank_transfer' => (float)$base->clone()->where('payment_mode','bank_transfer')->sum('amount'),
            ],
        ]);
    }

    // ── Water Report ─────────────────────────────────
    public function waterReport(Request $request): JsonResponse
    {
        $period   = $request->get('period', now()->format('Y-m'));
        $aptIds   = $this->aptIds($request);
        $readings = WaterReading::whereIn('apartment_id', $aptIds)
            ->where('period_month', $period)
            ->with(['unit:id,unit_number','apartment:id,name','recorder:id,name'])
            ->get();
        return response()->json([
            'period'       => $period,
            'readings'     => $readings,
            'total_billed' => (float)$readings->sum('amount_billed'),
            'total_units'  => (float)$readings->sum('units_used'),
        ]);
    }
}
