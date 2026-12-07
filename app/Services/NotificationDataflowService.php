<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Notification;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NotificationDataflowService
{
    public function typeThaiName(string $type): string
    {
        return match (strtolower(trim($type))) {
            'fire' => 'อัคคีภัย / ไฟไหม้',
            'threat' => 'ภัยคุกคามจากบุคคลภายนอก / ผู้บุกรุก',
            'earthquake' => 'แผ่นดินไหว',
            'chemical' => 'สารเคมีรั่วไหล',
            'general_emergency' => 'เหตุฉุกเฉินทั่วไป',
            default => 'เหตุฉุกเฉิน',
        };
    }

    public function broadcastIncident(int $incidentId, string $type, string $description): void
    {
        $users = User::query()->where('status', 'active')->get(['user_id', 'line_id']);
        $title = 'แจ้งเตือนเหตุฉุกเฉิน: ' . $this->typeThaiName($type);
        $message = 'มีประกาศเหตุการณ์ฉุกเฉิน กรุณาเข้าสู่ระบบเพื่อยืนยันตำแหน่งและปฏิบัติตามแนวทางความปลอดภัย: ' . $description;
        $now = now()->format('Y-m-d H:i:s');

        $rows = [];
        foreach ($users as $u) {
            $rows[] = [
                'incident_id' => $incidentId,
                'user_id' => (int) $u->user_id,
                'title' => $title,
                'message' => $message,
                'channel' => 'web',
                'status' => 'sent',
                'sent_at' => $now,
            ];
            $rows[] = [
                'incident_id' => $incidentId,
                'user_id' => (int) $u->user_id,
                'title' => $title,
                'message' => $message,
                'channel' => 'push',
                'status' => 'sent',
                'sent_at' => $now,
            ];
            if (!empty($u->line_id)) {
                $rows[] = [
                    'incident_id' => $incidentId,
                    'user_id' => (int) $u->user_id,
                    'title' => $title,
                    'message' => "[LINE ALERT] {$title} - {$message}",
                    'channel' => 'line',
                    'status' => 'sent',
                    'sent_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('notifications')->insert($rows);
        }
    }

    public function notifySosAlert(int $incidentId, int $userId, int $roomId, string $helpDetails): void
    {
        $userName = User::query()->where('user_id', $userId)->value('full_name') ?: "ผู้ใช้ ID {$userId}";
        $roomName = Room::query()->where('room_id', $roomId)->value('room_name') ?: "ห้อง ID {$roomId}";
        $responders = User::query()
            ->whereIn('role_id', [1, 2, 3])
            ->where('status', 'active')
            ->get(['user_id', 'line_id']);

        $title = "แจ้งเตือนขอความช่วยเหลือด่วน (SOS): {$userName}";
        $detail = $helpDetails !== '' ? $helpDetails : 'ต้องการความช่วยเหลือฉุกเฉิน (SOS)';
        $message = "{$userName} ขอความช่วยเหลือด่วนที่ {$roomName} — รายละเอียด: {$detail}";
        $now = now()->format('Y-m-d H:i:s');

        $rows = [];
        foreach ($responders as $r) {
            $rows[] = [
                'incident_id' => $incidentId,
                'user_id' => (int) $r->user_id,
                'title' => $title,
                'message' => $message,
                'channel' => 'web',
                'status' => 'sent',
                'sent_at' => $now,
            ];
            $rows[] = [
                'incident_id' => $incidentId,
                'user_id' => (int) $r->user_id,
                'title' => $title,
                'message' => $message,
                'channel' => 'push',
                'status' => 'sent',
                'sent_at' => $now,
            ];
            if (!empty($r->line_id)) {
                $rows[] = [
                    'incident_id' => $incidentId,
                    'user_id' => (int) $r->user_id,
                    'title' => $title,
                    'message' => "[LINE SOS] {$title} - {$message}",
                    'channel' => 'line',
                    'status' => 'sent',
                    'sent_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('notifications')->insert($rows);
        }
    }

    public function broadcastIncidentStatus(int $incidentId, string $status): void
    {
        if (!in_array($status, ['contained', 'resolved'], true)) {
            return;
        }

        $inc = Incident::query()->find($incidentId);
        $code = $inc ? $inc->incident_code : "INC-{$incidentId}";
        $typeName = $inc ? $this->typeThaiName($inc->incident_type) : 'เหตุฉุกเฉิน';
        $remainingActive = Incident::query()->where('status', 'active')->count();

        if ($status === 'resolved') {
            if ($remainingActive > 0) {
                $title = "ยุติเหตุการณ์บางจุด ({$code}): {$typeName}";
                $message = "เหตุการณ์รหัส {$code} ({$typeName}) ยุติแล้ว แต่ยังมีเหตุการณ์ฉุกเฉินอื่นที่กำลังดำเนินการอยู่ ({$remainingActive} เหตุการณ์) กรุณายังคงปฏิบัติตามมาตรการความปลอดภัย";
            } else {
                $title = "สถานการณ์คลี่คลาย / ยุติเหตุการณ์: {$typeName}";
                $message = "เหตุการณ์รหัส {$code} ({$typeName}) คลี่คลายและยุติแล้ว สามารถกลับเข้าสู่สภาวะปกติได้";
            }
        } else {
            $title = "อัปเดตเหตุการณ์ (ควบคุมสถานการณ์ได้แล้ว): {$typeName}";
            $message = "เหตุการณ์รหัส {$code} ({$typeName}) อยู่ภายใต้การควบคุมของเจ้าหน้าที่แล้ว กรุณาติดตามประกาศต่อไป";
        }

        $users = User::query()->where('status', 'active')->get(['user_id', 'line_id']);
        $now = now()->format('Y-m-d H:i:s');
        $rows = [];

        foreach ($users as $u) {
            $rows[] = [
                'incident_id' => $incidentId,
                'user_id' => (int) $u->user_id,
                'title' => $title,
                'message' => $message,
                'channel' => 'web',
                'status' => 'sent',
                'sent_at' => $now,
            ];
            $rows[] = [
                'incident_id' => $incidentId,
                'user_id' => (int) $u->user_id,
                'title' => $title,
                'message' => $message,
                'channel' => 'push',
                'status' => 'sent',
                'sent_at' => $now,
            ];
            if (!empty($u->line_id)) {
                $rows[] = [
                    'incident_id' => $incidentId,
                    'user_id' => (int) $u->user_id,
                    'title' => $title,
                    'message' => "[LINE UPDATE] {$title} - {$message}",
                    'channel' => 'line',
                    'status' => 'sent',
                    'sent_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('notifications')->insert($rows);
        }
    }

    public function notifySensorMaintenance(int $roomId, string $status, string $details = ''): void
    {
        $room = Room::query()->find($roomId);
        $roomLabel = $room ? "{$room->room_code} ({$room->room_name})" : "ห้อง ID {$roomId}";
        $responders = User::query()
            ->whereIn('role_id', [1, 2, 3])
            ->where('status', 'active')
            ->get(['user_id']);

        $statusLabel = $status === 'fault' ? 'ขัดข้อง (FAULT)' : 'ออฟไลน์ (UNREACHABLE)';
        $title = "[Maintenance] แจ้งเตือนซ่อมบำรุงเซนเซอร์: ห้อง {$roomLabel} ({$statusLabel})";
        $message = $details !== ''
            ? "[ซ่อมบำรุง / ไม่ใช่เหตุฉุกเฉิน] {$details} — กรุณาตรวจสอบพื้นที่ด้วยตนเองเนื่องจากระบบตรวจจับอัตโนมัติไม่ทำงาน"
            : "[ซ่อมบำรุง / ไม่ใช่เหตุฉุกเฉิน] เซนเซอร์ที่ห้อง {$roomLabel} มีสถานะ {$statusLabel} กรุณาตรวจสอบพื้นที่ด้วยตนเอง";

        $now = now()->format('Y-m-d H:i:s');
        $rows = [];
        foreach ($responders as $r) {
            $rows[] = [
                'incident_id' => null,
                'user_id' => (int) $r->user_id,
                'title' => $title,
                'message' => $message,
                'channel' => 'maintenance',
                'status' => 'sent',
                'sent_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('notifications')->insert($rows);
        }
    }

    public function getUserNotifications(int $userId, int $limit = 50): array
    {
        return Notification::query()
            ->leftJoin('incidents', 'notifications.incident_id', '=', 'incidents.incident_id')
            ->where('notifications.user_id', $userId)
            ->whereIn('notifications.channel', ['web', 'maintenance'])
            ->orderByDesc('notifications.sent_at')
            ->orderByDesc('notifications.notification_id')
            ->limit($limit)
            ->get([
                'notifications.*',
                'incidents.incident_code',
                'incidents.incident_type',
            ])
            ->map(fn ($row) => $row->toArray())
            ->all();
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        return Notification::query()
            ->where('notification_id', $notificationId)
            ->where('user_id', $userId)
            ->update([
                'status' => 'read',
                'read_at' => now()->format('Y-m-d H:i:s'),
            ]) > 0;
    }

    public function markAllAsRead(int $userId): int
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->where('status', '!=', 'read')
            ->update([
                'status' => 'read',
                'read_at' => now()->format('Y-m-d H:i:s'),
            ]);
    }
}
