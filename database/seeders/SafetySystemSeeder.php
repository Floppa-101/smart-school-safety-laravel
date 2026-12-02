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
            [1, 'superadmin', 'ผู้ดูแลระบบสูงสุด (Super Admin)', 1, 'ศูนย์เทคโนโลยีสารสนเทศ', '081-111-0001', '@superadmin'],
            [2, 'admin', 'อาจารย์ผู้ดูแลความปลอดภัย (Admin)', 2, 'กลุ่มงานกิจการนักเรียน', '081-111-0002', '@admin_safety'],
            [3, 'staff01', 'เจ้าหน้าที่กู้ภัย/พยาบาล (Staff Somchai)', 3, 'หน่วยปฐมพยาบาลและกู้ภัย', '081-111-0003', '@staff_somchai'],
            [4, 'teacher_danai', 'ครูดนัย รักษ์เรียน (Teacher)', 4, 'กลุ่มสาระวิทยาศาสตร์และเทคโนโลยี', '081-111-0004', '@danai_sci'],
            [5, 'student_tananya', 'นางสาวธนัญญา สมหวัง (Student)', 4, 'นักเรียน ชั้น ม.5/1', '081-111-0005', '@tananya_s'],
            [6, 'student_warayut', 'นายวรายุทธ อุทกภาชน์ (Student)', 4, 'นักเรียน ชั้น ม.5/1', '081-111-0006', '@warayut_u'],
            [7, 'student_thanaphat', 'นายธนภัทร ทองเฟื่อง (Student)', 4, 'นักเรียน ชั้น ม.5/1', '081-111-0007', '@thanaphat_t'],
            [8, 'student_sorawit', 'นายสรวิชญ์ ธาราอิสระ (Student)', 4, 'นักเรียน ชั้น ม.5/2', '081-111-0008', '@sorawit_th'],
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
            'building_name' => 'อาคารเรียน 1 (ทวีธาภิเศก 3 ชั้น)',
            'code' => 'BLD-1',
            'description' => 'อาคารเรียนหลัก ประกอบด้วยห้องเรียน ห้องปฏิบัติการ และจุดรวมพล',
        ]);

        $floors = [
            [1, 1, 1, 'ชั้น 1 (โถงอาคารและห้องพักครู)'],
            [2, 1, 2, 'ชั้น 2 (ห้องเรียนและห้องปฏิบัติการวิทยาศาสตร์)'],
            [3, 1, 3, 'ชั้น 3 (ห้องคอมพิวเตอร์และห้องเรียน)'],
            [4, 1, 4, 'ชั้น 4 (ห้องเรียนและพื้นที่กิจกรรม)'],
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
            [1, 1, 'B1-F1-R101', 'ห้องเรียน 101 (ม.1/1)', 'classroom', 50, 40, 110, 70, 0, 0],
            [2, 1, 'B1-F1-R102', 'ห้องเรียน 102 (ม.1/2)', 'classroom', 170, 40, 110, 70, 0, 0],
            [3, 1, 'B1-F1-OFF1', 'ห้องพักครู / บริหาร', 'office', 290, 40, 130, 70, 0, 0],
            [4, 1, 'B1-F1-COR1', 'โถงทางเดิน ชั้น 1', 'corridor', 50, 120, 370, 40, 0, 0],
            [5, 1, 'B1-F1-ST1', 'บันไดหลัก ชั้น 1', 'staircase', 430, 40, 60, 120, 0, 0],
            [6, 1, 'B1-F1-EXT1', 'ทางออกฉุกเฉินประตูหน้า', 'exit', 50, 170, 100, 45, 1, 0],
            [7, 1, 'B1-F1-ASM1', 'จุดรวมพล (ลานกิจกรรมกลางแจ้ง)', 'assembly_point', 200, 170, 220, 50, 1, 1],
            [8, 2, 'B1-F2-R201', 'ห้องเรียน 201 (ม.2/1)', 'classroom', 50, 40, 110, 70, 0, 0],
            [9, 2, 'B1-F2-R202', 'ห้องเรียน 202 (ม.2/2)', 'classroom', 170, 40, 110, 70, 0, 0],
            [10, 2, 'B1-F2-SCI1', 'ห้องปฏิบัติการวิทยาศาสตร์', 'lab', 290, 40, 130, 70, 0, 0],
            [11, 2, 'B1-F2-COR2', 'โถงทางเดิน ชั้น 2', 'corridor', 50, 120, 370, 40, 0, 0],
            [12, 2, 'B1-F2-ST2', 'บันไดหลัก ชั้น 2', 'staircase', 430, 40, 60, 120, 0, 0],
            [13, 3, 'B1-F3-R301', 'ห้องเรียน 301 (ม.3/1)', 'classroom', 50, 40, 110, 70, 0, 0],
            [14, 3, 'B1-F3-R302', 'ห้องเรียน 302 (ม.3/2)', 'classroom', 170, 40, 110, 70, 0, 0],
            [15, 3, 'B1-F3-CMP1', 'ห้องคอมพิวเตอร์และนวัตกรรม', 'lab', 290, 40, 130, 70, 0, 0],
            [16, 3, 'B1-F3-COR3', 'โถงทางเดิน ชั้น 3', 'corridor', 50, 120, 370, 40, 0, 0],
            [17, 3, 'B1-F3-ST3', 'บันไดหลัก ชั้น 3', 'staircase', 430, 40, 60, 120, 0, 0],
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
