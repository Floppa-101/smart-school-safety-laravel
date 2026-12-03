<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SafetySystemSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['role_id' => 1, 'role_name' => 'super_admin', 'description' => 'Super Admin: จัดการระบบทั้งหมด เพิ่มผู้ดูแล กำหนดสิทธิ์และตั้งค่าอาคาร'],
            ['role_id' => 2, 'role_name' => 'admin', 'description' => 'Admin: ประกาศเหตุฉุกเฉิน ระบุจุดเกิดเหตุ จัดการสถานการณ์และติดตามข้อมูลผู้ใช้งาน'],
            ['role_id' => 3, 'role_name' => 'staff', 'description' => 'Staff: เจ้าหน้าที่ติดตามสถานการณ์ ดูข้อมูลที่ได้รับอนุญาต และรายงานผลการช่วยเหลือ'],
            ['role_id' => 4, 'role_name' => 'user', 'description' => 'User: นักเรียน/ครู/บุคลากร รับแจ้งเตือน ยืนยันตำแหน่ง แจ้งสถานะ และขอความช่วยเหลือ'],
        ];
        foreach ($roles as $r) {
            DB::table('roles')->insertOrIgnore($r);
        }

        $permissions = [
            ['permission_id' => 1, 'permission_name' => 'manage_users', 'description' => 'สร้าง แก้ไข ระงับบัญชีผู้ใช้งาน'],
            ['permission_id' => 2, 'permission_name' => 'manage_roles', 'description' => 'กำหนดบทบาทและสิทธิ์ผู้ใช้งาน'],
            ['permission_id' => 3, 'permission_name' => 'manage_buildings', 'description' => 'จัดการอาคาร ชั้น และห้อง'],
            ['permission_id' => 4, 'permission_name' => 'announce_incident', 'description' => 'ประกาศเหตุฉุกเฉินและกำหนดจุดเกิดเหตุ'],
            ['permission_id' => 5, 'permission_name' => 'update_incident', 'description' => 'เปลี่ยนสถานะเหตุการณ์และระงับเหตุ'],
            ['permission_id' => 6, 'permission_name' => 'view_all_locations', 'description' => 'ดูตำแหน่งและสถานะของผู้ใช้งานทุกคนบนแผนผัง'],
            ['permission_id' => 7, 'permission_name' => 'record_assistance', 'description' => 'บันทึกการตรวจสอบและผลการช่วยเหลือผู้ประสบเหตุ'],
            ['permission_id' => 8, 'permission_name' => 'confirm_location', 'description' => 'ยืนยันตำแหน่งและสถานะความปลอดภัยของตนเอง'],
            ['permission_id' => 9, 'permission_name' => 'request_help', 'description' => 'ส่งคำขอความช่วยเหลือฉุกเฉิน SOS'],
            ['permission_id' => 10, 'permission_name' => 'view_reports', 'description' => 'ดูรายงานเหตุการณ์และสถิติภาพรวม'],
        ];
        foreach ($permissions as $p) {
            DB::table('permissions')->insertOrIgnore($p);
        }

        $rolePerms = [
            1 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
            2 => [1, 3, 4, 5, 6, 7, 8, 9, 10],
            3 => [6, 7, 8, 9, 10],
            4 => [8, 9],
        ];
        foreach ($rolePerms as $roleId => $permIds) {
            foreach ($permIds as $pid) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $pid,
                ]);
            }
        }

        $passwordHash = Hash::make('password123');
        $users = [
            [1, 'super_admin1', 'super_admin1', 1, 'ศูนย์เทคโนโลยีสารสนเทศ', '081-111-0001', '@super_admin1'],
            [2, 'admin1', 'admin1', 2, 'กลุ่มงานกิจการนักเรียน', '081-111-0002', '@admin1'],
            [3, 'staff1', 'staff1', 3, 'หน่วยปฐมพยาบาลและกู้ภัย', '081-111-0003', '@staff1'],
            [4, 'teacher1', 'teacher1', 4, 'กลุ่มสาระวิทยาศาสตร์และเทคโนโลยี', '081-111-0004', '@teacher1'],
            [5, 'student1', 'student1', 4, 'นักเรียน ชั้น ม.5/1', '081-111-0005', '@student1'],
            [6, 'student2', 'student2', 4, 'นักเรียน ชั้น ม.5/1', '081-111-0006', '@student2'],
            [7, 'student3', 'student3', 4, 'นักเรียน ชั้น ม.5/1', '081-111-0007', '@student3'],
            [8, 'student4', 'student4', 4, 'นักเรียน ชั้น ม.5/2', '081-111-0008', '@student4'],
        ];
        foreach ($users as [$id, $uname, $fname, $rid, $dept, $phone, $line]) {
            DB::table('users')->insertOrIgnore([
                'user_id' => $id,
                'username' => $uname,
                'password_hash' => $passwordHash,
                'full_name' => $fname,
                'role_id' => $rid,
                'class_dept' => $dept,
                'phone' => $phone,
                'line_id' => $line,
                'status' => 'active',
            ]);
        }

        DB::table('buildings')->insertOrIgnore([
            'building_id' => 1,
            'building_name' => 'อาคารเรียน 1 (1 ชั้น · 3 ห้อง)',
            'code' => 'BLD-1',
            'description' => 'อาคารเรียนชั้นเดียว ประกอบด้วยห้องเรียนเรียงลำดับ 3 ห้อง (ห้อง 1–3)',
        ]);

        $floors = [
            [1, 1, 1, 'ชั้น 1 (ห้อง 1–3)'],
        ];
        foreach ($floors as [$fid, $bid, $num, $name]) {
            DB::table('floors')->insertOrIgnore([
                'floor_id' => $fid,
                'building_id' => $bid,
                'floor_number' => $num,
                'floor_name' => $name,
            ]);
        }

        $rooms = [
            [1, 1, '1', 'ห้อง 1', 'classroom', 50, 40, 140, 80, 0, 0],
            [2, 1, '2', 'ห้อง 2', 'classroom', 210, 40, 140, 80, 0, 0],
            [3, 1, '3', 'ห้อง 3', 'classroom', 370, 40, 140, 80, 0, 0],
        ];
        foreach ($rooms as [$rid, $fid, $code, $name, $type, $x, $y, $w, $h, $exit, $asm]) {
            DB::table('rooms')->insertOrIgnore([
                'room_id' => $rid,
                'floor_id' => $fid,
                'room_code' => $code,
                'room_name' => $name,
                'room_type' => $type,
                'map_position_x' => $x,
                'map_position_y' => $y,
                'width' => $w,
                'height' => $h,
                'is_exit' => $exit,
                'is_assembly_point' => $asm,
            ]);
        }

        if (DB::table('activity_logs')->count() === 0) {
            DB::table('activity_logs')->insert([
                'user_id' => 1,
                'action' => 'SYSTEM_INIT',
                'details' => 'ระบบเริ่มต้นทำงาน: ติดตั้งฐานข้อมูลและผู้ใช้งานเบื้องต้นเรียบร้อย',
                'ip_address' => '127.0.0.1',
            ]);
        }
    }
}
