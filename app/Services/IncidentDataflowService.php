<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentLocation;
use Illuminate\Support\Facades\DB;

class IncidentDataflowService
{
    public bool $lastCreatedWasClustered = false;

    public function __construct(
        protected SpatialRiskEngineService $riskEngine,
        protected NotificationDataflowService $notifications
    ) {}

    public static function getTypeThaiName(string $type): string
    {
        return match (strtolower(trim($type))) {
            'fire' => 'อัคคีภัย / ไฟไหม้ (Fire)',
            'threat' => 'บุคคลคุกคาม / ผู้บุกรุก (Active Threat)',
            'earthquake' => 'แผ่นดินไหว (Earthquake)',
            'chemical' => 'สารเคมีรั่วไหล (Chemical Leak)',
            default => 'เหตุฉุกเฉินทั่วไป (General Emergency)',
        };
    }

    public function getActiveIncident(): ?array
    {
        $row = DB::table('incidents as i')
            ->join('buildings as b', 'i.building_id', '=', 'b.building_id')
            ->join('floors as f', 'i.floor_id', '=', 'f.floor_id')
            ->leftJoin('rooms as r', 'i.room_id', '=', 'r.room_id')
            ->join('users as u', 'i.announced_by', '=', 'u.user_id')
            ->where('i.status', 'active')
            ->orderByDesc('i.incident_id')
            ->first([
                'i.*',
                'b.building_name',
                'f.floor_name',
                'f.floor_number',
                'r.room_name',
                'r.room_code',
                'u.full_name as announcer_name',
            ]);

        return $row ? (array) $row : null;
    }

    public function getActiveIncidents(): array
    {
        return DB::table('incidents as i')
            ->join('buildings as b', 'i.building_id', '=', 'b.building_id')
            ->join('floors as f', 'i.floor_id', '=', 'f.floor_id')
            ->leftJoin('rooms as r', 'i.room_id', '=', 'r.room_id')
            ->join('users as u', 'i.announced_by', '=', 'u.user_id')
            ->where('i.status', 'active')
            ->orderByDesc('i.incident_id')
            ->get([
                'i.*',
                'b.building_name',
                'f.floor_name',
                'f.floor_number',
                'r.room_name',
                'r.room_code',
                'u.full_name as announcer_name',
            ])
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    public function getIncidentById(int $incidentId): ?array
    {
        $row = DB::table('incidents as i')
            ->join('buildings as b', 'i.building_id', '=', 'b.building_id')
            ->join('floors as f', 'i.floor_id', '=', 'f.floor_id')
            ->leftJoin('rooms as r', 'i.room_id', '=', 'r.room_id')
            ->join('users as u', 'i.announced_by', '=', 'u.user_id')
            ->where('i.incident_id', $incidentId)
            ->first([
                'i.*',
                'b.building_name',
                'f.floor_name',
                'f.floor_number',
                'r.room_name',
                'r.room_code',
                'u.full_name as announcer_name',
            ]);

        return $row ? (array) $row : null;
    }

    public function getAllIncidents(int $limit = 50): array
    {
        return DB::table('incidents as i')
            ->join('buildings as b', 'i.building_id', '=', 'b.building_id')
            ->join('floors as f', 'i.floor_id', '=', 'f.floor_id')
            ->leftJoin('rooms as r', 'i.room_id', '=', 'r.room_id')
            ->join('users as u', 'i.announced_by', '=', 'u.user_id')
            ->orderByDesc('i.incident_id')
            ->limit($limit)
            ->get([
                'i.*',
                'b.building_name',
                'f.floor_number',
                'r.room_code',
                'u.full_name as announcer_name',
            ])
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    public function createIncident(array $data, int $announcedBy): int
    {
        $this->lastCreatedWasClustered = false;

        return DB::transaction(function () use ($data, $announcedBy) {
            $roomId = !empty($data['room_id']) ? (int) $data['room_id'] : null;
            $cutoff = now()->subMinutes(5)->format('Y-m-d H:i:s');

            $dupQuery = Incident::query()
                ->where('status', 'active')
                ->where('incident_type', $data['incident_type'])
                ->where('building_id', (int) $data['building_id'])
                ->where('floor_id', (int) $data['floor_id'])
                ->where('announced_at', '>=', $cutoff);

            if ($roomId !== null) {
                $dupQuery->where('room_id', $roomId);
            } else {
                $dupQuery->whereNull('room_id');
            }

            $existing = $dupQuery->orderByDesc('incident_id')->first();

            if ($existing) {
                $newCount = ((int) ($existing->report_count ?? 1)) + 1;
                $existing->update(['report_count' => $newCount]);
                ActivityLogger::log(
                    'INCIDENT_CLUSTERED',
                    "รวมรายงานซ้ำเข้ากับเหตุการณ์ [{$existing->incident_code}] (รายงานซ้ำ {$newCount} คน)",
                    $announcedBy
                );
                $this->lastCreatedWasClustered = true;

                return (int) $existing->incident_id;
            }

            $incidentCode = 'INC-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
            $incident = Incident::create([
                'incident_code' => $incidentCode,
                'incident_type' => $data['incident_type'],
                'severity' => $data['severity'] ?? 'urgent',
                'building_id' => (int) $data['building_id'],
                'floor_id' => (int) $data['floor_id'],
                'room_id' => $roomId,
                'specific_location' => $data['specific_location'] ?? '',
                'description' => $data['description'] ?? '',
                'status' => 'active',
                'announced_by' => $announcedBy,
                'announced_at' => now()->format('Y-m-d H:i:s'),
                'report_count' => 1,
            ]);

            $incidentId = (int) $incident->incident_id;
            $analysis = $this->riskEngine->evaluateSafetyGraph($incidentId);
            $zones = $analysis['zones'] ?? [];

            $locRows = [];
            foreach ($zones as $rId => $zoneStatus) {
                $locRows[] = [
                    'incident_id' => $incidentId,
                    'room_id' => (int) $rId,
                    'map_x' => 0,
                    'map_y' => 0,
                    'zone_status' => $zoneStatus,
                ];
            }
            if ($locRows !== []) {
                IncidentLocation::insert($locRows);
            }

            $this->notifications->broadcastIncident($incidentId, $data['incident_type'], $data['description'] ?? '');
            ActivityLogger::log('INCIDENT_ANNOUNCED', "ประกาศเหตุฉุกเฉิน [{$incidentCode}] ประเภท: {$data['incident_type']}", $announcedBy);

            return $incidentId;
        });
    }

    public function updateIncidentStatus(int $incidentId, string $status, int $userId): bool
    {
        if (!in_array($status, ['active', 'contained', 'resolved'], true)) {
            return false;
        }

        $incident = Incident::query()->find($incidentId);
        if (!$incident) {
            return false;
        }

        $updates = ['status' => $status];
        if ($status === 'resolved') {
            $updates['resolved_at'] = now()->format('Y-m-d H:i:s');
        }

        $incident->update($updates);
        ActivityLogger::log('INCIDENT_STATUS_CHANGE', "อัปเดตสถานะเหตุการณ์ ID: {$incidentId} เป็น {$status}", $userId);

        if ($status === 'contained' || $status === 'resolved') {
            $this->notifications->broadcastIncidentStatus($incidentId, $status);
        }

        return true;
    }
}
