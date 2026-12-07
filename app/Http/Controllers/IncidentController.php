<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportIncidentRequest;
use App\Http\Requests\UpdateIncidentStatusRequest;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use App\Services\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations
    ) {}

    public function showReportForm(Request $request): View
    {
        $loc = trim((string) $request->query('loc', ''));
        $prefillCode = $this->locations->isValidMapCode($loc) ? $loc : '';

        return view('report-incident', [
            'prefillCode' => $prefillCode,
        ]);
    }

    public function storeReport(ReportIncidentRequest $request)
    {
        $locationCode = trim((string) $request->input('location_code', ''));
        $roomId = $request->filled('room_id') ? (int) $request->input('room_id') : null;

        if ($locationCode === '' && $roomId === null) {
            return back()->withErrors(['location_code' => 'กรุณากรอกหมายเลขห้อง (1–3)'])->withInput();
        }

        $buildingId = 1;
        $floorId = 1;
        $specificLoc = '';

        if ($locationCode !== '') {
            $resolved = $this->locations->resolveLocationCode($locationCode);
            if ($resolved) {
                $buildingId = $resolved['building_id'];
                $floorId = $resolved['floor_id'];
                $roomId = $resolved['room_id'];
                $specificLoc = $resolved['specific_location'];
            }
        } elseif ($roomId !== null && $roomId > 0) {
            $resolved = $this->locations->resolveRoomById($roomId);
            if (!$resolved || (int) $resolved['building_id'] !== 1) {
                return back()->withErrors(['room_id' => 'ไม่พบห้องที่เลือกในอาคาร 1 ของแผนที่จำลอง'])->withInput();
            }
            $buildingId = $resolved['building_id'];
            $floorId = $resolved['floor_id'];
            $roomId = $resolved['room_id'];
            $specificLoc = $resolved['specific_location'];
        }

        $cleanDesc = SecurityHelper::sanitizeString((string) $request->input('description', ''), 1000);
        if ($cleanDesc === '') {
            return back()->withErrors(['description' => 'กรุณาระบุรายละเอียดเหตุการณ์'])->withInput();
        }

        $newIncidentId = $this->incidents->createIncident([
            'incident_type' => $request->input('incident_type', 'general_emergency'),
            'severity' => $request->input('severity', 'urgent'),
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'room_id' => $roomId,
            'specific_location' => $specificLoc,
            'description' => $cleanDesc,
        ], (int) $request->user()->user_id);

        $inc = $this->incidents->getIncidentById($newIncidentId);
        $incCode = $inc['incident_code'] ?? "INC-{$newIncidentId}";
        $reportCount = (int) ($inc['report_count'] ?? 1);
        $wasClustered = $this->incidents->lastCreatedWasClustered;

        $flash = $wasClustered
            ? "รวมรายงานเข้ากับเหตุการณ์เดิม [{$incCode}] แล้ว (มีผู้รายงานซ้ำ {$reportCount} คน)"
            : "รายงานเหตุการณ์สำเร็จเรียบร้อย รหัสเหตุการณ์: {$incCode} ระบบได้บันทึกเข้าสู่การจัดการความปลอดภัยแล้ว";

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $flash,
                'incident_id' => $newIncidentId,
                'incident_code' => $incCode,
                'clustered' => $wasClustered,
                'report_count' => $reportCount,
            ]);
        }

        return redirect()
            ->route('reports', ['incident_id' => $newIncidentId, 'reported' => 1])
            ->with('flash_success', $flash);
    }

    public function manage(): View
    {
        $incidents = $this->incidents->getAllIncidents(30);
        $activeIncident = $this->incidents->getActiveIncident();
        $sensorFloors = [];
        foreach ($this->locations->getSimulatedMapCatalog() as $slot) {
            $sensorFloors[(int) $slot['floor_number']][] = $slot;
        }

        return view('incidents', [
            'incidents' => $incidents,
            'activeIncident' => $activeIncident,
            'sensorFloors' => $sensorFloors,
        ]);
    }

    public function adminStore(ReportIncidentRequest $request): RedirectResponse
    {
        $locationCode = trim((string) $request->input('location_code', ''));
        $roomId = $request->filled('room_id') ? (int) $request->input('room_id') : null;

        if ($locationCode === '' && $roomId === null) {
            return back()->withErrors(['location_code' => 'กรุณาระบุหมายเลขห้องบนแผนที่จำลอง (1–3)'])->withInput();
        }

        $buildingId = 1;
        $floorId = 1;
        $specificLoc = '';

        if ($locationCode !== '') {
            $resolved = $this->locations->resolveLocationCode($locationCode);
            if ($resolved) {
                $buildingId = $resolved['building_id'];
                $floorId = $resolved['floor_id'];
                $roomId = $resolved['room_id'];
                $specificLoc = $resolved['specific_location'];
            }
        } elseif ($roomId !== null) {
            $resolved = $this->locations->resolveRoomById($roomId);
            if (!$resolved || (int) $resolved['building_id'] !== 1) {
                return back()->withErrors(['room_id' => 'ไม่พบห้องที่เลือกในอาคาร 1 ของแผนที่จำลอง'])->withInput();
            }
            $buildingId = $resolved['building_id'];
            $floorId = $resolved['floor_id'];
            $roomId = $resolved['room_id'];
            $specificLoc = $resolved['specific_location'];
        }

        $cleanDesc = SecurityHelper::sanitizeString((string) $request->input('description', ''), 1000);
        if ($cleanDesc === '') {
            return back()->withErrors(['description' => 'กรุณาระบุรายละเอียดเหตุการณ์'])->withInput();
        }

        $type = (string) $request->input('incident_type', 'fire');
        $newId = $this->incidents->createIncident([
            'incident_type' => $type,
            'severity' => (string) $request->input('severity', 'urgent'),
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'room_id' => $roomId,
            'specific_location' => $specificLoc,
            'description' => $cleanDesc,
        ], (int) $request->user()->user_id);

        return back()->with('flash_success', "ประกาศเหตุฉุกเฉินใหม่ ({$type}) รหัส ID: {$newId} สำเร็จ");
    }

    public function updateStatus(UpdateIncidentStatusRequest $request): RedirectResponse
    {
        $incidentId = (int) $request->input('incident_id');
        $status = (string) $request->input('status');

        if ($this->incidents->updateIncidentStatus($incidentId, $status, (int) $request->user()->user_id)) {
            return back()->with('flash_success', "อัปเดตสถานะเหตุการณ์เป็น '{$status}' เรียบร้อยแล้ว");
        }

        return back()->withErrors(['incident' => 'ไม่สามารถอัปเดตสถานะได้']);
    }
}
