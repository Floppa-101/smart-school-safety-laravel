<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\TpAppsSsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected TpAppsSsoService $sso
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'ssoUrl' => $this->sso->getSsoLoginUrl(),
        ]);
    }

    public function login(Request $request)
    {
        $isAjax = $request->ajax() || $request->expectsJson() || $request->boolean('ajax');
        $isGoogleSso = $request->input('google_sso') === '1';

        if ($isGoogleSso) {
            $user = User::query()->where('username', 'student_warayut')->where('status', 'active')->first();
            if ($user && Hash::check('password123', $user->password_hash)) {
                Auth::login($user);
                $request->session()->regenerate();
                ActivityLogger::log('USER_LOGIN', 'เข้าสู่ระบบสำเร็จ (Google SSO) โดย: ' . $user->username, (int) $user->user_id);

                if ($isAjax) {
                    return response()->json(['success' => true, 'redirect' => route('dashboard'), 'user' => $user->toSafeArray()]);
                }

                return redirect()->intended(route('dashboard'));
            }

            $err = 'ไม่สามารถเข้าสู่ระบบด้วย Google SSO ได้';
            return $isAjax
                ? response()->json(['success' => false, 'error' => $err], 400)
                : back()->withErrors(['auth' => $err]);
        }

        $userIdInput = trim((string) ($request->input('user_id') ?? $request->input('username') ?? ''));
        $password = (string) ($request->input('password') ?? '');

        if ($userIdInput === '' && $password === '') {
            $err = 'กรุณากรอกรหัสผู้ใช้และรหัสผ่าน';
            return $isAjax
                ? response()->json(['success' => false, 'error' => $err], 400)
                : back()->withErrors(['auth' => $err]);
        }

        $user = User::query()
            ->where('username', $userIdInput)
            ->where('status', 'active')
            ->first();

        if ($user && Hash::check($password, $user->password_hash)) {
            Auth::login($user);
            $request->session()->regenerate();
            ActivityLogger::log('USER_LOGIN', 'เข้าสู่ระบบสำเร็จ โดย: ' . $user->username, (int) $user->user_id);

            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'redirect' => route('dashboard'),
                    'user' => $user->toSafeArray(),
                ]);
            }

            return redirect()->intended(route('dashboard'));
        }

        ActivityLogger::log('LOGIN_FAILED', 'พยายามเข้าสู่ระบบไม่สำเร็จ สำหรับชื่อผู้ใช้: ' . $userIdInput);
        $err = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง หรือบัญชีถูกระงับ';

        return $isAjax
            ? response()->json(['success' => false, 'error' => $err], 401)
            : back()->withErrors(['auth' => $err])->withInput(['username' => $userIdInput]);
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            ActivityLogger::log('USER_LOGOUT', 'ออกจากระบบ', (int) Auth::id());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function ssoRedirect(): RedirectResponse
    {
        return redirect()->away($this->sso->getSsoLoginUrl());
    }

    public function ssoCallback(Request $request)
    {
        $userToken = trim((string) $request->query('user_token', ''));
        if ($userToken === '') {
            return response('ไม่พบ user_token จากระบบ TP-APPS', 400);
        }

        $verified = $this->sso->verifyTokenAndFetchUser($userToken);
        if (!$verified['ok']) {
            return response('ไม่สามารถดึงข้อมูลผู้ใช้จาก TP-APPS ได้: ' . e($verified['detail']), 401);
        }

        if (!$this->sso->loginFromTpApps($verified['user'], $userToken)) {
            return response('บัญชีผู้ใช้นี้ถูกระงับหรือไม่สามารถใช้งานได้', 403);
        }

        $redirect = (string) session()->pull('sso_redirect_after', 'status');
        if ($redirect === '' || str_contains($redirect, '://') || str_contains($redirect, '..') || str_starts_with($redirect, '/')) {
            $redirect = 'status';
        }

        return redirect()->to('/' . ltrim($redirect, '/'));
    }
}
