<?php
namespace App\Http\Controllers;

use App\Models\UnitType;
use App\Models\Unit;
use App\Models\Apartment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UnitTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = UnitType::with('apartment:id,name')->withCount('units');
        if ($request->apartment_id) $query->where('apartment_id', $request->apartment_id);
        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord()) return response()->json(['message' => 'Unauthorized.'], 403);

        $data = $request->validate([
            'apartment_id' => 'required|exists:apartments,id',
            'name'         => 'required|string|max:100',
            'description'  => 'nullable|string',
            'rent_amount'  => 'required|numeric|min:0',
        ]);

        $apt = Apartment::findOrFail($data['apartment_id']);
        if ($apt->landlord_id !== $user->id) return response()->json(['message' => 'Unauthorized.'], 403);

        $unitType = UnitType::create($data);
        return response()->json($unitType->loadCount('units'), 201);
    }

    public function update(Request $request, UnitType $unitType): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $unitType->apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $data = $request->validate([
            'name'        => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'rent_amount' => 'sometimes|numeric|min:0',
        ]);
        $unitType->update($data);
        return response()->json($unitType->fresh()->loadCount('units'));
    }

    public function destroy(Request $request, UnitType $unitType): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $unitType->apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        if ($unitType->units()->count() > 0) {
            return response()->json(['message' => 'Cannot delete: unit type has units assigned.'], 422);
        }
        $unitType->delete();
        return response()->json(['message' => 'Unit type deleted.']);
    }
}

class UnitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Unit::with(['apartment:id,name','unitType','activeTenant:id,name,phone,unit_id']);

        if ($user->isLandlord()) {
            $query->whereHas('apartment', fn($q) => $q->where('landlord_id', $user->id));
        } elseif ($user->isCaretaker()) {
            $aptIds = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('apartment_id', $aptIds);
        }

        if ($request->apartment_id) $query->where('apartment_id', $request->apartment_id);
        if ($request->unit_type_id) $query->where('unit_type_id', $request->unit_type_id);
        if ($request->status)       $query->where('status', $request->status);

        return response()->json($query->orderBy('unit_number')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord()) return response()->json(['message' => 'Unauthorized.'], 403);

        $data = $request->validate([
            'apartment_id'       => 'required|exists:apartments,id',
            'unit_type_id'       => 'required|exists:unit_types,id',
            'unit_number'        => 'required|string|max:20',
            'floor'              => 'nullable|string|max:30',
            'water_meter_number' => 'nullable|string|max:50',
        ]);

        $apt = Apartment::findOrFail($data['apartment_id']);
        if ($apt->landlord_id !== $user->id) return response()->json(['message' => 'Unauthorized.'], 403);

        $exists = Unit::where('apartment_id',$data['apartment_id'])->where('unit_number',$data['unit_number'])->exists();
        if ($exists) return response()->json(['message' => "Unit {$data['unit_number']} already exists in this apartment."], 422);

        $unit = Unit::create($data);
        return response()->json($unit->load('unitType'), 201);
    }

    public function update(Request $request, Unit $unit): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $unit->apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $data = $request->validate([
            'unit_type_id'       => 'sometimes|exists:unit_types,id',
            'unit_number'        => 'sometimes|string|max:20',
            'floor'              => 'nullable|string|max:30',
            'water_meter_number' => 'nullable|string|max:50',
        ]);
        $unit->update($data);
        return response()->json($unit->fresh()->load('unitType'));
    }

    public function destroy(Request $request, Unit $unit): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $unit->apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        if ($unit->activeTenant) {
            return response()->json(['message' => 'Cannot delete a unit with an active tenant.'], 422);
        }
        $unit->delete();
        return response()->json(['message' => 'Unit deleted.']);
    }
}
