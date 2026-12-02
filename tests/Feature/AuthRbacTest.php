<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use Database\Seeders\SafetySystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SafetySystemSeeder::class);
    }

    public function test_four_roles_authenticate_and_enforce_permissions(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();
        $staff = User::where('username', 'staff01')->firstOrFail();
        $student = User::where('username', 'student_tananya')->firstOrFail();

        $this->assertTrue($super->hasRole('super_admin'));
        $this->assertTrue($super->hasPermission('manage_roles'));

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->hasPermission('announce_incident'));
        $this->assertFalse($admin->hasPermission('manage_roles'));

        $this->assertTrue($staff->hasRole('staff'));
        $this->assertTrue($staff->hasPermission('record_assistance'));
        $this->assertFalse($staff->hasPermission('announce_incident'));

        $this->assertTrue($student->hasRole('user'));
        $this->assertTrue($student->hasPermission('confirm_location'));
        $this->assertFalse($student->hasPermission('announce_incident'));

        $this->actingAs($student)->get('/incidents')->assertStatus(403);
        $this->actingAs($student)->get('/buildings')->assertStatus(403);
        $this->actingAs($student)->get('/users')->assertStatus(403);

        $this->actingAs($admin)->get('/incidents')->assertOk();
        $this->actingAs($admin)->get('/buildings')->assertOk();
        $this->actingAs($admin)->get('/users')->assertOk();
    }

    public function test_sqli_login_payloads_and_suspended_users_are_rejected(): void
    {
        $payloads = [
            "' OR '1'='1",
            "admin' --",
            "' UNION SELECT 1, 'hacked' --",
            "'; DROP TABLE users; --",
        ];

        foreach ($payloads as $payload) {
            $res = $this->postJson('/api/auth?action=login', [
                'username' => $payload,
                'password' => 'anything',
            ]);
            $res->assertStatus(401);
        }

        User::where('username', 'student_tananya')->update(['status' => 'suspended']);
        $this->postJson('/api/auth?action=login', [
            'username' => 'student_tananya',
            'password' => 'password123',
        ])->assertStatus(401);

        $this->assertGreaterThan(0, User::count());
    }

    public function test_map_data_protects_student_location_privacy(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $student = User::where('username', 'student_tananya')->firstOrFail();
        $warayut = User::where('username', 'student_warayut')->firstOrFail();

        $incId = app(IncidentDataflowService::class)->createIncident([
            'incident_type' => 'fire',
            'severity' => 'emergency',
            'building_id' => 1,
            'floor_id' => 2,
            'room_id' => 10,
            'specific_location' => 'Lab 2',
            'description' => 'Smoke detected',
        ], (int) $admin->user_id);

        app(LocationDataflowService::class)->confirmLocation(
            $incId,
            (int) $warayut->user_id,
            1,
            1,
            1,
            'in_selected_area',
            false
        );

        // Regular student MUST NOT see peer occupants
        $studentRes = $this->actingAs($student)->getJson('/api/map-data?floor=1')->assertOk();
        $this->assertEmpty($studentRes->json('occupants'));

        // Staff/Admin CAN see occupants
        $adminRes = $this->actingAs($admin)->getJson('/api/map-data?floor=1')->assertOk();
        $this->assertNotEmpty($adminRes->json('occupants'));
    }

    public function test_admin_cannot_create_super_admin_or_suspend_self(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->post('/users', [
            'username' => 'rogue_super',
            'full_name' => 'Rogue',
            'password' => 'password123',
            'role_id' => 1,
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['username' => 'rogue_super']);

        $this->actingAs($admin)->post('/users/status', [
            'user_id' => $admin->user_id,
            'status' => 'suspended',
        ])->assertSessionHasErrors('user');

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_one_click_role_login_displays_exact_role_name_and_preserves_rbac(): void
    {
        $loginPage = $this->get('/login')->assertOk();
        foreach (['super_admin', 'admin', 'staff', 'teacher', 'student'] as $role) {
            $loginPage->assertSee('data-role-login="' . $role . '"', false);
        }

        // Existing database users & roles remain intact
        $this->assertSame(8, User::count());

        $dummyNames = [
            'super_admin' => 'ผู้ดูแลระบบสูงสุด (Super Admin)',
            'admin' => 'อาจารย์ผู้ดูแลความปลอดภัย (Admin)',
            'staff' => 'เจ้าหน้าที่กู้ภัย/พยาบาล (Staff Somchai)',
            'teacher' => 'ครูดนัย รักษ์เรียน (Teacher)',
            'student' => 'นางสาวธนัญญา สมหวัง (Student)',
        ];

        foreach ($dummyNames as $role => $dummyName) {
            $this->post('/login/role/' . $role)
                ->assertRedirect('/dashboard');

            $dash = $this->get('/dashboard')->assertOk();
            $dash->assertSee($role);
            $dash->assertDontSee($dummyName);

            $this->post('/logout')->assertRedirect('/login');
        }

        // RBAC enforcement preserved per selected role
        $this->post('/login/role/student')->assertRedirect('/dashboard');
        $this->get('/incidents')->assertStatus(403);
        $this->post('/logout');

        $this->post('/login/role/admin')->assertRedirect('/dashboard');
        $this->get('/incidents')->assertOk();
    }
}
