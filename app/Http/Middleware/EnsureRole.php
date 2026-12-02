<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasRole($roles)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Forbidden (Role insufficient)',
                ], 403);
            }

            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (Role insufficient)');
        }

        return $next($request);
    }
}
