<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $me = Auth::guard('api')->user();

        return response()->json([
            'roles' => Role::withCount('users')->orderByDesc('is_system')->orderBy('name')->get()
                ->map(fn (Role $role) => $this->present($role) + ['assignable' => $me->canAssign($role)]),
            'permission_groups' => collect(config('permissions'))->map(fn ($g) => [
                'group' => $g['group'],
                'description' => $g['description'] ?? null,
                'permissions' => collect($g['permissions'])->map(fn ($label, $key) => compact('key', 'label'))->values(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validator = $this->validator($request);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $base = Str::slug($request->name) ?: 'role';
        $slug = $base;

        for ($i = 2; Role::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $role = Role::create([
            'slug' => $slug,
            'name' => $request->name,
            'description' => $request->description,
            'permissions' => Role::normalise($request->permissions),
        ]);

        return response()->json($this->present($role->loadCount('users')), 201);
    }

    public function update(Request $request, Role $role)
    {
        if ($role->slug === 'admin') {
            return response()->json(['message' => 'The Administrator role always has full access.'], 422);
        }

        $validator = $this->validator($request, $role);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // The slug stays the same, because users.role points at it
        $role->update([
            'name' => $request->name,
            'description' => $request->description,
            'permissions' => Role::normalise($request->permissions),
        ]);

        return response()->json($this->present($role->loadCount('users')));
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return response()->json(['message' => 'Built-in roles cannot be deleted.'], 422);
        }

        if ($role->users()->exists()) {
            return response()->json(['message' => 'Give the people with this role another one first.'], 422);
        }

        $role->delete();

        return response()->json(['message' => 'Role deleted']);
    }

    private function validator(Request $request, ?Role $role = null)
    {
        return Validator::make($request->all(), [
            'name' => 'required|string|max:60|unique:roles,name' . ($role ? ',' . $role->id : ''),
            'description' => 'nullable|string|max:255',
            'permissions' => 'present|array',
            'permissions.*' => 'string|in:' . implode(',', Role::allPermissions()),
        ]);
    }

    private function present(Role $role): array
    {
        return [
            'id' => $role->id,
            'slug' => $role->slug,
            'name' => $role->name,
            'description' => $role->description,
            'is_system' => (bool) $role->is_system,
            'permissions' => $role->grantedPermissions(),
            'users_count' => $role->users_count,
        ];
    }
}
