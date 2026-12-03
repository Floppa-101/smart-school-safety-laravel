<?php

namespace App\Services;

use App\Models\Floor;
use App\Models\Room;
use App\Models\UserLocation;
use App\Models\UserResponse;
use Illuminate\Support\Facades\DB;

class LocationDataflowService
{
    public function __construct(
        protected NotificationDataflowService $notifications
    ) {}

    public function confirmLocation(
        int $incidentId,
        int $userId,
        ?int $buildingId,
        ?int $floorId,
        ?int $roomId,
        string $status,
        bool $needsHelp,
        string $helpDetails = '',
        ?float $latitude = null,
        ?float $longitude = null,
        string $locationNote = ''
    ): int {
        if ($status === 'evacuated_off_campus') {
            $buildingId = null;
            $floorId = null;
            $roomId = null;
            $needsHelp = false;
        }

        $responseId = DB::transaction(function () use (
            $incidentId,
            $userId,
            $buildingId,
            $floorId,
            $roomId,
            $status,
            $needsHelp,
            $helpDetails,
            $latitude,
            $longitude,
            $locationNote
        ) {
            $existing = UserResponse::query()
                ->where('incident_id', $incidentId)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                $existing->update([
                    'status' => $status,
                    'needs_help' => $needsHelp ? 1 : 0,
                    'help_details' => $helpDetails,
                ]);
                $responseId = (int) $existing->response_id;

                UserLocation::query()
                    ->where('response_id', $responseId)
                    ->update([
                        'building_id' => $buildingId,
                        'floor_id' => $floorId,
                        'room_id' => $roomId,
                        'location_note' => $locationNote !== '' ? $locationNote : null,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                    ]);
            } else {
                $resp = UserResponse::create([
                    'incident_id' => $incidentId,
                    'user_id' => $userId,
                    'status' => $status,
                    'needs_help' => $needsHelp ? 1 : 0,
                    'help_details' => $helpDetails,
                ]);
                $responseId = (int) $resp->response_id;

                UserLocation::create([
                    'response_id' => $responseId,
                    'user_id' => $userId,
                    'incident_id' => $incidentId,
                    'building_id' => $buildingId,
                    'floor_id' => $floorId,
                    'room_id' => $roomId,
                    'location_note' => $locationNote !== '' ? $locationNote : null,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ]);
            }

            $locLabel = $status === 'evacuated_off_campus'
                ? 'OUTSIDE (อพยพออกนอกพื้นที่)'
                : "ห้อง ID {$roomId}";
            ActivityLogger::log('LOCATION_CONFIRMED', "ผู้ใช้ ID {$userId} ยืนยันตำแหน่งที่ {$locLabel} (สถานะ: {$status})", $userId);

            return $responseId;
        });

        if ($needsHelp) {
            $this->notifications->notifySosAlert($incidentId, $userId, (int) ($roomId ?? 0), $helpDetails);
        }

