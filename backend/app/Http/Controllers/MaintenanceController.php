<?php
namespace App\Http\Controllers;

use App\Models\MaintenanceRequest;
use App\Models\Notification;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MaintenanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = MaintenanceRequest::with(['unit:id,unit_number', 'apartment:id,name', 'reportedBy:id,name', 'assignedTo:id,name']);

        if ($user->isLandlord()) {
            $query->where('landlord_id', $user->id);
        } elseif ($user->isCaretaker()) {
            $aptIds = $user->assignedApartments()->pluck('apartments.id');
            $query->whereIn('apartment_id', $aptIds);
        }

        if ($request->apartment_id) $query->where('apartment_id', $request->apartment_id);
        if ($request->status)       $query->where('status', $request->status);
        if ($request->priority)     $query->where('priority', $request->priority);

        return response()->json($query->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'unit_id'     => 'required|exists:units,id',
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'priority'    => 'required|in:low,medium,high,urgent',
        ]);

        $unit = Unit::with('apartment')->findOrFail($data['unit_id']);
        $data['apartment_id'] = $unit->apartment_id;
        $data['landlord_id']  = $unit->apartment->landlord_id;
        $data['reported_by']  = $request->user()->id;
        $data['status']       = 'pending';

        $maintenance = MaintenanceRequest::create($data);

        Notification::create([
            'user_id'         => $unit->apartment->landlord_id,
            'title'           => 'New Maintenance Request',
            'message'         => "New {$data['priority']} priority request for Unit {$unit->unit_number}: {$data['title']}",
            'type'            => 'maintenance_update',
            'notifiable_type' => MaintenanceRequest::class,
            'notifiable_id'   => $maintenance->id,
        ]);

        return response()->json($maintenance->load('unit:id,unit_number', 'reportedBy:id,name'), 201);
    }

    public function update(Request $request, MaintenanceRequest $maintenance): JsonResponse
    {
        $data = $request->validate([
            'status'           => 'sometimes|in:pending,in_progress,resolved,cancelled',
            'repair_cost'      => 'nullable|numeric|min:0',
            'resolved_date'    => 'nullable|date',
            'resolution_notes' => 'nullable|string',
            'assigned_to'      => 'nullable|exists:users,id',
        ]);
        $maintenance->update($data);
        return response()->json($maintenance->fresh()->load('unit:id,unit_number', 'assignedTo:id,name'));
    }

    public function destroy(MaintenanceRequest $maintenance): JsonResponse
    {
        $maintenance->delete();
        return response()->json(['message' => 'Request deleted.']);
    }
}
