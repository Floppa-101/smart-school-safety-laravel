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
    public const QUICK_LOGIN_ROLES = [
        'super_admin' => [
            'role_id' => 1,
            'username' => 'superadmin',
            'title' => 'super_admin',
            'thai' => 'ผู้ดูแลระบบสูงสุด',
            'desc' => 'จัดการระบบทั้งหมด ผู้ใช้ สิทธิ์ อาคาร และเหตุฉุกเฉิน',
            'accent' => '#7c3aed',
        ],
        'admin' => [
            'role_id' => 2,
            'username' => 'admin',
            'title' => 'admin',
            'thai' => 'ผู้ดูแลความปลอดภัย',
            'desc' => 'ประกาศเหตุฉุกเฉิน จัดการอาคาร ห้อง และผู้ใช้งาน',
            'accent' => '#dc2626',
        ],
        'staff' => [
            'role_id' => 3,
            'username' => 'staff01',
            'title' => 'staff',
            'thai' => 'เจ้าหน้าที่กู้ภัย / พยาบาล',
            'desc' => 'ติดตาม Rescue Monitor ดูตำแหน่งผู้ประสบเหตุ และเซนเซอร์',
            'accent' => '#0284c7',
        ],
        'teacher' => [
            'role_id' => 4,
            'username' => 'teacher_danai',
            'title' => 'teacher',
            'thai' => 'ครู / บุคลากร',
            'desc' => 'รับแจ้งเตือน ยืนยันตำแหน่ง แจ้งเหตุ และส่งสัญญาณ SOS',
            'accent' => '#d97706',
        ],
        'student' => [
            'role_id' => 4,
            'username' => 'student_tananya',
            'title' => 'student',
            'thai' => 'นักเรียน',
            'desc' => 'รับแจ้งเตือน ดูแผนผังหนีภัย ยืนยันความปลอดภัย และ SOS',
            'accent' => '#00a86b',
        ],
    ];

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
            'quickRoles' => self::QUICK_LOGIN_ROLES,
        ]);
    }

    public function login(Request $request)
    {
        if ($request->filled('quick_role')) {
            return $this->quickLogin($request, (string) $request->input('quick_role'));
        }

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

    public function quickLogin(Request $request, string $role)
    {
        $isAjax = $request->ajax() || $request->expectsJson() || $request->boolean('ajax');
        $roleKey = trim($role);

        if (!isset(self::QUICK_LOGIN_ROLES[$roleKey])) {
            $err = 'ไม่พบบทบาทผู้ใช้งานที่เลือก';
            return $isAjax
                ? response()->json(['success' => false, 'error' => $err], 400)
                : back()->withErrors(['auth' => $err]);
        }

        $meta = self::QUICK_LOGIN_ROLES[$roleKey];
        $user = User::query()->where('username', $meta['username'])->where('status', 'active')->first()
            ?? User::query()->where('role_id', $meta['role_id'])->where('status', 'active')->orderBy('user_id')->first()
            ?? User::query()->where('role_id', $meta['role_id'])->orderBy('user_id')->first();

        if (!$user) {
            $err = 'ไม่พบบัญชีผู้ใช้สำหรับบทบาท ' . $roleKey . ' ในฐานข้อมูล';
            return $isAjax
                ? response()->json(['success' => false, 'error' => $err], 404)
                : back()->withErrors(['auth' => $err]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        session([
            'active_role_display' => $roleKey,
            'active_role_user_id' => (int) $user->user_id,
        ]);

        ActivityLogger::log('USER_LOGIN', "เข้าสู่ระบบแบบคลิกเดียว ({$roleKey}) โดย: {$user->username}", (int) $user->user_id);

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'redirect' => route('dashboard'),
                'user' => $user->toSafeArray(),
            ]);
        }

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            ActivityLogger::log('USER_LOGOUT', 'ออกจากระบบ', (int) Auth::id());
        }
        $request->session()->forget(['active_role_display', 'active_role_user_id']);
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
