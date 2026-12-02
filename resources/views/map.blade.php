@extends('layouts.app', ['title' => 'แผนผังฉุกเฉิน (Emergency Map)'])

@section('content')
<div id="map-header" class="safety-card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h2 class="safety-page-title">แผนผังอาคารเรียนและเส้นทางหนีภัย</h2>
        <p style="margin: 0.2rem 0 0; color: #64748b; font-size: 0.85rem;">ผังโรงเรียน (มุมมองด้านบน) และมุมมองด้านหน้าอาคารเรียน 1 • รหัสตำแหน่ง 3 หลัก</p>
    </div>
    <div id="map-live-route-badge" style="font-size: 0.82rem; color: #475569;">
        <span class="p-tag p-tag-secondary"><i class="pi pi-sync" style="margin-right: 4px;"></i> กำลังเชื่อมโยงข้อมูลความเสี่ยง...</span>
    </div>
</div>

<div class="safety-split-layout" style="margin-bottom: 1.5rem;">
    <section id="map-diagram-section" class="safety-card" style="padding: 1.25rem; margin-bottom: 0;">
        <x-location-picker
            id="main-map"
            input-id="map_location_code"
            input-name="location_code"
            :value="$locationCode"
            :required="false"
            :initial-view="$initialView"
            :is-main-map="true"
            :collapsible="false"
            :start-open="true"
        />
        <div id="map-safe-route-box" aria-live="polite" style="display: none; margin-top: 1rem; text-align: left; padding: 0.85rem 1rem; border-radius: 8px; background: #ecfdf5; border: 1px solid #a7f3d0; font-size: 0.86rem; color: #065f46;"></div>
    </section>

    <aside class="safety-sticky-panel" style="display: flex; flex-direction: column; gap: 1rem;">
        <section id="selected-location-card" aria-live="polite" class="safety-card" style="text-align: center; padding: 1.25rem; margin-bottom: 0; border-color: #a7f3d0; background: #fcfffd;">
            <div style="font-size: 0.85rem; font-weight: 600; color: #047857; margin-bottom: 0.35rem;">รหัสตำแหน่งที่เลือก (Location Code)</div>
            <div id="location-code-display" class="font-mono" style="font-size: clamp(2.5rem, 5vw, 3.5rem); font-weight: 700; color: #00a86b; line-height: 1.1; letter-spacing: 0.08em; margin-bottom: 0.65rem;">
                {{ $locationCode }}
            </div>
            <div style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.4rem 0.85rem; border-radius: 9999px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.86rem; font-weight: 600; margin-bottom: 1rem;">
                <span>อาคาร <span id="lbl-building">{{ $selectedBuilding }}</span></span><span>•</span>
                <span>ชั้น <span id="lbl-floor">{{ $selectedFloor }}</span></span><span>•</span>
                <span>ห้อง <span id="lbl-room">{{ $selectedRoom }}</span></span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                <a id="btn-map-confirm-here" href="{{ route('confirm-location', ['loc' => $locationCode]) }}" class="btn btn-primary" style="width: 100%;">
                    <i class="pi pi-check-circle"></i><span>ยืนยันว่าฉันอยู่ห้องนี้</span>
                </a>
                @if (auth()->user()->hasRole(['staff', 'admin', 'super_admin']))
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.4rem; margin-top: 0.25rem;">
                        <button type="button" id="btn-report-sensor-fault" onclick="setSelectedRoomSensorStatus('fault')" class="btn btn-outline" style="font-size: 0.78rem; padding: 0.45rem 0.5rem; border-color: #64748b; color: #334155;">
                            <i class="pi pi-wrench"></i><span>แจ้งเซนเซอร์เสีย</span>
                        </button>
                        <button type="button" id="btn-reset-sensor-online" onclick="setSelectedRoomSensorStatus('online')" class="btn btn-outline" style="font-size: 0.78rem; padding: 0.45rem 0.5rem; border-color: #10b981; color: #047857;">
                            <i class="pi pi-refresh"></i><span>รีเซ็ตปกติ</span>
                        </button>
                    </div>
                    <div id="sensor-action-feedback" style="font-size: 0.78rem; color: #475569; min-height: 1.1em;"></div>
                @endif
            </div>
        </section>

        <section id="map-legend" class="safety-card" style="padding: 1rem 1.25rem; margin-bottom: 0;">
            <div style="font-weight: 700; color: #0f172a; font-size: 0.92rem; margin-bottom: 0.65rem; display: flex; align-items: center; gap: 0.4rem;">
                <i class="pi pi-info-circle" style="color: #00a86b;"></i><span>คำอธิบายแผนผัง (Map Legend)</span>
            </div>
            <div style="display: grid; grid-template-columns: 1fr; gap: 0.5rem; font-size: 0.84rem; color: #334155;">
                <div style="display: flex; align-items: center; gap: 0.55rem;"><span style="display: inline-block; width: 15px; height: 15px; background: #dcfce7; border: 2px solid #00a86b; border-radius: 4px;"></span><span><b>ตำแหน่งที่เลือก (Selected)</b></span></div>
                <div style="display: flex; align-items: center; gap: 0.55rem;"><span style="display: inline-block; width: 15px; height: 15px; background: #fee2e2; border: 2px solid #ef4444; border-radius: 4px;"></span><span><b>พื้นที่เสี่ยง/แจ้งเหตุ (Danger)</b></span></div>
                <div style="display: flex; align-items: center; gap: 0.55rem;"><span style="display: inline-block; width: 15px; height: 15px; background: #fef3c7; border: 2px solid #f59e0b; border-radius: 4px;"></span><span><b>เฝ้าระวัง (Warning)</b></span></div>
                <div style="display: flex; align-items: center; gap: 0.55rem;"><span style="display: inline-block; width: 15px; height: 15px; background: #f1f5f9; border: 2px dashed #64748b; border-radius: 4px;"></span><span><b>จุดอับสัญญาณ (Sensor Offline / Fault)</b></span></div>
                <div style="display: flex; align-items: center; gap: 0.55rem;"><span style="display: inline-block; width: 15px; height: 15px; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 4px;"></span><span><b>ปกติ (Normal)</b></span></div>
            </div>
        </section>
    </aside>
