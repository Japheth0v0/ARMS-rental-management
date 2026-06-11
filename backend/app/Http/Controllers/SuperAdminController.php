<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Apartment;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class SuperAdminController extends Controller
{
    private function requireSuperAdmin(Request $request): ?JsonResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Super admin access required.'], 403);
        }
        return null;
    }

    public function stats(Request $request): JsonResponse
    {
        if ($err = $this->requireSuperAdmin($request)) return $err;
        return response()->json([
            'total_landlords'   => User::where('role','landlord')->count(),
            'active_landlords'  => User::where('role','landlord')->where('is_active',true)->count(),
            'total_caretakers'  => User::where('role','caretaker')->count(),
            'total_apartments'  => Apartment::count(),
            'active_apartments' => Apartment::where('is_active',true)->count(),
            'total_tenants'     => Tenant::where('status','active')->count(),
        ]);
    }

    public function landlords(Request $request): JsonResponse
    {
        if ($err = $this->requireSuperAdmin($request)) return $err;
        $landlords = User::where('role','landlord')
            ->withCount('apartments')
            ->orderBy('name')
            ->get();
        return response()->json($landlords);
    }

    public function createLandlord(Request $request): JsonResponse
    {
        if ($err = $this->requireSuperAdmin($request)) return $err;
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'required|string|max:20',
            'password' => 'required|min:8',
        ]);
        $landlord = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'],
            'role'      => 'landlord',
            'password'  => Hash::make($data['password']),
            'is_active' => true,
        ]);
        return response()->json($landlord, 201);
    }

    public function updateLandlord(Request $request, User $user): JsonResponse
    {
        if ($err = $this->requireSuperAdmin($request)) return $err;
        $data = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'email'     => 'sometimes|email|unique:users,email,'.$user->id,
            'phone'     => 'sometimes|string|max:20',
            'is_active' => 'sometimes|boolean',
            'password'  => 'nullable|min:8',
        ]);
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $user->update($data);
        return response()->json($user->fresh()->loadCount('apartments'));
    }

    public function deactivateLandlord(Request $request, User $user): JsonResponse
    {
        if ($err = $this->requireSuperAdmin($request)) return $err;
        $user->update(['is_active' => false]);
        return response()->json(['message' => "{$user->name} has been deactivated."]);
    }
}
