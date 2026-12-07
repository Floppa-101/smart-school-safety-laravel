<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\SensorDataflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SensorApiController extends Controller
{
    public function __construct(
        protected SensorDataflowService $sensors
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $action = (string) $request->input('action', '');

        if ($action === 'set_sensor_status') {
            $user = $request->user();
            if (!$user || !$user->hasRole(['staff', 'admin', 'super_admin'])) {
                return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
            }

            $csrf = (string) ($request->input('csrf_token') ?? $request->header('X-CSRF-TOKEN') ?? '');
            $sessionToken = (string) $request->session()->token();
            if ($csrf === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrf)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid CSRF token'], 403);
            }

            $roomId = (int) $request->input('room_id', 0);
            $roomCode = trim((string) $request->input('room_code', ''));
            if ($roomId <= 0 && $roomCode !== '') {
                $roomId = (int) (Room::query()->where('room_code', $roomCode)->value('room_id') ?? 0);
            }
            if ($roomId <= 0 || !Room::query()->where('room_id', $roomId)->exists()) {
                return response()->json(['status' => 'error', 'message' => 'Invalid room'], 404);
            }

            $targetStatus = trim((string) $request->input('device_status', ''));
            if (!in_array($targetStatus, ['fault', 'online'], true)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid device_status (fault|online)'], 400);
            }

            $note = trim((string) $request->input('fault_note', ''));
            $res = $this->sensors->setManualStatus($roomId, $targetStatus, (int) $user->user_id, $note);

            return response()->json([
                'status' => 'success',
                'action' => 'set_sensor_status',
                'sensor' => $res,
            ]);
        }

        $payloadType = strtolower(trim((string) $request->input('type', '')));
        $sensorType = strtolower(trim((string) $request->input('sensor_type', 'smoke')));
        $sensorValue = (float) $request->input('value', 0.0);
        $roomId = (int) $request->input('room_id', 1);
        $deviceToken = trim((string) ($request->input('device_token') ?? $request->input('device_id') ?? ''));

        $room = Room::query()->with('floor')->find($roomId);
        if (!$room) {
            return response()->json(['status' => 'error', 'message' => 'Invalid room_id'], 404);
        }

        if ($payloadType === 'heartbeat' || $sensorType === 'heartbeat') {
            $hb = $this->sensors->recordHeartbeat($roomId, $deviceToken);
            $stale = $this->sensors->checkStaleSensors((int) config('safety.sensor_timeout_minutes', 5));

            return response()->json([
                'status' => 'success',
                'type' => 'heartbeat',
                'room_id' => $roomId,
                'room' => $room->room_code,
                'device_id' => $hb['device_id'],
                'device_status' => $hb['device_status'],
                'last_seen_at' => $hb['last_seen_at'],
                'stale_detected' => count($stale),
            ]);
        }

        return response()->json(
            $this->sensors->ingestTelemetry($room, $sensorType, $sensorValue, $deviceToken)
        );
    }
}
