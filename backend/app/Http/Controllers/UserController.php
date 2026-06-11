<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isSuperAdmin()) {
            return response()->json(User::whereIn('role', ['landlord', 'caretaker'])->get());
        }
        if ($user->isLandlord()) {
            $caretakers = User::where('role', 'caretaker')
                ->where('landlord_id', $user->id)
                ->with(['assignedApartments:id,name'])
                ->get();
            return response()->json($caretakers);
        }
        return response()->json([], 403);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isLandlord()) return response()->json(['message' => 'Unauthorized.'], 403);

        $data = $request->validate([
            'name'     => 'required|string',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'required|string',
            'password' => 'required|min:8',
        ]);

        $caretaker = User::create([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'phone'       => $data['phone'],
            'role'        => 'caretaker',
            'password'    => Hash::make($data['password']),
            'is_active'   => true,
            'landlord_id' => $user->id,
        ]);

        return response()->json($caretaker, 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        if (!$actor->isLandlord() && !$actor->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        if ($actor->isLandlord() && $user->landlord_id !== $actor->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $data = $request->validate([
            'name'      => 'sometimes|string',
            'email'     => 'sometimes|email|unique:users,email,' . $user->id,
            'phone'     => 'sometimes|string',
            'is_active' => 'sometimes|boolean',
            'password'  => 'nullable|min:8',
        ]);
        if (!empty($data['password'])) $data['password'] = Hash::make($data['password']);
        else unset($data['password']);
        $user->update($data);
        return response()->json($user->fresh());
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        if (!$actor->isLandlord() && !$actor->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        if ($actor->isLandlord() && $user->landlord_id !== $actor->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $user->delete();
        return response()->json(['message' => 'User deleted.']);
    }
}
