<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use App\Services\SecurityHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncidentApiController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations
    ) {}

    public function index(Request $request): JsonResponse
    {
        $id = (int) $request->query('id', 0);
        $inc = $id > 0
            ? $this->incidents->getIncidentById($id)
            : $this->incidents->getActiveIncident();

        return response()->json([
            'status' => 'success',
            'data' => $inc,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $type = SecurityHelper::validateEnum((string) $request->input('incident_type', 'fire'), ['fire', 'threat', 'general_emergency', 'earthquake', 'chemical'], 'general_emergency');
        $severity = SecurityHelper::validateEnum((string) $request->input('severity', 'urgent'), ['alert', 'urgent', 'emergency'], 'urgent');
        $locationCode = trim((string) $request->input('location_code', ''));
        $buildingId = (int) $request->input('building_id', 1);
        $floorId = (int) $request->input('floor_id', 1);
        $roomId = $request->filled('room_id') ? (int) $request->input('room_id') : null;
        $loc = trim((string) $request->input('specific_location', ''));
        $desc = SecurityHelper::sanitizeString((string) $request->input('description', ''), 1000);

        if ($desc === '') {
            return response()->json(['status' => 'error', 'message' => 'Description required'], 400);
        }

        if ($locationCode !== '') {
            if (!$this->locations->isValidMapCode($locationCode)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid location_code: must match simulated map (1-3)'], 400);
            }
            $resolved = $this->locations->resolveLocationCode($locationCode);
            if ($resolved) {
                $buildingId = $resolved['building_id'];
                $floorId = $resolved['floor_id'];
                $roomId = $resolved['room_id'];
                $loc = $resolved['specific_location'];
            }
        } elseif ($roomId !== null) {
            $resolved = $this->locations->resolveRoomById($roomId);
            if (!$resolved || (int) $resolved['building_id'] !== 1) {
                return response()->json(['status' => 'error', 'message' => 'Invalid room_id: room not found in Building 1'], 400);
            }
            $buildingId = $resolved['building_id'];
            $floorId = $resolved['floor_id'];
            $roomId = $resolved['room_id'];
            if ($loc === '') {
                $loc = $resolved['specific_location'];
            }
        } elseif ($buildingId !== 1) {
            return response()->json(['status' => 'error', 'message' => 'Invalid building_id: only Building 1 exists on simulated map'], 400);
        }

        $idemKey = trim((string) ($request->header('X-Idempotency-Key') ?? $request->input('idempotency_key', '')));
        if ($idemKey !== '') {
            $cached = session("_inc_idem.{$idemKey}");
            if (is_array($cached) && (time() - (int) ($cached['ts'] ?? 0)) < 3) {
                return response()->json([
                    'status' => 'success',
                    'incident_id' => (int) $cached['id'],
                    'deduplicated' => true,
                ]);
            }
        }

        $incId = $this->incidents->createIncident([
            'incident_type' => $type,
            'severity' => $severity,
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'room_id' => $roomId,
            'specific_location' => $loc,
            'description' => $desc,
        ], (int) $user->user_id);

        if ($idemKey !== '') {
            session(["_inc_idem.{$idemKey}" => ['id' => $incId, 'ts' => time()]]);
        }

        $inc = $this->incidents->getIncidentById($incId);

        return response()->json([
            'status' => 'success',
            'incident_id' => $incId,
            'clustered' => $this->incidents->lastCreatedWasClustered,
            'report_count' => (int) ($inc['report_count'] ?? 1),
        ]);
    }
}
