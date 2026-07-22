<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->role) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Unauthorized'], 403)
                : redirect()->route('admin.login');
        }

        if ($user->role->name !== 'super_admin' && ! in_array($user->role->name, $roles)) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Insufficient permissions'], 403)
                : abort(403, 'Insufficient permissions');
        }

        return $next($request);
    }
}
