<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmLocationRequest;
use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use App\Services\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations
    ) {}

    public function showConfirm(Request $request): View
    {
        $user = $request->user();
        $activeIncident = $this->incidents->getActiveIncident();
        $incidentId = $activeIncident ? (int) $activeIncident['incident_id'] : 0;
        $userLoc = $incidentId > 0
            ? $this->locations->getUserLocationForIncident($incidentId, (int) $user->user_id)
            : null;

        $prefill = trim((string) $request->query('loc', ''));
        if (!$this->locations->isValidMapCode($prefill)) {
            $prefill = ($userLoc && $this->locations->isValidMapCode((string) ($userLoc['room_code'] ?? '')))
                ? (string) $userLoc['room_code']
                : '';
        }

        return view('confirm-location', [
            'activeIncident' => $activeIncident,
            'userLoc' => $userLoc,
            'prefillCode' => $prefill,
        ]);
    }

    public function confirm(ConfirmLocationRequest $request): RedirectResponse
    {
        $activeIncident = $this->incidents->getActiveIncident();
        if (!$activeIncident) {
            return back()->withErrors(['location' => 'ขณะนี้ไม่มีเหตุการณ์ฉุกเฉินที่เปิดรับการยืนยันตำแหน่ง']);
        }

        $incidentId = (int) $activeIncident['incident_id'];
        $user = $request->user();
        $action = trim((string) $request->input('submit_action', ''));
        $postedStatus = trim((string) $request->input('status', ''));
        $isOffCampus = ($action === 'evacuated_off_campus' || $postedStatus === 'evacuated_off_campus');

        $locationCode = trim((string) $request->input('location_code', ''));
        $roomId = (int) $request->input('room_id', 0);
        $buildingId = null;
        $floorId = null;
        $locationNote = SecurityHelper::sanitizeString((string) $request->input('location_note', ''), 255);
        $lat = is_numeric($request->input('latitude')) ? (float) $request->input('latitude') : null;
        $lon = is_numeric($request->input('longitude')) ? (float) $request->input('longitude') : null;

        if ($isOffCampus) {
            $roomId = null;
            $status = 'evacuated_off_campus';
            $needsHelp = false;
            $helpDetails = '';
        } else {
            if ($locationCode === '' && $roomId <= 0) {
                return back()->withErrors(['location_code' => 'รหัสห้องไม่ถูกต้อง กรุณากรอกรหัส 3 หลักที่มีในแผนผัง (111–145)'])->withInput();
            }

            if ($locationCode !== '') {
                $resolved = $this->locations->resolveLocationCode($locationCode);
                $buildingId = $resolved ? $resolved['building_id'] : 1;
                $floorId = $resolved ? $resolved['floor_id'] : 1;
                $roomId = $resolved ? $resolved['room_id'] : 1;
            } else {
                $resolved = $this->locations->resolveRoomById($roomId);
                $buildingId = $resolved ? $resolved['building_id'] : (int) $request->input('building_id', 1);
                $floorId = $resolved ? $resolved['floor_id'] : (int) $request->input('floor_id', 1);
                $roomId = $resolved ? $resolved['room_id'] : max(1, $roomId);
            }

            if ($action === 'sos') {
                $status = 'needs_help';
                $needsHelp = true;
                $helpDetails = trim((string) $request->input('help_details', 'ต้องการความช่วยเหลือฉุกเฉิน (SOS)'));
            } else {
                $status = $postedStatus !== '' ? $postedStatus : 'in_selected_area';
                $needsHelp = false;
                $helpDetails = '';
            }

            if ($request->has('needs_help')) {
                $needsHelp = (bool) $request->input('needs_help');
                if ($postedStatus !== '') {
                    $status = $postedStatus;
                }
                if ($request->has('help_details')) {
                    $helpDetails = trim((string) $request->input('help_details', ''));
                }
            }
        }

        $fp = md5($incidentId . '|' . $status . '|' . ($roomId ?? 'OUT') . '|' . ($needsHelp ? 1 : 0) . '|' . $helpDetails . '|' . $locationNote);
        $now = time();
        $lastFp = session('_loc_last_fp');
        $lastTs = (int) session('_loc_last_ts', 0);

        if ($lastFp !== $fp || ($now - $lastTs) >= 3) {
            $this->locations->confirmLocation(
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
            session(['_loc_last_fp' => $fp, '_loc_last_ts' => $now]);
        }

        $msg = $needsHelp
            ? 'ส่งสัญญาณขอความช่วยเหลือ (SOS) ไปยังศูนย์ความปลอดภัยและหน่วยกู้ภัยแล้ว'
            : ($isOffCampus
                ? 'บันทึกสถานะอพยพออกนอกพื้นที่โรงเรียนแล้ว (ปลอดภัย)'
                : 'บันทึกการยืนยันว่าท่านปลอดภัยเรียบร้อยแล้ว');

        return back()->with('flash_success', $msg);
    }

    public function showStatus(Request $request): View
    {
        $activeIncident = $this->incidents->getActiveIncident();
        $userLoc = $activeIncident
            ? $this->locations->getUserLocationForIncident((int) $activeIncident['incident_id'], (int) $request->user()->user_id)
            : null;

        return view('status', [
            'activeIncident' => $activeIncident,
            'userLoc' => $userLoc,
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $activeIncident = $this->incidents->getActiveIncident();
        if (!$activeIncident) {
            return back()->withErrors(['status' => 'ไม่มีเหตุการณ์ฉุกเฉินที่กำลังดำเนินการ']);
        }

        $incidentId = (int) $activeIncident['incident_id'];
        $userId = (int) $request->user()->user_id;
        $currentLoc = $this->locations->getUserLocationForIncident($incidentId, $userId);
        $bId = $currentLoc && !empty($currentLoc['building_id']) ? (int) $currentLoc['building_id'] : 1;
        $fId = $currentLoc && !empty($currentLoc['floor_id']) ? (int) $currentLoc['floor_id'] : 1;
        $rId = $currentLoc && !empty($currentLoc['room_id']) ? (int) $currentLoc['room_id'] : 1;

        $action = (string) $request->input('action', '');
        if ($action === 'trigger_sos') {
            $helpDetails = trim((string) $request->input('sos_details', 'ขอความช่วยเหลือฉุกเฉินเร่งด่วน (SOS Triggered)'));
            $this->locations->confirmLocation($incidentId, $userId, $bId, $fId, $rId, 'needs_help', true, $helpDetails);

            return back()->with('flash_success', 'ส่งสัญญาณขอความช่วยเหลือ (SOS) ไปยังศูนย์ความปลอดภัยและหน่วยกู้ภัยแล้ว');
        }

        if ($action === 'mark_safe') {
            $this->locations->confirmLocation($incidentId, $userId, $bId, $fId, $rId, 'in_selected_area', false, 'ปลอดภัยแล้ว');

            return back()->with('flash_success', 'อัปเดตสถานะของท่านเป็น "ปลอดภัย" เรียบร้อยแล้ว');
        }

        return back()->withErrors(['status' => 'คำสั่งไม่ถูกต้อง']);
    }
}
