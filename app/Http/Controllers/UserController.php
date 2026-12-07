<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()->orderBy('role_id')->get();
        $users = User::query()
            ->with('role')
            ->orderBy('role_id')
            ->orderBy('user_id')
            ->get();

        return view('users', [
            'roles' => $roles,
            'users' => $users,
        ]);
    }

    public function store(CreateUserRequest $request): RedirectResponse
    {
        $roleId = (int) $request->input('role_id');
        $actor = $request->user();

        if ($roleId === 1 && !$actor->hasRole('super_admin')) {
            return back()->withErrors(['role_id' => 'คุณไม่มีสิทธิ์สร้างบัญชีระดับ Super Admin'])->withInput();
        }

        $user = User::create([
            'username' => trim((string) $request->input('username')),
            'full_name' => trim((string) $request->input('full_name')),
            'password_hash' => Hash::make((string) $request->input('password')),
            'role_id' => $roleId,
            'class_dept' => trim((string) $request->input('class_dept', '')),
            'phone' => trim((string) $request->input('phone', '')),
            'line_id' => trim((string) $request->input('line_id', '')),
            'status' => 'active',
        ]);

        ActivityLogger::log('USER_CREATED', "สร้างบัญชีผู้ใช้ใหม่ [{$user->username}] ID: {$user->user_id}", (int) $actor->user_id);

        return back()->with('flash_success', "สร้างบัญชีผู้ใช้ '{$user->username}' สำเร็จเรียบร้อย");
    }

    public function toggleStatus(Request $request): RedirectResponse
    {
        $targetUserId = (int) $request->input('user_id', 0);
        $newStatus = $request->input('status') === 'active' ? 'active' : 'suspended';
        $actorId = (int) $request->user()->user_id;

        if ($targetUserId === $actorId) {
            return back()->withErrors(['user' => 'ไม่สามารถระงับบัญชีของตนเองได้']);
        }

        $target = User::query()->find($targetUserId);
        if (!$target) {
            return back()->withErrors(['user' => 'ไม่พบบัญชีผู้ใช้งาน']);
        }

        if ((int) $target->role_id === 1 && !$request->user()->hasRole('super_admin')) {
            return back()->withErrors(['user' => 'คุณไม่มีสิทธิ์เปลี่ยนสถานะบัญชีระดับ Super Admin']);
        }

        $target->update(['status' => $newStatus]);
        ActivityLogger::log('USER_STATUS_CHANGE', "เปลี่ยนสถานะผู้ใช้ ID {$targetUserId} เป็น {$newStatus}", $actorId);

        return back()->with('flash_success', 'เปลี่ยนสถานะผู้ใช้งานสำเร็จ');
    }
}