        return $responseId;
    }

    public function getUserLocationForIncident(int $incidentId, int $userId): ?array
    {
        $row = DB::table('user_responses as ur')
            ->join('user_locations as ul', 'ur.response_id', '=', 'ul.response_id')
            ->leftJoin('buildings as b', 'ul.building_id', '=', 'b.building_id')
            ->leftJoin('floors as f', 'ul.floor_id', '=', 'f.floor_id')
            ->leftJoin('rooms as r', 'ul.room_id', '=', 'r.room_id')
            ->where('ur.incident_id', $incidentId)
            ->where('ur.user_id', $userId)
            ->first([
                'ur.*',
                'ul.building_id',
                'ul.floor_id',
                'ul.room_id',
                'ul.location_note',
                'ul.latitude',
                'ul.longitude',
                'b.building_name',
                'f.floor_name',
                'f.floor_number',
                'r.room_name',
                'r.room_code',
            ]);

        return $row ? (array) $row : null;
    }

    public function getAllConfirmedUsers(int $incidentId): array
    {
        return DB::table('user_responses as ur')
            ->join('users as u', 'ur.user_id', '=', 'u.user_id')
            ->join('user_locations as ul', 'ur.response_id', '=', 'ul.response_id')
            ->leftJoin('buildings as b', 'ul.building_id', '=', 'b.building_id')
            ->leftJoin('floors as f', 'ul.floor_id', '=', 'f.floor_id')
            ->leftJoin('rooms as r', 'ul.room_id', '=', 'r.room_id')
            ->where('ur.incident_id', $incidentId)
            ->orderByDesc('ur.needs_help')
            ->orderByRaw('CASE
                WHEN ur.needs_help = 1 THEN 0
                WHEN ur.status = "moving" THEN 1
                WHEN ur.status = "in_selected_area" THEN 2
                WHEN ur.status = "at_assembly_point" THEN 3
                WHEN ur.status = "evacuated_off_campus" THEN 4
                ELSE 5
            END ASC')
            ->orderByDesc('ur.updated_at')
            ->get([
                'u.user_id',
                'u.full_name',
                'u.class_dept',
                'u.phone',
                'ur.status',
                'ur.needs_help',
                'ur.help_details',
                'ur.updated_at',
                'ul.room_id',
                'ul.location_note',
                'ul.latitude',
                'ul.longitude',
                'b.building_name',
                'f.floor_name',
                'f.floor_number',
                'r.room_name',
                'r.room_code',
            ])
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    public function getUnconfirmedUsers(int $incidentId): array
    {
        return DB::table('users as u')
            ->where('u.role_id', 4)
            ->where('u.status', 'active')
            ->whereNotIn('u.user_id', function ($q) use ($incidentId) {
                $q->select('user_id')->from('user_responses')->where('incident_id', $incidentId);
            })
            ->orderBy('u.class_dept')
            ->orderBy('u.full_name')
            ->get(['u.user_id', 'u.full_name', 'u.class_dept', 'u.phone'])
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    public function getSummaryMetrics(int $incidentId): array
    {
        $totalUsers = DB::table('users')
            ->where('role_id', 4)
            ->where('status', 'active')
            ->count();

        $row = DB::table('user_responses')
            ->where('incident_id', $incidentId)
            ->selectRaw('
                COUNT(*) as total_responses,
                SUM(CASE WHEN needs_help = 1 THEN 1 ELSE 0 END) as need_help_count,
                SUM(CASE WHEN status = "moving" THEN 1 ELSE 0 END) as moving_count,
                SUM(CASE WHEN status = "at_assembly_point" THEN 1 ELSE 0 END) as assembly_count,
                SUM(CASE WHEN status = "in_selected_area" THEN 1 ELSE 0 END) as in_area_count,
                SUM(CASE WHEN status = "evacuated_off_campus" THEN 1 ELSE 0 END) as evacuated_off_campus_count
            ')
            ->first();

        $confirmed = (int) ($row->total_responses ?? 0);
        $needHelp = (int) ($row->need_help_count ?? 0);
        $unconfirmed = max(0, $totalUsers - $confirmed);

        return [
            'total_users' => $totalUsers,
            'confirmed_users' => $confirmed,
            'unconfirmed_users' => $unconfirmed,
            'need_help_count' => $needHelp,
            'moving_count' => (int) ($row->moving_count ?? 0),
            'assembly_count' => (int) ($row->assembly_count ?? 0),
            'in_area_count' => (int) ($row->in_area_count ?? 0),
            'evacuated_off_campus_count' => (int) ($row->evacuated_off_campus_count ?? 0),
            'confirmation_rate' => $totalUsers > 0 ? round(($confirmed / $totalUsers) * 100, 2) : 0.0,
        ];
    }

    public function isValidMapCode(string $code): bool
    {
        return preg_match('/^[1-3]$/', trim($code)) === 1;
    }

    public function ensureMapFloorsExist(): void
    {
        $floor = Floor::query()
            ->where('building_id', 1)
            ->where('floor_number', 1)
            ->first();

        if (!$floor) {
            $floor = Floor::create([
                'building_id' => 1,
                'floor_number' => 1,
                'floor_name' => 'ชั้น 1 (ห้อง 1–3)',
            ]);
        }

        $floorId = (int) $floor->floor_id;
        $existingCodes = Room::query()
            ->where('floor_id', $floorId)
            ->pluck('room_code')
            ->map(fn ($v) => trim((string) $v))
            ->flip()
            ->all();

        for ($r = 1; $r <= 3; $r++) {
            $code = (string) $r;
            if (!isset($existingCodes[$code])) {
                Room::create([
                    'floor_id' => $floorId,
                    'room_code' => $code,
                    'room_name' => "ห้อง {$r}",
                    'room_type' => 'classroom',
                    'map_position_x' => 50 + (($r - 1) * 160),
                    'map_position_y' => 40,
                    'width' => 140,
                    'height' => 80,
                    'is_exit' => 0,
                    'is_assembly_point' => 0,
                ]);
            }
        }
    }

    public function resolveLocationCode(string $locationCode): ?array
    {
        if (!preg_match('/^([1-3])$/', trim($locationCode), $m)) {
            return null;
        }

        $code = $m[1];
        $selectedRoomIndex = (int) $code - 1;

        $this->ensureMapFloorsExist();

        $floor = Floor::query()
            ->where('building_id', 1)
            ->where('floor_number', 1)
            ->first();
        $floorId = $floor ? (int) $floor->floor_id : 1;

        $exactRoom = Room::query()
            ->where('floor_id', $floorId)
            ->where('room_code', $code)
            ->first();

        $roomId = 1;
        $roomName = "ห้อง {$code}";

        if ($exactRoom) {
            $roomId = (int) $exactRoom->room_id;
            $roomName = $exactRoom->room_name;
        } else {
            $rooms = Room::query()
                ->where('floor_id', $floorId)
                ->orderBy('room_id')
                ->get();

            if ($rooms->isNotEmpty()) {
                $picked = $rooms->get(min($selectedRoomIndex, $rooms->count() - 1));
                $roomId = (int) $picked->room_id;
                $roomName = $picked->room_name;
            }
        }

        return [
            'building_id' => 1,
            'floor_id' => $floorId,
            'room_id' => $roomId,
            'specific_location' => "ห้อง {$code} (อาคาร 1 ชั้น 1 {$roomName})",
        ];
    }

    public function resolveRoomById(int $roomId): ?array
    {
        if ($roomId <= 0) {
            return null;
        }

        $row = DB::table('rooms as r')
            ->join('floors as f', 'r.floor_id', '=', 'f.floor_id')
            ->join('buildings as b', 'f.building_id', '=', 'b.building_id')
            ->where('r.room_id', $roomId)
            ->first(['r.room_id', 'r.room_name', 'r.room_code', 'f.floor_id', 'f.floor_number', 'b.building_id']);

        if (!$row) {
            return null;
        }

        return [
            'building_id' => (int) $row->building_id,
            'floor_id' => (int) $row->floor_id,
            'room_id' => (int) $row->room_id,
            'specific_location' => (string) $row->room_name,
        ];
    }

    public function getSimulatedMapCatalog(): array
    {
        $this->ensureMapFloorsExist();

        $floor = Floor::query()
            ->where('building_id', 1)
            ->where('floor_number', 1)
            ->first();

        $floorId = $floor ? (int) $floor->floor_id : 1;
        $floorName = $floor ? (string) $floor->floor_name : 'ชั้น 1 (ห้อง 1–3)';

        $dbRooms = DB::table('rooms as r')
            ->join('floors as f', 'r.floor_id', '=', 'f.floor_id')
            ->where('f.building_id', 1)
            ->where('f.floor_number', 1)
            ->get(['r.*', 'f.floor_number']);

        $roomsByCode = [];
        foreach ($dbRooms as $r) {
            if ($this->isValidMapCode((string) $r->room_code)) {
                $roomsByCode[(string) $r->room_code] = $r;
            }
        }

        $catalog = [];
        for ($roomNum = 1; $roomNum <= 3; $roomNum++) {
            $code = (string) $roomNum;
            $existing = $roomsByCode[$code] ?? null;
            $catalog[] = [
                'room_code' => $code,
                'building_id' => 1,
                'floor_id' => $floorId,
                'floor_number' => 1,
                'floor_name' => $floorName,
                'room_number' => $roomNum,
                'room_id' => $existing ? (int) $existing->room_id : null,
                'room_name' => $existing ? (string) $existing->room_name : "ห้อง {$code}",
                'room_type' => $existing ? (string) $existing->room_type : 'classroom',
                'is_exit' => $existing ? (int) $existing->is_exit : 0,
                'is_assembly_point' => $existing ? (int) $existing->is_assembly_point : 0,
                'configured' => $existing !== null,
            ];
        }

        return $catalog;
    }

    public function extractIncidentMapCode(array $incident): ?string
    {
        $roomCode = trim((string) ($incident['room_code'] ?? ''));
        if ($this->isValidMapCode($roomCode)) {
            return $roomCode;
        }
        $specLoc = trim((string) ($incident['specific_location'] ?? ''));
        if (preg_match('/^([1-3])$/', $specLoc, $m)) {
            return $m[1];
        }
        if (preg_match('/ห้อง\s*([1-3])(?![0-9–-])/u', $specLoc, $m)) {
            return $m[1];
        }

        return null;
    }

    public function auditLocationConsistency(): array
    {
        $incidents = DB::table('incidents as i')
            ->leftJoin('floors as f', 'i.floor_id', '=', 'f.floor_id')
            ->leftJoin('rooms as r', 'i.room_id', '=', 'r.room_id')
            ->orderByDesc('i.incident_id')
            ->get([
                'i.incident_id',
                'i.incident_code',
                'i.building_id',
                'i.floor_id',
                'i.room_id',
                'i.specific_location',
                'i.status',
                'i.announced_at',
                'f.floor_number',
                'r.room_code',
                'r.room_name',
            ]);

        $invalidIncidents = [];
        $validCount = 0;

        foreach ($incidents as $incObj) {
            $inc = (array) $incObj;
            $mapCode = $this->extractIncidentMapCode($inc);
            $bldOk = (int) ($inc['building_id'] ?? 0) === 1;
            $floorNum = (int) ($inc['floor_number'] ?? 0);
            $floorOk = $floorNum === 1;
            $isAllRoomsAlert = ($inc['room_id'] === null && $bldOk && $floorOk);

            if (($mapCode !== null && $bldOk && $floorOk) || $isAllRoomsAlert) {
                $validCount++;
            } else {
                $reasons = [];
                if (!$bldOk) {
                    $reasons[] = 'building_id ไม่อยู่ในแผนที่จำลอง (อาคาร 1)';
                }
                if (!$floorOk) {
                    $reasons[] = 'ชั้นไม่อยู่ในชั้น 1 ของแผนที่จำลอง';
                }
                if ($mapCode === null && !$isAllRoomsAlert) {
                    $reasons[] = 'ไม่มีหมายเลขห้องมาตรฐาน 1–3';
                }
                $inc['audit_reason'] = implode(', ', $reasons);
                $invalidIncidents[] = $inc;
            }
        }

        $legacyRooms = DB::table('rooms as r')
            ->join('floors as f', 'r.floor_id', '=', 'f.floor_id')
            ->orderBy('r.room_id')
            ->get(['r.room_id', 'r.room_code', 'r.room_name', 'f.floor_number', 'f.building_id'])
            ->filter(fn ($r) => (int) $r->building_id !== 1 || (int) $r->floor_number !== 1 || !$this->isValidMapCode((string) $r->room_code))
            ->map(fn ($r) => (array) $r)
            ->values()
            ->all();

        return [
            'total_incidents' => $incidents->count(),
            'valid_incidents' => $validCount,
            'invalid_incidents' => $invalidIncidents,
            'out_of_map_rooms' => $legacyRooms,
        ];
    }
}
