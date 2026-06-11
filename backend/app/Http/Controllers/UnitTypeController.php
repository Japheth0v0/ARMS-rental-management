<?php
namespace App\Http\Controllers;

use App\Models\UnitType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UnitTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = UnitType::with('apartment:id,name');

        if ($request->apartment_id) {
            $query->where('apartment_id', $request->apartment_id);
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'apartment_id' => 'required|exists:apartments,id',
            'name'         => 'required|string|max:255',
            'description'  => 'nullable|string',
            'rent_amount'  => 'required|numeric|min:0',
        ]);

        $unitType = UnitType::create($data);

        return response()->json($unitType->load('apartment:id,name'), 201);
    }

    public function update(Request $request, UnitType $unitType): JsonResponse
    {
        $data = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'rent_amount' => 'sometimes|numeric|min:0',
        ]);

        $unitType->update($data);

        return response()->json($unitType->fresh()->load('apartment:id,name'));
    }

    public function destroy(UnitType $unitType): JsonResponse
    {
        $unitType->delete();

        return response()->json(['message' => 'Unit type deleted.']);
    }
}
