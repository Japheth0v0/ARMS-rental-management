<?php
namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Unit;
use App\Models\Tenant;
use App\Services\DepositService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class InspectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Inspection::with(['unit:id,unit_number', 'tenant:id,name', 'conductedBy:id,name']);

        if ($user->isLandlord()) {
            $query->where('landlord_id', $user->id);
        } elseif ($user->isCaretaker()) {
            $aptIds = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('apartment_id', $aptIds);
        }

        if ($request->unit_id)   $query->where('unit_id', $request->unit_id);
        if ($request->tenant_id) $query->where('tenant_id', $request->tenant_id);
        if ($request->type)      $query->where('type', $request->type);

        return response()->json($query->latest()->get());
    }

    public function store(Request $request, DepositService $depositService): JsonResponse
    {
        $data = $request->validate([
            'unit_id'         => 'required|exists:units,id',
            'tenant_id'       => 'required|exists:tenants,id',
            'type'            => 'required|in:check_in,check_out',
            'inspection_date' => 'required|date',
            'walls'           => 'required|in:good,fair,damaged',
            'windows'         => 'required|in:good,fair,damaged',
            'doors'           => 'required|in:good,fair,damaged',
            'floor'           => 'required|in:good,fair,damaged',
            'sink'            => 'required|in:good,fair,damaged',
            'toilet'          => 'required|in:good,fair,damaged',
            'electrical'      => 'required|in:good,fair,damaged',
            'water_system'    => 'required|in:good,fair,damaged',
            'damage_notes'    => 'nullable|string',
            'repair_cost'     => 'nullable|numeric|min:0',
        ]);

        $unit = Unit::with('apartment')->findOrFail($data['unit_id']);
        $data['apartment_id'] = $unit->apartment_id;
        $data['landlord_id']  = $unit->apartment->landlord_id;
        $data['conducted_by'] = $request->user()->id;
        $data['is_complete']  = true;
        $data['repair_cost']  = $data['repair_cost'] ?? 0;

        $inspection = Inspection::create($data);

        if ($data['type'] === 'check_out') {
            $tenant = Tenant::findOrFail($data['tenant_id']);
            $depositService->processRefund($tenant, $inspection);
        }

        return response()->json($inspection->load('unit:id,unit_number', 'tenant:id,name', 'conductedBy:id,name'), 201);
    }
}
