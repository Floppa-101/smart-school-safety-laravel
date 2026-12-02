<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use Database\Seeders\SafetySystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationAndSosDataflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SafetySystemSeeder::class);
    }

    public function test_location_confirmation_sos_and_off_campus_metrics(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $staff = User::where('username', 'staff01')->firstOrFail();
        $tananya = User::where('username', 'student_tananya')->firstOrFail();
        $warayut = User::where('username', 'student_warayut')->firstOrFail();
        $thanaphat = User::where('username', 'student_thanaphat')->firstOrFail();

        $incId = app(IncidentDataflowService::class)->createIncident([
            'incident_type' => 'fire',
            'severity' => 'emergency',
            'building_id' => 1,
            'floor_id' => 3,
            'room_id' => 15,
            'specific_location' => 'ห้องคอมพิวเตอร์',
            'description' => 'ไฟไหม้ชั้น 3',
        ], (int) $admin->user_id);

        // Invalid code rejected
        $this->actingAs($tananya)
            ->postJson('/api/location', ['location_code' => '999'])
            ->assertStatus(400);

        // Tananya confirms safe via 3-digit code
        $this->actingAs($tananya)
            ->postJson('/api/location', [
                'location_code' => '121',
                'status' => 'in_selected_area',
                'needs_help' => false,
            ])
            ->assertOk()
            ->assertJson(['status' => 'success']);

        // Warayut triggers SOS
        $this->actingAs($warayut)
            ->post('/confirm-location', [
                'location_code' => '132',
                'submit_action' => 'sos',
                'help_details' => 'ติดค้างในห้อง มีควันหนาแน่น',
            ])
            ->assertRedirect();

        // Responder (staff01) received SOS notification, regular student did NOT
        $this->assertTrue(
            Notification::where('user_id', $staff->user_id)
                ->where('title', 'like', '%SOS%')
                ->exists()
        );
        $this->assertFalse(
            Notification::where('user_id', $tananya->user_id)
                ->where('title', 'like', '%SOS%')
                ->exists()
        );

        // Thanaphat evacuates off-campus
        $this->actingAs($thanaphat)
            ->post('/confirm-location', [
                'submit_action' => 'evacuated_off_campus',
                'location_note' => 'อยู่ที่บ้านปลอดภัย',
            ])
            ->assertRedirect();

        $metrics = app(LocationDataflowService::class)->getSummaryMetrics($incId);
        $this->assertSame(5, $metrics['total_users']);
        $this->assertSame(3, $metrics['confirmed_users']);
        $this->assertSame(2, $metrics['unconfirmed_users']);
        $this->assertSame(1, $metrics['need_help_count']);
        $this->assertSame(1, $metrics['evacuated_off_campus_count']);
        $this->assertEqualsWithDelta(60.0, $metrics['confirmation_rate'], 0.01);
    }
}
