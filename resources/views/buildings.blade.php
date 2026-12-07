@extends('layouts.app', ['title' => 'จัดการอาคารและห้อง (Building Management)'])

@section('content')
<div id="building-mgmt-header" class="safety-card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h2 class="safety-page-title">จัดการข้อมูลอาคาร ชั้น และห้องเรียน (Building Management)</h2>
        <p style="margin: 0.25rem 0 0; color: #64748b; font-size: 0.88rem;">
            ข้อมูลอาคาร: <strong>{{ $building->building_name ?? 'อาคารเรียน 1' }}</strong>
            (รหัส: <span class="p-tag p-tag-secondary">{{ $building->code ?? 'BLD-1' }}</span>)
        </p>
    </div>
    <span class="p-tag p-tag-secondary"><i class="pi pi-building"></i> อาคารเรียน 1</span>
</div>

<section id="add-room-section" class="safety-card">
    <h3 style="margin: 0 0 1rem; font-size: 1.05rem; font-weight: 700;">เพิ่มหรืออัปเดตห้องตามแผนที่จำลอง (ห้อง 1–3)</h3>
    <form action="{{ route('buildings.rooms') }}" method="POST">
        @csrf
        <div class="safety-form-grid-2" style="margin-bottom: 0.75rem;">
            <div>
                <label for="floor_id" class="form-label">เลือกชั้นของอาคาร (ชั้น 1):</label>
                <select id="floor_id" name="floor_id" class="form-control">
                    @foreach ($floors as $f)
                        <option value="{{ $f->floor_id }}" data-floor-num="{{ $f->floor_number }}">{{ $f->floor_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="room_code" class="form-label">หมายเลขห้องตามแผนที่จำลอง (1–3):</label>
                <select id="room_code" name="room_code" class="form-control font-mono" required>
                    @foreach ($mapCatalog as $slot)
                        <option value="{{ $slot['room_code'] }}" data-floor-num="{{ $slot['floor_number'] }}">
                            {{ $slot['room_code'] }} — ชั้น {{ $slot['floor_number'] }} ห้อง {{ $slot['room_number'] }}{{ $slot['configured'] ? ' (' . $slot['room_name'] . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="room_name" class="form-label">ชื่อห้องหรือจุด:</label>
                <input type="text" id="room_name" name="room_name" class="form-control" required placeholder="ห้องเรียน ม.1/1">
            </div>
            <div>
                <label for="room_type" class="form-label">ประเภทพื้นที่:</label>
                <select id="room_type" name="room_type" class="form-control">
                    <option value="classroom">ห้องเรียน (Classroom)</option>
                    <option value="lab">ห้องปฏิบัติการ (Lab)</option>
                    <option value="office">ห้องพักครู / สำนักงาน (Office)</option>
                    <option value="corridor">โถงทางเดิน (Corridor)</option>
                    <option value="staircase">บันไดหนีไฟ (Staircase)</option>
                    <option value="exit">ทางออกฉุกเฉิน (Emergency Exit)</option>
                    <option value="assembly_point">จุดรวมพล (Assembly Point)</option>
                </select>
            </div>
        </div>
        <div style="display: flex; gap: 1.5rem; margin: 0.75rem 0 1.25rem; flex-wrap: wrap;">
            <label><input type="checkbox" name="is_exit" value="1"> เป็นทางออกฉุกเฉิน (Emergency Exit)</label>
            <label><input type="checkbox" name="is_assembly" value="1"> เป็นจุดรวมพลปลอดภัย (Assembly Point)</label>
        </div>
        <button type="submit" class="btn btn-primary"><i class="pi pi-check"></i><span>บันทึกข้อมูลห้องตามแผนที่</span></button>
    </form>
</section>

<section id="location-consistency-section" class="safety-card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <h3 style="margin: 0; font-size: 1.05rem;">การตรวจสอบความสอดคล้องกับแผนที่จำลอง</h3>
        <span class="p-tag {{ empty($locationAudit['invalid_incidents']) ? 'p-tag-success' : 'p-tag-warning' }}">
            รายงานที่สอดคล้อง: {{ $locationAudit['valid_incidents'] }} / {{ $locationAudit['total_incidents'] }} รายการ
        </span>
    </div>
</section>

<section id="rooms-table-section" class="safety-card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
        <h3 style="margin: 0; font-size: 1.05rem;">โครงสร้างห้องตามแผนที่จำลอง อาคาร 1 ({{ count($mapCatalog) }} พื้นที่)</h3>
        <span id="telemetry-live-status" class="p-tag p-tag-secondary" style="font-size: 0.78rem;">DHT11: กำลังเชื่อมต่อ...</span>
    </div>
    <div class="table-responsive">
        <table class="tp-table" id="rooms-table">
            <thead><tr><th>รหัส</th><th>ชั้น</th><th>ห้อง</th><th>ชื่อห้อง</th><th>ประเภท</th><th>คุณลักษณะ</th><th>อุณหภูมิ / ความชื้น (DHT11)</th><th>สถานะเซนเซอร์ (IoT)</th></tr></thead>
            <tbody>
                @foreach ($mapCatalog as $rm)
                    @php
                        $rid = (int) ($rm['room_id'] ?? 0);
                        $sInfo = ($rid > 0 && isset($sensorStatuses[(string) $rid])) ? $sensorStatuses[(string) $rid] : null;
                        $sState = $sInfo ? (string) $sInfo['device_status'] : 'online';
                    @endphp
                    <tr>
                        <td><code>{{ $rm['room_code'] }}</code></td>
                        <td>ชั้น {{ $rm['floor_number'] }}</td>
                        <td>ห้อง {{ $rm['room_number'] }}</td>
                        <td>{{ $rm['room_name'] }}</td>
                        <td>{{ $rm['room_type'] }}</td>
                        <td>
                            @if ($rm['is_exit']) <span class="p-tag p-tag-success">ทางออก</span> @endif
                            @if ($rm['is_assembly_point']) <span class="p-tag p-tag-info">จุดรวมพล</span> @endif
                            @if (!$rm['is_exit'] && !$rm['is_assembly_point']) - @endif
                        </td>
                        <td data-telemetry-room="{{ $rm['room_code'] }}">
                            <span class="p-tag p-tag-secondary" style="font-size: 0.78rem;">รอข้อมูล (A{{ max(0, ((int) $rm['room_code']) - 1) }})</span>
                        </td>
                        <td>
                            <span class="p-tag {{ $sState === 'online' ? 'p-tag-success' : 'p-tag-secondary' }}">{{ strtoupper($sState) }}</span>
                            @if ($rid > 0)
                                <form action="{{ route('buildings.sensors') }}" method="POST" style="display: inline-block; margin-left: 0.35rem;">
                                    @csrf
                                    <input type="hidden" name="room_id" value="{{ $rid }}">
                                    <input type="hidden" name="device_status" value="{{ $sState === 'online' ? 'fault' : 'online' }}">
                                    <button type="submit" class="btn btn-outline" style="padding: 2px 8px; font-size: 0.72rem; min-height: 26px;">
                                        {{ $sState === 'online' ? 'แจ้งขัดข้อง' : 'รีเซ็ตปกติ' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const endpoint = @json(route('api.hardware.status'));
    const statusBadge = document.getElementById('telemetry-live-status');

    function renderRoomTelemetry(roomCode, t) {
        const cell = document.querySelector(`[data-telemetry-room="${roomCode}"]`);
        if (!cell) return;
        const key = (t && t.sensor_key) ? t.sensor_key : `A${Math.max(0, Number(roomCode) - 1)}`;
        if (!t || t.status === 'offline' || (t.temperature_c === null && t.humidity_pct === null && t.status !== 'err')) {
            cell.innerHTML = `<span class="p-tag p-tag-secondary" style="font-size: 0.78rem;">${key}: ออฟไลน์</span>`;
            return;
        }
        if (t.status === 'err' || (t.temperature_c === null && t.humidity_pct === null)) {
            cell.innerHTML = `<span class="p-tag p-tag-warning" style="font-size: 0.78rem;">${key}: ERR / ขัดข้อง</span>`;
            return;
        }
        const tempStr = t.temperature_c !== null ? `${Number(t.temperature_c).toFixed(1)}°C` : '--';
        const humStr = t.humidity_pct !== null ? `${Number(t.humidity_pct).toFixed(0)}%` : '--';
        const tempTagClass = (t.temperature_c !== null && Number(t.temperature_c) >= 45) ? 'p-tag-danger' : 'p-tag-info';
        cell.innerHTML = `<span class="p-tag ${tempTagClass}" style="font-size: 0.78rem; margin-right: 4px;">${tempStr}</span>`
            + `<span class="p-tag p-tag-secondary" style="font-size: 0.78rem;">RH ${humStr}</span>`;
    }

    async function pollTelemetry() {
        try {
            const res = await fetch(endpoint, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            const rooms = Array.isArray(data.rooms) ? data.rooms : [];
            rooms.forEach((rm) => renderRoomTelemetry(String(rm.room_code), rm.telemetry || null));
            if (statusBadge) {
                const updatedAt = data.telemetry && data.telemetry.updated_at ? new Date(data.telemetry.updated_at).toLocaleTimeString('th-TH') : null;
                statusBadge.className = updatedAt ? 'p-tag p-tag-success' : 'p-tag p-tag-secondary';
                statusBadge.textContent = updatedAt ? `DHT11 Live • ${updatedAt}` : 'DHT11: รอสัญญาณจาก Bridge';
            }
        } catch (err) {
            if (statusBadge) {
                statusBadge.className = 'p-tag p-tag-warning';
                statusBadge.textContent = 'DHT11: ไม่สามารถเชื่อมต่อ API';
            }
        }
    }

    pollTelemetry();
    setInterval(pollTelemetry, 1500);
})();
</script>
@endpush
