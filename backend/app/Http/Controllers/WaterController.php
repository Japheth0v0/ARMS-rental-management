<?php
namespace App\Http\Controllers;

use App\Models\WaterReading;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WaterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = WaterReading::with(['unit:id,unit_number', 'apartment:id,name']);

        if ($user->isLandlord()) {
            $query->where('landlord_id', $user->id);
        } elseif ($user->isCaretaker()) {
            $aptIds = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('apartment_id', $aptIds);
        }

        if ($request->apartment_id) $query->where('apartment_id', $request->apartment_id);
        if ($request->period_month) $query->where('period_month', $request->period_month);
        if ($request->unit_id)      $query->where('unit_id', $request->unit_id);

        return response()->json($query->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'unit_id'          => 'required|exists:units,id',
            'previous_reading' => 'required|numeric|min:0',
            'current_reading'  => 'required|numeric|gte:previous_reading',
            'rate_per_unit'    => 'required|numeric|min:0',
            'period_month'     => 'required|date_format:Y-m',
            'reading_date'     => 'required|date',
        ]);

        $unit = Unit::with('apartment')->findOrFail($data['unit_id']);

        $unitsUsed   = $data['current_reading'] - $data['previous_reading'];
        $amountBilled = $unitsUsed * $data['rate_per_unit'];

        $reading = WaterReading::create(array_merge($data, [
            'apartment_id'  => $unit->apartment_id,
            'landlord_id'   => $unit->apartment->landlord_id,
            'recorded_by'   => $request->user()->id,
            'units_used'    => $unitsUsed,
            'amount_billed' => $amountBilled,
            'is_paid'       => false,
        ]));

        return response()->json($reading->load('unit:id,unit_number', 'apartment:id,name'), 201);
    }
}
