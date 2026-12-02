<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasPermission($permission)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Forbidden (Permission denied: {$permission})",
                ], 403);
            }

            abort(403, "คุณไม่มีสิทธิ์ดำเนินการนี้ (Permission denied: {$permission})");
        }

        return $next($request);
    }
}
