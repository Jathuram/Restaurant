<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $permissions = array_filter(array_map('trim', explode('|', $permission)));
        foreach ($permissions as $slug) {
            if ($user->hasPermission($slug)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Forbidden: insufficient permissions.'], 403);
        }

        abort(403, 'You do not have permission to access this resource.');
    }
}
