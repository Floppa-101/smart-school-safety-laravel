<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use App\Models\Incident;
use App\Services\ActivityLogger;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use App\Services\SecurityHelper;
use App\Services\SpatialRiskEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HardwareApiController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations,
        protected SpatialRiskEngineService $riskEngine
    ) {}

    protected function verifyHardwareToken(Request $request): bool
    {
        $configured = trim((string) config('safety.hardware_api_token', ''));
        if ($configured === '') {
            return true;
        }

        $provided = (string) ($request->header('X-Hardware-Token') ?? $request->input('token', ''));

        return $provided !== '' && hash_equals($configured, $provided);
    }

    public function status(): JsonResponse
    {
        $this->locations->ensureMapFloorsExist();

        $activeIncident = $this->incidents->getActiveIncident();
        $incidentId = $activeIncident ? (int) $activeIncident['incident_id'] : null;
        $risk = $this->riskEngine->evaluateSafetyGraph($incidentId);
        $zones = $risk['zones'] ?? [];

        $catalog = $this->locations->getSimulatedMapCatalog();
        $rooms = [];
        foreach ($catalog as $slot) {
            $rid = (int) ($slot['room_id'] ?? 0);
            $rawZone = ($rid > 0 && isset($zones[(string) $rid])) ? (string) $zones[(string) $rid] : 'safe';
            $status = $activeIncident !== null && $rawZone === 'danger'
                ? 'danger'
                : ($rawZone === 'warning' || $rawZone === 'sensor_offline' ? $rawZone : 'normal');

            $rooms[] = [
                'room_id' => $rid,
                'room_code' => (string) $slot['room_code'],
                'room_name' => (string) $slot['room_name'],
                'zone_status' => $status,
            ];
        }

        $hardwareTriggered = $activeIncident !== null && empty($activeIncident['room_id']);
        $stateSignature = ($activeIncident ? ('ACTIVE:' . $activeIncident['incident_id']) : 'NORMAL')
            . '|'
            . implode(',', array_column($rooms, 'zone_status'));

        return response()->json([
            'status' => 'success',
            'active' => $activeIncident !== null,
            'latched' => $activeIncident !== null,
            'hardware_triggered' => $hardwareTriggered,
            'state_signature' => $stateSignature,
            'incident' => $activeIncident,
            'rooms' => $rooms,
        ]);
    }

    public function trigger(Request $request): JsonResponse
    {
        if (!$this->verifyHardwareToken($request)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized hardware token'], 401);
        }

        $this->locations->ensureMapFloorsExist();

        $type = SecurityHelper::validateEnum(
            (string) $request->input('incident_type', 'general_emergency'),
            ['fire', 'threat', 'general_emergency', 'earthquake', 'chemical'],
            'general_emergency'
        );
        $deviceId = SecurityHelper::sanitizeString((string) $request->input('device_id', 'ARDUINO-MEGA-2560'), 80);
        $customDesc = SecurityHelper::sanitizeString((string) $request->input('description', ''), 500);

        $result = DB::transaction(function () use ($type, $deviceId, $customDesc) {
            // Strict latch: if any emergency is already active, do not re-trigger or increment report_count
            $existing = Incident::query()
                ->where('status', 'active')
                ->orderByDesc('incident_id')
                ->first();

            if ($existing) {
                return [
                    'triggered' => false,
                    'already_active' => true,
                    'incident_id' => (int) $existing->incident_id,
                    'incident_code' => (string) $existing->incident_code,
                ];
            }

            $floor = Floor::query()
                ->where('building_id', 1)
                ->where('floor_number', 1)
                ->first();
            $floorId = $floor ? (int) $floor->floor_id : 1;

            $desc = $customDesc !== ''
                ? $customDesc
                : 'สัญญาณฉุกเฉินจากปุ่มกดฮาร์ดแวร์ Arduino — แจ้งเตือนทุกห้อง (ห้อง 1, 2, 3) พร้อมเสียงไซเรน';

            $incId = $this->incidents->createIncident([
                'incident_type' => $type,
                'severity' => 'emergency',
                'building_id' => 1,
                'floor_id' => $floorId,
                'room_id' => null,
                'specific_location' => 'ปุ่มฉุกเฉินฮาร์ดแวร์ (Arduino) — ชั้น 1 ทุกห้อง (ห้อง 1–3)',
                'description' => $desc,
            ], 1);

            $inc = $this->incidents->getIncidentById($incId);
            ActivityLogger::log(
                'HARDWARE_EMERGENCY_TRIGGERED',
                "รับสัญญาณปุ่มฉุกเฉินจากอุปกรณ์ [{$deviceId}] เปิดแจ้งเตือนทุกห้อง (ห้อง 1–3)",
                1
            );

            return [
                'triggered' => true,
                'already_active' => false,
                'incident_id' => $incId,
                'incident_code' => (string) ($inc['incident_code'] ?? ''),
            ];
        });

        return response()->json([
            'status' => 'success',
            'triggered' => $result['triggered'],
            'already_active' => $result['already_active'],
            'latched' => true,
            'incident_id' => $result['incident_id'],
            'incident_code' => $result['incident_code'],
            'rooms' => ['1', '2', '3'],
        ], $result['triggered'] ? 201 : 200);
    }

    public function reset(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasRole(['admin', 'super_admin'])) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        $csrf = (string) ($request->header('X-CSRF-TOKEN') ?? $request->input('csrf_token') ?? '');
        $sessionToken = (string) $request->session()->token();
        if ($csrf === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrf)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid CSRF token'], 403);
        }

        $activeIncidents = $this->incidents->getActiveIncidents();
        $resolvedCount = 0;
        foreach ($activeIncidents as $inc) {
            if ($this->incidents->updateIncidentStatus((int) $inc['incident_id'], 'resolved', (int) $user->user_id)) {
                $resolvedCount++;
            }
        }

        ActivityLogger::log(
            'HARDWARE_EMERGENCY_RESET',
            "ผู้ดูแลระบบรีเซ็ตสถานะฉุกเฉินและสัญญาณฮาร์ดแวร์กลับสู่สภาวะปกติ ({$resolvedCount} เหตุการณ์)",
            (int) $user->user_id
        );

        return response()->json([
            'status' => 'success',
            'active' => false,
            'latched' => false,
            'resolved_count' => $resolvedCount,
            'rooms' => [
                ['room_code' => '1', 'zone_status' => 'normal'],
                ['room_code' => '2', 'zone_status' => 'normal'],
                ['room_code' => '3', 'zone_status' => 'normal'],
            ],
        ]);
    }
}
