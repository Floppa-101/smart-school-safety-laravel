<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Notification;
use App\Models\Room;
use App\Models\User;
use App\Models\UserResponse;
use App\Services\IncidentDataflowService;
use App\Services\NotificationDataflowService;
use Database\Seeders\SafetySystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendHardeningAndRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SafetySystemSeeder::class);
    }

    public function test_admin_cannot_suspend_super_admin_and_super_admin_can_toggle_users(): void
    {
        $super = User::where('username', 'super_admin1')->firstOrFail();
        $admin = User::where('username', 'admin1')->firstOrFail();
        $student = User::where('username', 'student1')->firstOrFail();

        $this->actingAs($admin)
            ->post('/users/status', [
                'user_id' => $super->user_id,
                'status' => 'suspended',
            ])
            ->assertSessionHasErrors('user');

        $this->assertSame('active', $super->fresh()->status);

        $this->actingAs($super)
            ->post('/users/status', [
                'user_id' => $student->user_id,
                'status' => 'suspended',
            ])
            ->assertSessionHas('flash_success');

        $this->assertSame('suspended', $student->fresh()->status);
    }

    public function test_location_api_validates_room_id_and_status_enum(): void
    {
        $admin = User::where('username', 'admin1')->firstOrFail();
        $student = User::where('username', 'student1')->firstOrFail();

        $incId = app(IncidentDataflowService::class)->createIncident([
            'incident_type' => 'earthquake',
            'severity' => 'emergency',
            'building_id' => 1,
            'floor_id' => 1,
            'room_id' => 1,
            'specific_location' => 'ห้อง 1',
            'description' => 'แผ่นดินไหวทดสอบ',
        ], (int) $admin->user_id);

        $this->actingAs($student)
            ->postJson('/api/location', [
                'room_id' => 99999,
                'status' => 'in_selected_area',
            ])
            ->assertStatus(400);

        $this->actingAs($student)
            ->postJson('/api/location', [
                'room_id' => 2,
                'status' => 'invalid_status_value',
            ])
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $resp = UserResponse::where('incident_id', $incId)
            ->where('user_id', $student->user_id)
            ->firstOrFail();
        $this->assertSame('in_selected_area', $resp->status);

        $this->actingAs($student)
            ->getJson('/api/location')
            ->assertOk()
            ->assertJsonPath('data.room_id', 2);
    }

    public function test_sensor_endpoints_reject_nonexistent_room_id_cleanly(): void
    {
        $admin = User::where('username', 'admin1')->firstOrFail();
        $staff = User::where('username', 'staff1')->firstOrFail();

        $this->actingAs($admin)
            ->post('/buildings/sensors', [
                'room_id' => 99999,
                'device_status' => 'fault',
            ])
            ->assertSessionHasErrors('sensor');

        $this->actingAs($staff)
            ->withSession(['_token' => 'sensor-csrf'])
            ->postJson('/api/sensor', [
                'action' => 'set_sensor_status',
                'csrf_token' => 'sensor-csrf',
                'room_id' => 99999,
                'device_status' => 'fault',
            ])
            ->assertStatus(404);
    }

    public function test_notification_thai_names_and_web_routes_work_end_to_end(): void
    {
        $notifSvc = app(NotificationDataflowService::class);
        $this->assertSame('แผ่นดินไหว', $notifSvc->typeThaiName('earthquake'));
        $this->assertSame('สารเคมีรั่วไหล', $notifSvc->typeThaiName('chemical'));

        $admin = User::where('username', 'admin1')->firstOrFail();
        $student = User::where('username', 'student1')->firstOrFail();

        // Building room upsert
        $this->actingAs($admin)
            ->post('/buildings/rooms', [
                'floor_id' => 1,
                'room_code' => '1',
                'room_name' => 'ห้อง 1 (อัปเดต)',
                'room_type' => 'classroom',
            ])
            ->assertSessionHas('flash_success');
        $this->assertSame('ห้อง 1 (อัปเดต)', Room::where('room_code', '1')->value('room_name'));

        // API auth session & logout
        $this->postJson('/api/auth/login', [
            'username' => 'student1',
            'password' => 'password123',
        ])->assertOk()->assertJson(['status' => 'success']);

        $this->getJson('/api/auth/session')
            ->assertOk()
            ->assertJsonPath('status', 'authenticated');

        $this->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJson(['status' => 'logged_out']);

        // Map, status, notifications
        $this->actingAs($student)->get('/map?loc=2')->assertOk();
        $this->actingAs($student)->get('/confirm-location')->assertOk();
        $this->actingAs($student)->get('/status')->assertOk();

        $incId = app(IncidentDataflowService::class)->createIncident([
            'incident_type' => 'chemical',
            'severity' => 'urgent',
            'building_id' => 1,
            'floor_id' => 1,
            'room_id' => 1,
            'specific_location' => 'ห้อง 1',
            'description' => 'สารเคมีรั่วไหลทดสอบ',
        ], (int) $admin->user_id);

        $this->actingAs($student)
            ->post('/status', ['action' => 'trigger_sos', 'sos_details' => 'ต้องการความช่วยเหลือ'])
            ->assertSessionHas('flash_success');

        $this->actingAs($student)
            ->post('/status', ['action' => 'mark_safe'])
            ->assertSessionHas('flash_success');

        $this->actingAs($student)
            ->post('/notifications', ['action' => 'mark_all_read'])
            ->assertSessionHas('flash_success');

        $unread = Notification::where('user_id', $student->user_id)
            ->where('status', '!=', 'read')
            ->count();
        $this->assertSame(0, $unread);

        $this->actingAs($student)
            ->get('/reports?incident_id=' . $incId)
            ->assertOk();

        $this->getJson('/api/incidents?id=' . $incId)
            ->assertOk()
            ->assertJsonPath('data.incident_id', $incId);
    }
}
