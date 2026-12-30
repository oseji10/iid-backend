<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(
            User::select('id', 'name', 'email', 'role', 'created_at')->orderBy('name')->get()
                ->map(fn (User $user) => $user->toArray() + ['is_super_admin' => $user->isSuperAdmin()])
        );
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|exists:roles,slug',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($refusal = $this->refuseRole($request->role)) {
            return $refusal;
        }

        // No Hash::make() needed — the 'hashed' cast on the model hashes
        // it when the attribute is set. Hashing it here too would double-hash it.
        $user = User::create($request->only('name', 'email', 'password', 'role'));

        return response()->json($user, 201);
    }

    public function show(User $user)
    {
        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'role' => 'sometimes|exists:roles,slug',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        if ($refusal = $this->refuseChange($user, $request->input('role'))) {
            return $refusal;
        }

        if ($user->isSuperAdmin() && $request->has('email') && strcasecmp($request->email, $user->email) !== 0) {
            return response()->json(['message' => 'The super admin email is set in the .env file.'], 422);
        }

        $user->update($request->only('name', 'email', 'role'));

        return response()->json($user);
    }

    /** Give several people the same role. All of them change, or none. */
    public function assignRole(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|distinct|exists:users,id',
            'role' => 'required|exists:roles,slug',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $users = User::whereIn('id', $request->user_ids)->get();

        foreach ($users as $user) {
            if ($refusal = $this->refuseChange($user, $request->role)) {
                return $refusal;
            }
        }

        User::whereIn('id', $users->modelKeys())->update(['role' => $request->role]);

        return response()->json(['message' => 'Role assigned', 'updated' => $users->count()]);
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::guard('api')->id()) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        if ($refusal = $this->refuseChange($user)) {
            return $refusal;
        }

        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }

    /** Nobody changes their own role, or an account with more access than they have. */
    private function refuseChange(User $user, ?string $newRole = null)
    {
        $me = Auth::guard('api')->user();

        if ($user->isSuperAdmin() && $user->id !== $me->id) {
            return response()->json(['message' => 'Only the super admin can change this account.'], 403);
        }

        if ($newRole !== null && $newRole !== $user->role) {
            // Also keeps at least one administrator in place
            if ($user->id === $me->id) {
                return response()->json(['message' => 'You cannot change your own role.'], 422);
            }

            if ($refusal = $this->refuseRole($newRole)) {
                return $refusal;
            }
        }

        return $user->id === $me->id ? null : $this->refuseRole($user->role);
    }

    private function refuseRole(string $slug)
    {
        $role = Role::firstWhere('slug', $slug);

        return ! $role || Auth::guard('api')->user()->canAssign($role)
            ? null
            : response()->json(['message' => "Only someone with the same access can manage {$role->name} accounts."], 403);
    }
}
