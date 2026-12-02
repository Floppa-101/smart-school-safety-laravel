@extends('layouts.app', ['title' => 'จัดการผู้ใช้และสิทธิ์ (User Management)'])

@section('content')
<div id="user-mgmt-header" class="safety-card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h2 class="safety-page-title">จัดการบัญชีผู้ใช้งานและกำหนดสิทธิ์ (User Management)</h2>
        <p style="margin: 0.25rem 0 0; color: #64748b; font-size: 0.88rem;">ระบบกำหนดสิทธิ์ 4 ระดับ (Super Admin, Admin, Staff, User)</p>
    </div>
    <span class="p-tag p-tag-secondary"><i class="pi pi-users"></i> กำหนดสิทธิ์ผู้ใช้</span>
</div>

<section id="create-user-section" class="safety-card">
    <h3 style="margin: 0 0 1rem; font-size: 1.05rem;">เพิ่มบัญชีผู้ใช้งานใหม่</h3>
    <form action="{{ route('users.store') }}" method="POST">
        @csrf
        <div class="safety-form-grid-2">
            <div><label for="username" class="form-label">ชื่อบัญชีผู้ใช้:</label><input type="text" id="username" name="username" class="form-control" required></div>
            <div><label for="full_name" class="form-label">ชื่อ-นามสกุล:</label><input type="text" id="full_name" name="full_name" class="form-control" required></div>
            <div><label for="password" class="form-label">รหัสผ่าน:</label><input type="password" id="password" name="password" class="form-control" required></div>
            <div>
                <label for="role_id" class="form-label">บทบาทผู้ใช้งาน (Role):</label>
                <select id="role_id" name="role_id" class="form-control">
                    @foreach ($roles as $r)
                        @if ((int) $r->role_id === 1 && !auth()->user()->hasRole('super_admin')) @continue @endif
                        <option value="{{ $r->role_id }}" {{ (int) $r->role_id === 4 ? 'selected' : '' }}>{{ $r->role_name }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="class_dept" class="form-label">ชั้นเรียน / สังกัด:</label><input type="text" id="class_dept" name="class_dept" class="form-control"></div>
            <div><label for="phone" class="form-label">เบอร์โทรศัพท์:</label><input type="text" id="phone" name="phone" class="form-control"></div>
            <div><label for="line_id" class="form-label">LINE ID:</label><input type="text" id="line_id" name="line_id" class="form-control"></div>
        </div>
        <div style="margin-top: 1rem;">
            <button type="submit" class="btn btn-primary"><i class="pi pi-check"></i><span>บันทึกสร้างบัญชี</span></button>
        </div>
    </form>
</section>

<section id="user-list-section" class="safety-card">
    <h3 style="margin: 0 0 1rem; font-size: 1.05rem;">รายชื่อบัญชีผู้ใช้งานในระบบ ({{ count($users) }} บัญชี)</h3>
    <div class="table-responsive">
        <table class="tp-table" id="users-table">
            <thead><tr><th>ID</th><th>ชื่อบัญชี</th><th>ชื่อ-นามสกุล</th><th>บทบาท</th><th>สังกัด</th><th>สถานะ</th><th>การจัดการ</th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td>{{ $u->user_id }}</td>
                        <td><code>{{ $u->username }}</code></td>
                        <td style="font-weight: 600;">{{ $u->full_name }}</td>
                        <td><span class="tp-role-pill {{ $u->roleName() }}">{{ $u->roleName() }}</span></td>
                        <td>{{ $u->class_dept ?? '-' }}</td>
                        <td><span class="p-tag {{ $u->status === 'active' ? 'p-tag-success' : 'p-tag-danger' }}">{{ $u->status === 'active' ? 'ปกติ' : 'ถูกระงับ' }}</span></td>
                        <td>
                            @if ((int) $u->user_id !== (int) auth()->id())
                                <form action="{{ route('users.status') }}" method="POST" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $u->user_id }}">
                                    <input type="hidden" name="status" value="{{ $u->status === 'active' ? 'suspended' : 'active' }}">
                                    <button type="submit" class="btn btn-outline" style="padding: 0.35rem 0.75rem; font-size: 0.8rem;">
                                        {{ $u->status === 'active' ? 'ระงับบัญชี' : 'เปิดใช้งาน' }}
                                    </button>
                                </form>
                            @else
                                <span class="p-tag p-tag-secondary">(บัญชีของคุณ)</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
