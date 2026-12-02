<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Notification;
use App\Models\Sensor;
use App\Models\User;
use App\Services\SensorDataflowService;
use App\Services\SpatialRiskEngineService;
use Database\Seeders\SafetySystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SensorDataflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SafetySystemSeeder::class);
    }

    public function test_heartbeat_stale_watchdog_and_auto_fire_incident(): void
    {
        // 1. Heartbeat registers online sensor
        $this->postJson('/api/sensor', [
            'type' => 'heartbeat',
            'room_id' => 14,
            'device_id' => 'ESP32-R14',
        ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'type' => 'heartbeat',
                'device_status' => 'online',
            ]);

        // 2. Backdate last_seen_at > 5 minutes and run watchdog
        DB::table('sensors')->where('room_id', 14)->update([
            'last_seen_at' => gmdate('Y-m-d H:i:s', time() - 600),
        ]);
        $stale = app(SensorDataflowService::class)->checkStaleSensors(5);
        $this->assertCount(1, $stale);
        $this->assertSame('offline', Sensor::where('room_id', 14)->value('device_status'));
        $this->assertTrue(Notification::where('channel', 'maintenance')->exists());

        // 3. Smoke > 400 PPM triggers automatic fire incident & correlates adjacent offline room 14
        $this->postJson('/api/sensor', [
            'sensor_type' => 'smoke',
            'value' => 480,
            'room_id' => 16, // Corridor Floor 3 adjacent to room 14
            'device_id' => 'ESP32-R16',
        ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'emergency_triggered' => true,
            ]);

        $inc = Incident::query()->firstOrFail();
        $this->assertSame('fire', $inc->incident_type);

        $eval = app(SpatialRiskEngineService::class)->evaluateSafetyGraph((int) $inc->incident_id, 13);
        $this->assertContains(14, $eval['compromised_blind_spots']);
        $this->assertSame('danger', $eval['zones']['14']);
    }

    public function test_manual_sensor_status_enforces_rbac_and_csrf(): void
    {
        $student = User::where('username', 'student_tananya')->firstOrFail();
        $staff = User::where('username', 'staff01')->firstOrFail();

        // Student forbidden
        $this->actingAs($student)->postJson('/api/sensor', [
            'action' => 'set_sensor_status',
            'room_id' => 14,
            'device_status' => 'fault',
        ])->assertStatus(403);

        // Staff with invalid CSRF rejected
        $this->actingAs($staff)->postJson('/api/sensor', [
            'action' => 'set_sensor_status',
            'csrf_token' => 'invalid-token',
            'room_id' => 14,
            'device_status' => 'fault',
        ])->assertStatus(403);

        // Staff via Blade route updates sensor fault -> online
        $this->actingAs($staff)->post('/buildings/sensors', [
            'room_id' => 14,
            'device_status' => 'fault',
        ])->assertStatus(403); // /buildings/* is admin/super_admin only

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->post('/buildings/sensors', [
            'room_id' => 14,
            'device_status' => 'fault',
        ])->assertRedirect();

        $this->assertSame('fault', Sensor::where('room_id', 14)->value('device_status'));
    }
}
