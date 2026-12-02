<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Room;
use App\Models\Sensor;
use Illuminate\Support\Facades\DB;

class SensorDataflowService
{
    public function __construct(
        protected NotificationDataflowService $notifications
    ) {}

    public function recordHeartbeat(int $roomId, string $deviceId = ''): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $dev = $deviceId !== '' ? $deviceId : ('ESP32-R' . $roomId);

        $existing = Sensor::query()->where('room_id', $roomId)->first();
        if ($existing) {
            $existing->update([
                'device_id' => $deviceId !== '' ? $deviceId : $existing->device_id,
                'device_status' => 'online',
                'last_seen_at' => $now,
                'fault_note' => null,
                'offline_notified_at' => null,
                'updated_at' => $now,
            ]);
            $dev = $existing->device_id;
        } else {
            Sensor::create([
                'room_id' => $roomId,
                'device_id' => $dev,
                'device_status' => 'online',
                'last_seen_at' => $now,
                'fault_note' => null,
                'offline_notified_at' => null,
                'updated_at' => $now,
            ]);
        }

        return [
            'room_id' => $roomId,
            'device_id' => $dev,
            'device_status' => 'online',
            'last_seen_at' => $now,
        ];
    }

    public function checkStaleSensors(int $timeoutMinutes = 5): array
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($timeoutMinutes * 60));
        $now = gmdate('Y-m-d H:i:s');

        $stale = DB::table('sensors as s')
            ->join('rooms as r', 's.room_id', '=', 'r.room_id')
            ->where('s.device_status', 'online')
            ->whereNotNull('s.last_seen_at')
            ->where('s.last_seen_at', '<', $cutoff)
            ->get([
                's.sensor_id',
                's.room_id',
                's.device_id',
                's.last_seen_at',
                's.offline_notified_at',
                'r.room_code',
                'r.room_name',
            ]);

        if ($stale->isEmpty()) {
            return [];
        }

        $transitioned = [];
        foreach ($stale as $s) {
            DB::table('sensors')
                ->where('sensor_id', $s->sensor_id)
                ->update([
                    'device_status' => 'offline',
                    'offline_notified_at' => $s->offline_notified_at ?? $now,
                    'updated_at' => $now,
                ]);

            if (empty($s->offline_notified_at)) {
                $detail = "เซนเซอร์ {$s->device_id} ที่ห้อง {$s->room_code} ({$s->room_name}) ขาดการติดต่อเกิน {$timeoutMinutes} นาที (UNREACHABLE)";
                $this->notifications->notifySensorMaintenance((int) $s->room_id, 'offline', $detail);
                ActivityLogger::log('SENSOR_OFFLINE', $detail);
            }

            $transitioned[] = [
                'room_id' => (int) $s->room_id,
                'room_code' => $s->room_code,
                'device_id' => $s->device_id,
                'device_status' => 'offline',
            ];
        }

        return $transitioned;
    }

    public function setManualStatus(int $roomId, string $status, int $actorUserId, string $note = ''): array
    {
        if (!in_array($status, ['online', 'fault'], true)) {
            throw new \InvalidArgumentException('Invalid sensor status');
        }

        $now = gmdate('Y-m-d H:i:s');
        $dev = 'ESP32-R' . $roomId;
        $cleanNote = trim($note);
        $existing = Sensor::query()->where('room_id', $roomId)->first();

        if ($status === 'fault') {
            $faultText = $cleanNote !== '' ? $cleanNote : 'แจ้งซ่อมบำรุงโดยเจ้าหน้าที่';
            if ($existing) {
                $existing->update([
                    'device_status' => 'fault',
                    'fault_note' => $faultText,
                    'updated_at' => $now,
                ]);
            } else {
                Sensor::create([
                    'room_id' => $roomId,
                    'device_id' => $dev,
                    'device_status' => 'fault',
                    'last_seen_at' => $now,
                    'fault_note' => $faultText,
                    'offline_notified_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $detail = $cleanNote !== '' ? $cleanNote : 'เจ้าหน้าที่แจ้งเซนเซอร์ขัดข้องด้วยตนเอง (Manual Fault)';
            $this->notifications->notifySensorMaintenance($roomId, 'fault', $detail);
            ActivityLogger::log('SENSOR_FAULT_REPORTED', "แจ้งเซนเซอร์ขัดข้อง ห้อง ID {$roomId}: {$detail}", $actorUserId);
        } else {
            if ($existing) {
                $existing->update([
                    'device_status' => 'online',
                    'last_seen_at' => $now,
                    'fault_note' => null,
                    'offline_notified_at' => null,
                    'updated_at' => $now,
                ]);
            } else {
                Sensor::create([
                    'room_id' => $roomId,
                    'device_id' => $dev,
                    'device_status' => 'online',
                    'last_seen_at' => $now,
                    'fault_note' => null,
                    'offline_notified_at' => null,
                    'updated_at' => $now,
                ]);
            }

            ActivityLogger::log('SENSOR_RECOVERED', "รีเซ็ตสถานะเซนเซอร์กลับเป็นปกติ ห้อง ID {$roomId}", $actorUserId);
        }

        return [
            'room_id' => $roomId,
            'device_status' => $status,
            'fault_note' => $status === 'fault' ? ($cleanNote !== '' ? $cleanNote : 'แจ้งซ่อมบำรุงโดยเจ้าหน้าที่') : null,
            'updated_at' => $now,
        ];
    }

    public function getRoomSensorStatuses(?int $timeoutMinutes = null): array
    {
        $timeout = $timeoutMinutes ?? (int) config('safety.sensor_timeout_minutes', 5);
        $this->checkStaleSensors($timeout);

        $rows = Sensor::query()->get([
            'room_id',
            'device_id',
            'device_status',
            'last_seen_at',
            'fault_note',
            'updated_at',
        ]);

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row->room_id] = [
                'room_id' => (int) $row->room_id,
                'device_id' => $row->device_id,
                'device_status' => $row->device_status,
                'last_seen_at' => $row->last_seen_at,
                'fault_note' => $row->fault_note,
            ];
        }

        return $map;
    }

    public function ingestTelemetry(Room $room, string $sensorType, float $sensorValue, string $deviceToken = ''): array
    {
        $roomId = (int) $room->room_id;
        $this->recordHeartbeat($roomId, $deviceToken);
        $this->checkStaleSensors((int) config('safety.sensor_timeout_minutes', 5));

        ActivityLogger::log('IOT_SENSOR_DATA', "ข้อมูลเซนเซอร์ [{$sensorType}] ค่า: {$sensorValue} ที่ห้อง {$room->room_code}");

        $smokeThreshold = (float) config('safety.smoke_threshold', 400.0);
        $tempThreshold = (float) config('safety.temperature_threshold', 55.0);

        $triggered = false;
        $incidentId = null;

        if (($sensorType === 'smoke' && $sensorValue > $smokeThreshold) || ($sensorType === 'temperature' && $sensorValue > $tempThreshold)) {
            $active = Incident::query()->where('status', 'active')->first();
            if (!$active) {
                $room->loadMissing('floor');
                $incidentService = app(IncidentDataflowService::class);
                $incidentId = $incidentService->createIncident([
                    'incident_type' => 'fire',
                    'severity' => 'emergency',
                    'building_id' => (int) ($room->floor?->building_id ?? 1),
                    'floor_id' => (int) $room->floor_id,
                    'room_id' => $roomId,
                    'specific_location' => 'ระบบตรวจจับอัตโนมัติ IoT ESP32 (Sensor: ' . $sensorType . ')',
                    'description' => "ตรวจพบควันไฟหรือความร้อนสูงผิดปกติ ({$sensorValue}) ณ บริเวณ {$room->room_name} [แจ้งเตือนอัตโนมัติจากเซนเซอร์]",
                ], 1);
                $triggered = true;
            }
        }

        return [
            'status' => 'success',
            'sensor_type' => $sensorType,
            'value' => $sensorValue,
            'room' => $room->room_code,
            'device_status' => 'online',
            'emergency_triggered' => $triggered,
            'incident_id' => $incidentId,
        ];
    }
}
