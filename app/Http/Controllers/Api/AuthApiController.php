<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $action = (string) $request->query('action', '');

        if ($request->isMethod('post') && $action === 'login') {
            return $this->login($request);
        }
        if ($action === 'session') {
            return $this->session();
        }
        if ($action === 'logout') {
            return $this->logout($request);
        }

        return response()->json(['status' => 'error', 'message' => 'Invalid action'], 400);
    }

    public function login(Request $request): JsonResponse
    {
        $username = trim((string) $request->input('username', ''));
        $password = trim((string) $request->input('password', ''));

        if ($username === '' || $password === '') {
            return response()->json(['status' => 'error', 'message' => 'Username and password required'], 400);
        }

        $user = User::query()->where('username', $username)->where('status', 'active')->first();
        if ($user && Hash::check($password, $user->password_hash)) {
            Auth::login($user);
            $request->session()->regenerate();
            ActivityLogger::log('USER_LOGIN', 'เข้าสู่ระบบผ่าน API โดย: ' . $user->username, (int) $user->user_id);

            return response()->json([
                'status' => 'success',
                'user' => $user->toSafeArray(),
                'csrf_token' => csrf_token(),
            ]);
        }

        ActivityLogger::log('LOGIN_FAILED', 'พยายามเข้าสู่ระบบ API ไม่สำเร็จ สำหรับชื่อผู้ใช้: ' . $username);

        return response()->json(['status' => 'error', 'message' => 'Invalid credentials or suspended account'], 401);
    }

    public function session(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => 'unauthenticated'], 401);
        }

        return response()->json([
            'status' => 'authenticated',
            'user' => $user->toSafeArray(),
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if (Auth::check()) {
            ActivityLogger::log('USER_LOGOUT', 'ออกจากระบบ', (int) Auth::id());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['status' => 'logged_out']);
    }
}