</div>
@endsection

@push('scripts')
<script>
var currentBuilding = {{ $selectedBuilding }};
var currentFloor = {{ $selectedFloor }};
var currentRoom = {{ $selectedRoom }};
var confirmBaseUrl = @json(route('confirm-location'));
var mapBaseUrl = @json(route('map'));
var sensorApiUrl = @json(route('api.sensor'));
var mapCsrfToken = @json(csrf_token());

function updateRouteGuidance(floorNum) {
    var cache = window.__safetyFloorDataCache || {};
    var data = cache[floorNum];
    var badge = document.getElementById('map-live-route-badge');
    var routeBox = document.getElementById('map-safe-route-box');
    var safePath = (data && data.safe_path) ? data.safe_path : [];

    if (badge) {
        if (safePath.length > 0) {
            badge.innerHTML = '<span class="p-tag p-tag-success"><i class="pi pi-directions" style="margin-right: 4px;"></i> เส้นทางอพยพพร้อมใช้งาน (' + safePath.length + ' จุด)</span>';
        } else if (data) {
            badge.innerHTML = '<span class="p-tag p-tag-secondary"><i class="pi pi-check" style="color: #00a86b; margin-right: 4px;"></i> เชื่อมต่อแผนผังครบ 4 ชั้นแล้ว (' + (data.engine || 'rust') + ')</span>';
        }
    }
    if (routeBox) {
        if (safePath.length > 0) {
            routeBox.style.display = 'block';
            routeBox.innerHTML = '<b><i class="pi pi-directions"></i> เส้นทางหนีภัยแนะนำ (Dijkstra Safe Path):</b> ' + safePath.join(' → ') + (data.path_distance ? ' <span class="font-mono">(ระยะทาง ~' + data.path_distance + ' ม.)</span>' : '');
        } else {
            routeBox.style.display = 'none';
        }
    }
}

function updateSelectedPanel(b, f, r) {
    currentBuilding = Number(b) || 1;
    currentFloor = Number(f) || 1;
    currentRoom = Number(r) || 1;
    var code = String(currentBuilding) + String(currentFloor) + String(currentRoom);

    document.getElementById('location-code-display').textContent = code;
    document.getElementById('lbl-building').textContent = String(currentBuilding);
    document.getElementById('lbl-floor').textContent = String(currentFloor);
    document.getElementById('lbl-room').textContent = String(currentRoom);
    document.getElementById('btn-map-confirm-here').href = confirmBaseUrl + '?loc=' + encodeURIComponent(code);

    if (window.history && window.history.replaceState) {
        window.history.replaceState(null, '', mapBaseUrl + '?loc=' + encodeURIComponent(code));
    }
    updateRouteGuidance(currentFloor);
}

document.addEventListener('safety:room-picked', function(e) {
    if (e.detail) updateSelectedPanel(e.detail.building, e.detail.floor, e.detail.room);
});
document.addEventListener('safety:map-data-loaded', function() { updateRouteGuidance(currentFloor); });
document.addEventListener('safety:map-data-error', function() {
    var badge = document.getElementById('map-live-route-badge');
    if (badge) badge.innerHTML = '<span class="p-tag p-tag-secondary">โหมดออฟไลน์</span>';
});

function setSelectedRoomSensorStatus(targetStatus) {
    var code = String(currentBuilding) + String(currentFloor) + String(currentRoom);
    var fb = document.getElementById('sensor-action-feedback');
    if (fb) fb.textContent = 'กำลังอัปเดตสถานะเซนเซอร์ห้อง ' + code + '...';
    fetch(sensorApiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': mapCsrfToken },
        body: JSON.stringify({
            action: 'set_sensor_status',
            csrf_token: mapCsrfToken,
            room_code: code,
            device_status: targetStatus,
            fault_note: targetStatus === 'fault' ? 'แจ้งเซนเซอร์ขัดข้องจากหน้าแผนผัง' : ''
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res && res.status === 'success') window.location.reload();
        else if (fb) fb.textContent = (res && res.message) ? res.message : 'ไม่สามารถอัปเดตสถานะเซนเซอร์ได้';
    })
    .catch(function() { if (fb) fb.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ'; });
}
</script>
@endpush
@endsection
