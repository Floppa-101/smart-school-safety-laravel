<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use App\Services\SpatialRiskEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapDataApiController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations,
        protected SpatialRiskEngineService $riskEngine
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $activeIncident = $this->incidents->getActiveIncident();
        $incidentId = $activeIncident ? (int) $activeIncident['incident_id'] : null;

        $userLoc = $incidentId
            ? $this->locations->getUserLocationForIncident($incidentId, (int) $user->user_id)
            : null;
        $userRoomId = ($userLoc && !empty($userLoc['room_id'])) ? (int) $userLoc['room_id'] : null;

        $floorNum = (int) $request->query('floor', 1);
        $rooms = DB::table('rooms as r')
            ->join('floors as f', 'r.floor_id', '=', 'f.floor_id')
            ->where('f.floor_number', $floorNum)
            ->where('f.building_id', 1)
            ->orderBy('r.room_id')
            ->get(['r.*', 'f.floor_number'])
            ->map(fn ($r) => (array) $r)
            ->all();

        $risk = $this->riskEngine->evaluateSafetyGraph($incidentId, $userRoomId);

        // Privacy rule: only super_admin, admin, and staff can see occupants on the map
        $occupants = [];
        if ($user->hasRole(['admin', 'super_admin', 'staff']) && $incidentId) {
            foreach ($this->locations->getAllConfirmedUsers($incidentId) as $u) {
                if (empty($u['room_id'])) {
                    continue;
                }
                if ((int) $u['floor_number'] === $floorNum) {
                    $occupants[] = [
                        'user_id' => $u['user_id'],
                        'full_name' => $u['full_name'],
                        'room_id' => $u['room_id'],
                        'status' => $u['status'],
                        'needs_help' => (bool) $u['needs_help'],
                    ];
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'floor_number' => $floorNum,
            'rooms' => $rooms,
            'zones' => $risk['zones'] ?? [],
            'safe_path' => $risk['safe_path'] ?? [],
            'path_distance' => $risk['path_distance'] ?? 0,
            'user_current_room' => $userRoomId,
            'occupants' => $occupants,
            'sensor_statuses' => $risk['sensor_statuses'] ?? [],
            'compromised_blind_spots' => $risk['compromised_blind_spots'] ?? [],
            'engine' => $risk['engine_used'] ?? 'unknown',
            'active_incident' => $activeIncident,
            'hardware_alert' => $activeIncident !== null,
        ]);
    }
}
