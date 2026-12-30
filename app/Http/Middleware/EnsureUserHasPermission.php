<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserHasPermission
{
    /** permission:a,b lets in anyone who holds a or b. */
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = Auth::guard('api')->user();

        if (! $user || ! array_intersect($permissions, $user->permissions())) {
            return response()->json(['message' => 'Your role does not allow this. Ask an administrator for access.'], 403);
        }

        return $next($request);
    }
}
