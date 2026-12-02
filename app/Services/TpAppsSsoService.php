<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class TpAppsSsoService
{
    public function getSsoLoginUrl(): string
    {
        $returnTo = route('sso.callback');

        return rtrim((string) config('safety.tp_apps_api_base'), '/')
            . '/auth/sso?project=' . rawurlencode((string) config('safety.tp_apps_project_id'))
            . '&return_to=' . rawurlencode($returnTo);
    }

    public function verifyTokenAndFetchUser(string $userToken): array
    {
        $endpoint = rtrim((string) config('safety.tp_apps_api_base'), '/') . '/user/me';
        $response = Http::withToken($userToken)
            ->timeout(10)
            ->get($endpoint);

        if (!$response->ok()) {
            return ['ok' => false, 'detail' => 'HTTP ' . $response->status()];
        }

        $data = $response->json();
        if (!is_array($data) || empty($data['status']) || !is_array($data['user'] ?? null)) {
            return ['ok' => false, 'detail' => 'Invalid TP-APPS response'];
        }

        return ['ok' => true, 'user' => $data['user']];
    }

    public function loginFromTpApps(array $tpUser, string $userToken): bool
    {
        $username = trim((string) ($tpUser['student_id'] ?? $tpUser['teacher_id'] ?? $tpUser['user_id'] ?? ''));
        if ($username === '') {
            return false;
        }

        $firstName = trim((string) ($tpUser['firstname_th'] ?? ''));
        $lastName = trim((string) ($tpUser['surname_th'] ?? ''));
        $fullName = trim($firstName . ' ' . $lastName) ?: $username;

        $accountType = (string) ($tpUser['account_type'] ?? 'student');
        $level = trim((string) ($tpUser['level'] ?? ''));
        $room = trim((string) ($tpUser['room'] ?? ''));

        if ($accountType === 'teacher') {
            $classDept = 'บุคลากร';
        } elseif ($level !== '' && $room !== '') {
            $classDept = $level . '/' . $room;
        } else {
            $classDept = $level !== '' ? $level : 'นักเรียน';
        }

        $user = User::query()->where('username', $username)->first();
        if ($user) {
            if ($user->status !== 'active') {
                return false;
            }
            $user->update([
                'full_name' => $fullName,
                'class_dept' => $classDept,
            ]);
        } else {
            $user = User::create([
                'username' => $username,
                'password_hash' => Hash::make(bin2hex(random_bytes(16))),
                'full_name' => $fullName,
                'role_id' => 4,
                'class_dept' => $classDept,
                'status' => 'active',
            ]);
        }

        Auth::login($user);
        session()->regenerate();
        session(['tp_user_token' => $userToken]);

        ActivityLogger::log('USER_LOGIN', 'เข้าสู่ระบบผ่าน TP-APPS SSO โดย: ' . $username, (int) $user->user_id);

        return true;
    }
}
