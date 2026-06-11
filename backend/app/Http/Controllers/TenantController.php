<?php
namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\Unit;
use App\Models\ServiceCharge;
use App\Models\Notification;
use App\Models\WaterReading;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TenantController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Tenant::with(['unit.unitType','apartment:id,name']);

        if ($user->isLandlord()) {
            $query->where('landlord_id', $user->id);
        } elseif ($user->isCaretaker()) {
            $aptIds = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('apartment_id', $aptIds);
        }

        if ($request->apartment_id) $query->where('apartment_id', $request->apartment_id);
        if ($request->status)       $query->where('status', $request->status);
        if ($request->unit_id)      $query->where('unit_id', $request->unit_id);

        return response()->json($query->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'unit_id'            => 'required|exists:units,id',
            'name'               => 'required|string|max:255',
            'phone'              => 'required|string|max:20',
            'email'              => 'nullable|email',
            'national_id'        => 'required|string|max:30',
            'next_of_kin_name'   => 'nullable|string',
            'next_of_kin_phone'  => 'nullable|string',
            'move_in_date'       => 'required|date',
            'lease_end_date'     => 'nullable|date|after:move_in_date',
            'notice_period_days' => 'nullable|integer|min:0',
        ]);

        $unit = Unit::with('unitType','apartment')->findOrFail($data['unit_id']);

        if ($unit->status === 'occupied') {
            return response()->json(['message' => 'This unit is already occupied.'], 422);
        }

        $data['apartment_id']  = $unit->apartment_id;
        $data['landlord_id']   = $unit->apartment->landlord_id;
        $data['deposit_amount']= (float)$unit->unitType->rent_amount;
        $data['status']        = 'active';

        $tenant = Tenant::create($data);
        $unit->update(['status' => 'occupied']);

        // Auto-generate first service charge
        ServiceCharge::create([
            'tenant_id'    => $tenant->id,
            'unit_id'      => $unit->id,
            'apartment_id' => $unit->apartment_id,
            'landlord_id'  => $unit->apartment->landlord_id,
            'amount'       => 200.00,
            'period_month' => now()->format('Y-m'),
            'is_paid'      => false,
        ]);

        return response()->json($tenant->load('unit.unitType','apartment:id,name'), 201);
    }

    public function show(Tenant $tenant): JsonResponse
    {
        return response()->json($tenant->load([
            'unit.unitType','apartment:id,name',
            'payments','penalties','serviceCharges','inspections.conductedBy:id,name',
        ]));
    }

    public function update(Request $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validate([
            'name'               => 'sometimes|string',
            'phone'              => 'sometimes|string',
            'email'              => 'nullable|email',
            'national_id'        => 'sometimes|string',
            'next_of_kin_name'   => 'nullable|string',
            'next_of_kin_phone'  => 'nullable|string',
            'lease_end_date'     => 'nullable|date',
            'notice_period_days' => 'nullable|integer|min:0',
        ]);
        $tenant->update($data);
        return response()->json($tenant->fresh());
    }

    public function moveOut(Request $request, Tenant $tenant): JsonResponse
    {
        $request->validate(['move_out_date' => 'required|date']);
        $tenant->update(['move_out_date' => $request->move_out_date, 'status' => 'moved_out']);
        if ($tenant->unit) {
            $tenant->unit->update(['status' => 'vacant']);
            Notification::create([
                'user_id'          => $tenant->landlord_id,
                'title'            => 'Unit Now Vacant',
                'message'          => "Unit {$tenant->unit->unit_number} is now vacant after {$tenant->name} moved out.",
                'type'             => 'unit_vacant',
                'notifiable_type'  => Unit::class,
                'notifiable_id'    => $tenant->unit_id,
            ]);
        }
        return response()->json(['message' => "{$tenant->name} moved out successfully."]);
    }

    public function balance(Request $request, Tenant $tenant): JsonResponse
    {
        $period  = $request->get('period', now()->format('Y-m'));
        $rent    = $tenant->getRentAmount();
        $penalty = (float)$tenant->penalties()->where('period_month',$period)->sum('total_penalty');
        $water   = (float)WaterReading::where('unit_id',$tenant->unit_id)->where('period_month',$period)->sum('amount_billed');
        $service = (float)$tenant->serviceCharges()->where('period_month',$period)->sum('amount');
        $paid    = (float)$tenant->payments()->where('period_month',$period)->sum('amount');

        return response()->json([
            'tenant'       => $tenant->only('id','name','phone'),
            'period'       => $period,
            'rent'         => $rent,
            'penalty'      => $penalty,
            'water'        => $water,
            'service_charge'=> $service,
            'total_charges'=> $rent + $penalty + $water + $service,
            'paid'         => $paid,
            'balance'      => max(0, $rent + $penalty + $water + $service - $paid),
        ]);
    }
}
