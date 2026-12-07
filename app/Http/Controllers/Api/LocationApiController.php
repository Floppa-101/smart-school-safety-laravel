<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use App\Services\SecurityHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationApiController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $activeIncident = $this->incidents->getActiveIncident();
        if (!$activeIncident) {
            return response()->json(['status' => 'error', 'message' => 'No active incident'], 404);
        }

        $loc = $this->locations->getUserLocationForIncident((int) $activeIncident['incident_id'], (int) $user->user_id);

        return response()->json(['status' => 'success', 'data' => $loc]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $activeIncident = $this->incidents->getActiveIncident();
        if (!$activeIncident) {
            return response()->json(['status' => 'error', 'message' => 'No active incident to confirm location for'], 400);
        }

        $incidentId = (int) $activeIncident['incident_id'];
        $locationCode = trim((string) $request->input('location_code', ''));
        $buildingId = $request->filled('building_id') ? (int) $request->input('building_id') : 1;
        $floorId = $request->filled('floor_id') ? (int) $request->input('floor_id') : 1;
        $roomId = $request->filled('room_id') ? (int) $request->input('room_id') : 1;
        $status = SecurityHelper::validateEnum(
            trim((string) $request->input('status', 'in_selected_area')),
            ['in_selected_area', 'moving', 'at_assembly_point', 'cannot_confirm', 'needs_help', 'evacuated_off_campus'],
            'in_selected_area'
        );
        $needsHelp = (bool) $request->input('needs_help', false);
        $helpDetails = trim((string) $request->input('help_details', ''));
        $locationNote = SecurityHelper::sanitizeString((string) $request->input('location_note', ''), 255);
        $lat = is_numeric($request->input('latitude')) ? (float) $request->input('latitude') : null;
        $lon = is_numeric($request->input('longitude')) ? (float) $request->input('longitude') : null;

        if ($status === 'evacuated_off_campus') {
            $buildingId = null;
            $floorId = null;
            $roomId = null;
            $needsHelp = false;
        } elseif ($locationCode !== '') {
            if (!$this->locations->isValidMapCode($locationCode)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid location_code: must match simulated map (1-3)'], 400);
            }
            $resolved = $this->locations->resolveLocationCode($locationCode);
            if ($resolved) {
                $buildingId = $resolved['building_id'];
                $floorId = $resolved['floor_id'];
                $roomId = $resolved['room_id'];
            }
        } elseif ($buildingId !== 1) {
            return response()->json(['status' => 'error', 'message' => 'Invalid building_id: only Building 1 exists on simulated map'], 400);
        } else {
            $resolved = $this->locations->resolveRoomById($roomId);
            if (!$resolved || (int) $resolved['building_id'] !== 1) {
                return response()->json(['status' => 'error', 'message' => 'Invalid room_id: room not found in Building 1'], 400);
            }
            $buildingId = $resolved['building_id'];
            $floorId = $resolved['floor_id'];
            $roomId = $resolved['room_id'];
        }

        $fp = md5($incidentId . '|' . $status . '|' . ($roomId ?? 'OUT') . '|' . ($needsHelp ? 1 : 0) . '|' . $helpDetails . '|' . $locationNote);
        $now = time();
        if (session('_loc_last_fp') === $fp && ($now - (int) session('_loc_last_ts', 0)) < 3) {
            return response()->json([
                'status' => 'success',
                'response_id' => (int) session('_loc_last_id', 0),
                'deduplicated' => true,
            ]);
        }

        $respId = $this->locations->confirmLocation(
            $incidentId,
            (int) $user->user_id,
            $buildingId,
            $floorId,
            $roomId,
            $status,
            $needsHelp,
            $helpDetails,
            $lat,
            $lon,
            $locationNote
        );

        session(['_loc_last_fp' => $fp, '_loc_last_ts' => $now, '_loc_last_id' => $respId]);

        return response()->json(['status' => 'success', 'response_id' => $respId]);
    }
}
