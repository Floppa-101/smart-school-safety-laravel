<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpsertRoomRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Services\ActivityLogger;
use App\Services\LocationDataflowService;
use App\Services\SensorDataflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuildingController extends Controller
{
    public function __construct(
        protected LocationDataflowService $locations,
        protected SensorDataflowService $sensors
    ) {}

    public function index(): View
    {
        $this->locations->ensureMapFloorsExist();

        $building = Building::query()->find(1);
        $floors = Floor::query()
            ->where('building_id', 1)
            ->where('floor_number', 1)
            ->orderBy('floor_number')
            ->get();

        return view('buildings', [
            'building' => $building,
            'floors' => $floors,
            'mapCatalog' => $this->locations->getSimulatedMapCatalog(),
            'locationAudit' => $this->locations->auditLocationConsistency(),
            'sensorStatuses' => $this->sensors->getRoomSensorStatuses(),
        ]);
    }

    public function upsertRoom(UpsertRoomRequest $request): RedirectResponse
    {
        $this->locations->ensureMapFloorsExist();
        $floorId = (int) $request->input('floor_id');
        $roomCode = strtoupper(trim((string) $request->input('room_code')));
        $roomName = trim((string) $request->input('room_name'));
        $roomType = (string) $request->input('room_type', 'classroom');
        $isExit = $request->boolean('is_exit') ? 1 : 0;
        $isAssembly = $request->boolean('is_assembly') ? 1 : 0;

        $floor = Floor::query()
            ->where('floor_id', $floorId)
            ->where('building_id', 1)
            ->where('floor_number', 1)
            ->first();

        if (!$floor) {
            return back()->withErrors(['floor_id' => 'กรุณาเลือกชั้นที่มีอยู่บนแผนที่จำลองเท่านั้น (ชั้น 1)'])->withInput();
        }

        if (!$this->locations->isValidMapCode($roomCode)) {
            return back()->withErrors(['room_code' => "รหัสห้อง {$roomCode} ไม่ถูกต้อง (ต้องเป็นหมายเลข 1–3)"])->withInput();
        }

        $existing = Room::query()->where('room_code', $roomCode)->first();
        $actorId = (int) $request->user()->user_id;

        if ($existing) {
            $existing->update([
                'floor_id' => $floorId,
                'room_name' => $roomName,
                'room_type' => $roomType,
                'is_exit' => $isExit,
                'is_assembly_point' => $isAssembly,
            ]);
            ActivityLogger::log('ROOM_UPDATED', "อัปเดตห้องแผนที่จำลอง [{$roomCode}] {$roomName} บนชั้น {$floor->floor_number}", $actorId);
            $msg = "อัปเดตข้อมูลห้อง '{$roomName}' (รหัส {$roomCode}) เรียบร้อยแล้ว";
        } else {
            Room::create([
                'floor_id' => $floorId,
                'room_code' => $roomCode,
                'room_name' => $roomName,
                'room_type' => $roomType,
                'is_exit' => $isExit,
                'is_assembly_point' => $isAssembly,
            ]);
            ActivityLogger::log('ROOM_CREATED', "เพิ่มห้องแผนที่จำลอง [{$roomCode}] {$roomName} บนชั้น {$floor->floor_number}", $actorId);
            $msg = "บันทึกห้อง '{$roomName}' (รหัส {$roomCode}) เรียบร้อยแล้ว";
        }

        return back()->with('flash_success', $msg);
    }

    public function updateSensorStatus(Request $request): RedirectResponse
    {
        $roomId = (int) $request->input('room_id', 0);
        $targetStatus = trim((string) $request->input('device_status', ''));
        $faultNote = trim((string) $request->input('fault_note', ''));

        if ($roomId <= 0 || !Room::query()->where('room_id', $roomId)->exists() || !in_array($targetStatus, ['fault', 'online'], true)) {
            return back()->withErrors(['sensor' => 'ข้อมูลห้องหรือสถานะเซนเซอร์ไม่ถูกต้อง']);
        }

        $this->sensors->setManualStatus($roomId, $targetStatus, (int) $request->user()->user_id, $faultNote);

        $msg = $targetStatus === 'fault'
            ? 'บันทึกสถานะเซนเซอร์ขัดข้อง (FAULT) และแจ้งเตือนซ่อมบำรุงแล้ว'
            : 'รีเซ็ตสถานะเซนเซอร์กลับเป็นปกติ (ONLINE) เรียบร้อยแล้ว';

        return back()->with('flash_success', $msg);
    }
}
