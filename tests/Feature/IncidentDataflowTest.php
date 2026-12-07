<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentLocation;
use App\Models\Notification;
use App\Models\User;
use App\Services\IncidentDataflowService;
use Database\Seeders\SafetySystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentDataflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SafetySystemSeeder::class);
    }

    public function test_empty_states_render_before_any_incident(): void
    {
        $student = User::where('username', 'student2')->firstOrFail();

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="normal-status-banner"', false)
            ->assertSee('id="btn-report-incident"', false)
            ->assertSee('id="modal-report-incident"', false);

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertSee('id="notifications-empty"', false)
            ->assertDontSee('id="notifications-list"', false);

        $this->actingAs($student)
            ->get('/reports')
            ->assertOk()
            ->assertSee('id="reports-empty-state"', false);
    }

    public function test_incident_dataflow_creates_zones_broadcasts_and_clusters(): void
    {
        $student = User::where('username', 'student2')->firstOrFail();
        $admin = User::where('username', 'admin1')->firstOrFail();

        // 1. Report incident via web form
        $this->actingAs($student)
            ->post('/report-incident', [
                'incident_type' => 'fire',
                'severity' => 'emergency',
                'location_code' => '2',
                'description' => 'พบควันไฟหนาแน่นบริเวณชั้น 2',
            ])
            ->assertRedirect();

        $incident = Incident::query()->firstOrFail();
        $this->assertSame('active', $incident->status);
        $this->assertSame(1, (int) $incident->report_count);
        $this->assertGreaterThan(0, IncidentLocation::where('incident_id', $incident->incident_id)->count());
        $activeUserCount = User::where('status', 'active')->count();
        $incidentNotifs = Notification::where('incident_id', $incident->incident_id)->get();
        $this->assertCount($activeUserCount, $incidentNotifs);
        $this->assertSame(1, $incidentNotifs->where('user_id', $student->user_id)->count());
        $this->assertSame(['web'], $incidentNotifs->pluck('channel')->unique()->values()->all());
        $this->assertSame(0, Notification::where('incident_id', $incident->incident_id)->whereIn('channel', ['line', 'push'])->count());
        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertSee('1 ข้อความ')
            ->assertSee('Web App')
            ->assertDontSee('LINE');

        // 2. Dashboard and Reports show active incident
        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="active-emergency-alert"', false)
            ->assertSee('พบควันไฟหนาแน่นบริเวณชั้น 2');

        $this->actingAs($admin)
            ->get('/incidents')
            ->assertOk()
            ->assertSee('id="current-active-incident"', false)
            ->assertSee($incident->incident_code);

        // 3. Duplicate report within 5 minutes clusters instead of creating second incident
        $service = app(IncidentDataflowService::class);
        $clusteredId = $service->createIncident([
            'incident_type' => 'fire',
            'severity' => 'emergency',
            'building_id' => (int) $incident->building_id,
            'floor_id' => (int) $incident->floor_id,
            'room_id' => (int) $incident->room_id,
            'specific_location' => $incident->specific_location,
            'description' => 'รายงานซ้ำ',
        ], (int) $student->user_id);

        $this->assertSame((int) $incident->incident_id, $clusteredId);
        $this->assertTrue($service->lastCreatedWasClustered);
        $this->assertSame(2, (int) $incident->fresh()->report_count);

        // 4. Status transitions contained -> resolved
        $this->actingAs($admin)
            ->post('/incidents/status', [
                'incident_id' => $incident->incident_id,
                'status' => 'contained',
            ])
            ->assertRedirect();
        $this->assertSame('contained', $incident->fresh()->status);

        $this->actingAs($admin)
            ->post('/incidents/status', [
                'incident_id' => $incident->incident_id,
                'status' => 'resolved',
            ])
            ->assertRedirect();

        $resolved = $incident->fresh();
        $this->assertSame('resolved', $resolved->status);
        $this->assertNotNull($resolved->resolved_at);
    }

    public function test_incident_report_edge_cases_and_triage_visibility(): void
    {
        $student = User::where('username', 'student2')->firstOrFail();
        $staff = User::where('username', 'staff1')->firstOrFail();
        $admin = User::where('username', 'admin1')->firstOrFail();

        $this->actingAs($student)
            ->post('/report-incident', [
                'incident_type' => 'fire',
                'room_id' => 99999,
                'description' => 'Invalid room test',
            ])
            ->assertSessionHasErrors('room_id');

        $this->actingAs($student)
            ->postJson('/api/incidents', [
                'incident_type' => 'fire',
                'room_id' => 99999,
                'description' => 'Invalid room API test',
            ])
            ->assertStatus(400);

        $this->actingAs($student)
            ->post('/report-incident', [
                'incident_type' => 'fire',
                'location_code' => '1',
                'description' => "\0   \0",
            ])
            ->assertSessionHasErrors('description');

        $this->actingAs($staff)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('href="' . route('incidents.index') . '"', false);

        $service = app(IncidentDataflowService::class);
        $codes = [];
        for ($i = 1; $i <= 14; $i++) {
            $id = $service->createIncident([
                'incident_type' => 'general_emergency',
                'severity' => 'alert',
                'building_id' => 1,
                'floor_id' => 1,
                'room_id' => null,
                'specific_location' => "จุดทดสอบ {$i}",
                'description' => "Test incident #{$i}",
            ], (int) $student->user_id);
            $inc = Incident::findOrFail($id);
            $inc->update(['status' => 'resolved']);
            $codes[] = $inc->incident_code;
        }

        $res = $this->actingAs($admin)->get('/incidents')->assertOk();
        $res->assertSee($codes[0]);
        $res->assertSee($codes[13]);
    }
}
