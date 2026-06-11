<?php
namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ApartmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Apartment::with(['caretakers:id,name,phone,email','unitTypes','units.unitType']);

        if ($user->isLandlord()) {
            $query->where('landlord_id', $user->id);
        } elseif ($user->isCaretaker()) {
            $query->whereHas('caretakers', fn($q) => $q->where('users.id', $user->id));
        }

        $apartments = $query->get()->map(fn($apt) => array_merge($apt->toArray(), [
            'occupied_count' => $apt->occupiedCount(),
            'vacant_count'   => $apt->vacantCount(),
        ]));

        return response()->json($apartments);
    }

    public function show(Request $request, Apartment $apartment): JsonResponse
    {
        $this->authorizeAccess($request->user(), $apartment);
        return response()->json(
            $apartment->load([
                'caretakers:id,name,phone,email',
                'unitTypes',
                'units.unitType',
                'units.activeTenant:id,name,phone,unit_id',
            ])->append([])
        );
    }

    public function store(Request $request): JsonResponse
    {
        if (!$request->user()->isLandlord()) {
            return response()->json(['message' => 'Only landlords can add apartments.'], 403);
        }
        $data = $request->validate([
            'name'       => 'required|string|max:255',
            'location'   => 'required|string|max:255',
            'address'    => 'nullable|string',
            'water_rate' => 'required|numeric|min:0',
        ]);
        $data['landlord_id'] = $request->user()->id;
        $data['is_active']   = true;
        $apt = Apartment::create($data);
        return response()->json($apt->load('unitTypes','units'), 201);
    }

    public function update(Request $request, Apartment $apartment): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $data = $request->validate([
            'name'       => 'sometimes|string|max:255',
            'location'   => 'sometimes|string|max:255',
            'address'    => 'nullable|string',
            'water_rate' => 'sometimes|numeric|min:0',
        ]);
        $apartment->update($data);
        return response()->json($apartment->fresh());
    }

    public function sell(Request $request, Apartment $apartment): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $request->validate(['sold_notes' => 'nullable|string']);
        $apartment->update([
            'is_active'  => false,
            'sold_date'  => now()->toDateString(),
            'sold_notes' => $request->sold_notes,
        ]);
        return response()->json(['message' => 'Apartment marked as sold.']);
    }

    public function destroy(Request $request, Apartment $apartment): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $activeCount = $apartment->tenants()->where('status','active')->count();
        if ($activeCount > 0) {
            return response()->json([
                'message' => "Cannot delete: {$activeCount} active tenant(s). Move them out first.",
            ], 422);
        }
        $apartment->delete();
        return response()->json(['message' => 'Apartment deleted.']);
    }

    public function assignCaretaker(Request $request, Apartment $apartment): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $request->validate(['caretaker_id' => 'required|exists:users,id']);
        $caretaker = User::findOrFail($request->caretaker_id);
        if (!$caretaker->isCaretaker()) {
            return response()->json(['message' => 'The selected user is not a caretaker.'], 422);
        }
        $apartment->caretakers()->syncWithoutDetaching([$caretaker->id]);
        return response()->json(['message' => "{$caretaker->name} assigned to {$apartment->name}."]);
    }

    public function removeCaretaker(Request $request, Apartment $apartment): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord() || $apartment->landlord_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $request->validate(['caretaker_id' => 'required|exists:users,id']);
        $apartment->caretakers()->detach($request->caretaker_id);
        return response()->json(['message' => 'Caretaker removed from apartment.']);
    }

    public function myCaretakers(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $caretakers = User::where('role','caretaker')
            ->where('landlord_id', $user->id)
            ->with(['assignedApartments:id,name'])
            ->get(['id','name','email','phone','is_active']);
        return response()->json($caretakers);
    }

    private function authorizeAccess(User $user, Apartment $apt): void
    {
        if ($user->isLandlord() && $apt->landlord_id !== $user->id) {
            abort(403, 'This apartment does not belong to you.');
        }
        if ($user->isCaretaker()) {
            $ok = $user->assignedApartments()->where('apartments.id', $apt->id)->exists();
            if (!$ok) abort(403, 'You are not assigned to this apartment.');
        }
    }
}
