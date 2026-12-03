<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Notification;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\SafetySystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HardwareEmergencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SafetySystemSeeder::class);
    }

    public function test_single_floor_has_three_sequential_rooms_and_rejects_legacy_codes(): void
    {
        $rooms = Room::query()->orderBy('room_id')->pluck('room_code')->all();
        $this->assertSame(['1', '2', '3'], $rooms);

        $student = User::where('username', 'student1')->firstOrFail();
        $this->actingAs($student)
            ->post('/report-incident', [
                'incident_type' => 'fire',
                'severity' => 'emergency',
                'location_code' => '123',
                'description' => 'Legacy room code test',
            ])
            ->assertSessionHasErrors('location_code');
    }

    public function test_hardware_trigger_latches_all_three_rooms_red_across_roles_and_resets_via_admin(): void
    {
        // 1. Initial status is normal
        $this->getJson('/api/hardware/status')
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'active' => false,
                'latched' => false,
            ]);

        // 2. Hardware button press triggers emergency & sets all 3 rooms to danger
        $first = $this->postJson('/api/hardware/trigger', [
            'device_id' => 'ARDUINO-MEGA-2560',
            'source' => 'hardware_button',
        ])
            ->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'triggered' => true,
                'already_active' => false,
                'latched' => true,
                'rooms' => ['1', '2', '3'],
            ]);

        $firstIncidentId = (int) $first->json('incident_id');
        $notifCountAfterFirst = Notification::count();
        $this->assertGreaterThan(0, $notifCountAfterFirst);

        // 3. Extra button presses do NOT re-trigger, do NOT create a second incident, do NOT increment report_count
        $this->postJson('/api/hardware/trigger', [
            'device_id' => 'ARDUINO-MEGA-2560',
            'source' => 'hardware_button',
        ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'triggered' => false,
                'already_active' => true,
                'latched' => true,
                'incident_id' => $firstIncidentId,
            ]);

        $this->assertSame(1, Incident::count());
        $this->assertSame(1, (int) Incident::firstOrFail()->report_count);
        $this->assertSame($notifCountAfterFirst, Notification::count());

        // 4. All 3 rooms are red (danger) across every role on /api/map-data and /api/hardware/status
        $statusRes = $this->getJson('/api/hardware/status')->assertOk();
        $this->assertTrue($statusRes->json('active'));
        foreach ($statusRes->json('rooms') as $room) {
            $this->assertSame('danger', $room['zone_status']);
        }

        foreach (['super_admin1', 'admin1', 'staff1', 'teacher1', 'student1'] as $username) {
            $user = User::where('username', $username)->firstOrFail();
            $mapRes = $this->actingAs($user)->getJson('/api/map-data?floor=1')->assertOk();
            $zones = $mapRes->json('zones');
            $this->assertSame('danger', $zones['1']);
            $this->assertSame('danger', $zones['2']);
            $this->assertSame('danger', $zones['3']);
        }

        // 5. Unauthorized roles (student, staff) cannot reset
        $student = User::where('username', 'student1')->firstOrFail();
        $staff = User::where('username', 'staff1')->firstOrFail();
        $this->actingAs($student)->postJson('/api/hardware/reset')->assertStatus(403);
        $this->actingAs($staff)->postJson('/api/hardware/reset')->assertStatus(403);
        $this->assertTrue($this->getJson('/api/hardware/status')->json('active'));

        // 6. Admin resolves via /api/hardware/reset with CSRF token
        $admin = User::where('username', 'admin1')->firstOrFail();
        $this->actingAs($admin)
            ->withSession(['_token' => 'test-csrf-token'])
            ->postJson('/api/hardware/reset', ['csrf_token' => 'test-csrf-token'])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'active' => false,
                'latched' => false,
                'resolved_count' => 1,
            ]);

        // 7. All 3 rooms reset back to normal
        $afterReset = $this->getJson('/api/hardware/status')->assertOk();
        $this->assertFalse($afterReset->json('active'));
        foreach ($afterReset->json('rooms') as $room) {
            $this->assertSame('normal', $room['zone_status']);
        }

        // 8. Future button press triggers a new red alert again
        $second = $this->postJson('/api/hardware/trigger', [
            'device_id' => 'ARDUINO-MEGA-2560',
            'source' => 'hardware_button',
        ])
            ->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'triggered' => true,
                'already_active' => false,
                'latched' => true,
            ]);

        $this->assertNotSame($firstIncidentId, (int) $second->json('incident_id'));
        $this->assertSame(2, Incident::count());
    }

    public function test_hardware_token_is_enforced_when_configured(): void
    {
        config(['safety.hardware_api_token' => 'secret-arduino-token']);

        $this->postJson('/api/hardware/trigger')
            ->assertStatus(401);

        $this->withHeader('X-Hardware-Token', 'secret-arduino-token')
            ->postJson('/api/hardware/trigger')
            ->assertStatus(201)
            ->assertJson(['triggered' => true]);
    }
}
