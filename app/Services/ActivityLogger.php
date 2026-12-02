<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(string $action, ?string $details = null, ?int $userId = null): void
    {
        $uid = $userId ?? Auth::id();
        $req = request();

        ActivityLog::create([
            'user_id' => $uid,
            'action' => $action,
            'details' => $details,
            'ip_address' => $req ? $req->ip() : '127.0.0.1',
            'user_agent' => $req ? substr((string) $req->userAgent(), 0, 500) : 'CLI',
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
    }
}
