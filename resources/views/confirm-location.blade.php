@extends('layouts.app', ['title' => 'ยืนยันตำแหน่งความปลอดภัย'])

@section('content')
<div class="safety-card" id="confirm-location-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <h2 class="safety-page-title">ยืนยันตำแหน่งและความปลอดภัย</h2>
        <p style="margin: 0.2rem 0 0; color: #64748b; font-size: 0.85rem;">Emergency Location & Safety Status Check-in / SOS</p>
    </div>
    <a href="{{ route('map') }}" class="btn btn-outline" style="min-height: 36px; padding: 0.4rem 0.85rem; font-size: 0.85rem;">
        <i class="pi pi-map"></i><span>ดูแผนผังหนีภัย</span>
    </a>
</div>

@if (!$activeIncident)
    <div class="safety-card" style="text-align: center; padding: 3rem 1.5rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
        <div style="width: 52px; height: 52px; border-radius: 50%; background: #f8fafc; border: 1px solid #e2e8f0; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.85rem; color: #00a86b;">
            <i class="pi pi-shield" style="font-size: 1.4rem;"></i>
        </div>
        <h3 style="margin: 0 0 0.35rem; font-size: 1.1rem; font-weight: 600; color: #1e293b;">ขณะนี้ไม่มีเหตุการณ์ฉุกเฉิน</h3>
        <p style="margin: 0 auto; color: #64748b; font-size: 0.88rem; max-width: 420px; line-height: 1.5;">ระบบเปิดรับการยืนยันตำแหน่งเฉพาะช่วงซ้อมอพยพหรือเมื่อมีประกาศเหตุฉุกเฉินจริง</p>
    </div>
@else
    @if ($userLoc)
        <section class="safety-card" style="background: #f8fafc; border-radius: 10px; padding: 0.85rem 1.15rem; margin-bottom: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div style="font-size: 0.88rem; color: #334155;">
                    @if (($userLoc['status'] ?? '') === 'evacuated_off_campus')
                        ตำแหน่งล่าสุด: <b>อพยพออกนอกพื้นที่โรงเรียนแล้ว (OUTSIDE)</b>
                        @if (!empty($userLoc['location_note']))
                            <span style="color: #64748b;">({{ $userLoc['location_note'] }})</span>
                        @endif
                    @else
                        ตำแหน่งล่าสุด: <b>{{ $userLoc['building_name'] ?? '' }} - {{ $userLoc['room_name'] ?? '' }}</b>
                    @endif
                </div>
                <div>
                    @if ($userLoc['needs_help'])
                        <span class="p-tag p-tag-danger" style="font-size: 0.75rem; font-weight: 700;"><i class="pi pi-exclamation-triangle"></i> ขอความช่วยเหลือ (SOS)</span>
                    @elseif (($userLoc['status'] ?? '') === 'evacuated_off_campus')
                        <span style="font-size: 0.85rem; font-weight: 600; color: #0284c7;">อพยพออกนอกพื้นที่แล้ว (ปลอดภัย)</span>
                    @else
                        <span class="p-tag p-tag-success" style="font-size: 0.75rem; font-weight: 600;"><i class="pi pi-check"></i> ปลอดภัยแล้ว</span>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <div class="safety-split-layout">
        <section class="safety-card" id="location-form-section" style="margin-bottom: 0;">
            <h3 style="margin: 0 0 0.85rem 0; font-size: 1.05rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 0.4rem;">
                <i class="pi pi-map-marker" style="color: #00a86b;"></i><span>เลือกตำแหน่งและระบุสถานะ</span>
            </h3>

            <form action="{{ route('confirm-location.post') }}" method="POST" id="confirm-location-form" novalidate>
                @csrf
                <input type="hidden" id="off_campus_lat" name="latitude" value="{{ old('latitude', $userLoc['latitude'] ?? '') }}">
                <input type="hidden" id="off_campus_lon" name="longitude" value="{{ old('longitude', $userLoc['longitude'] ?? '') }}">

                <div style="margin-bottom: 1.1rem;">
                    <x-location-picker
                        id="confirm-location-picker"
                        input-id="confirm_location_code"
                        input-name="location_code"
                        error-id="confirm_location_code_error"
                        hint-id="confirm_location_code_hint"
                        :value="old('location_code', $prefillCode)"
                        :required="true"
                        label="รหัสห้อง 3 หลัก (Room Code 111–145)"
                        placeholder="เช่น 123"
                        :collapsible="false"
                        :start-open="true"
                    />
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <label for="help_details" style="display: block; font-weight: 500; margin-bottom: 0.35rem; color: #64748b; font-size: 0.85rem;">
                        ระบุอาการบาดเจ็บหรืออุปสรรค (เฉพาะกรณีขอความช่วยเหลือ SOS):
                    </label>
                    <input type="text" id="help_details" name="help_details" class="form-control" value="{{ old('help_details', $userLoc['help_details'] ?? '') }}" placeholder="เช่น บาดเจ็บที่ข้อเท้า, ประตูล็อค, มีควันหนาแน่น">
                </div>

                <div style="margin-bottom: 1.1rem; padding: 0.85rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                    <label for="location_note" style="display: block; font-weight: 600; margin-bottom: 0.35rem; color: #334155; font-size: 0.85rem;">
                        กรณีอพยพออกนอกพื้นที่โรงเรียนแล้ว (ไม่ต้องกรอกรหัสห้อง):
                    </label>
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                        <input type="text" id="location_note" name="location_note" class="form-control" style="flex: 1 1 220px;" value="{{ old('location_note', $userLoc['location_note'] ?? '') }}" placeholder="เช่น อยู่ที่บ้าน, ร้านค้าฝั่งตรงข้ามโรงเรียน (ไม่บังคับ)">
                        <button type="button" id="btn-capture-gps" class="btn btn-outline" style="padding: 0.5rem 0.8rem; font-size: 0.82rem; border-radius: 8px;" onclick="captureOffCampusGps()">
                            <i class="pi pi-compass"></i><span>แนบพิกัด GPS</span>
                        </button>
                    </div>
                    <div id="gps-status-hint" style="font-size: 0.76rem; color: #64748b; margin-top: 0.3rem;"></div>
                </div>

                <div class="safety-form-grid-2" style="margin-bottom: 0.75rem;">
                    <button type="submit" name="submit_action" value="safe" class="btn btn-primary" style="padding: 0.8rem 1rem; font-size: 0.95rem; border-radius: 8px;">
                        <i class="pi pi-check-circle"></i><span>ฉันปลอดภัยแล้ว</span>
                    </button>
                    <button type="submit" name="submit_action" value="sos" class="btn btn-danger" style="padding: 0.8rem 1rem; font-size: 0.95rem; border-radius: 8px;">
                        <i class="pi pi-exclamation-triangle"></i><span>ขอความช่วยเหลือ (SOS)</span>
                    </button>
                </div>

                <button type="submit" name="submit_action" value="evacuated_off_campus" class="btn btn-outline" style="width: 100%; padding: 0.75rem 1rem; font-size: 0.92rem; border-radius: 8px; font-weight: 600; border-color: #0284c7; color: #0369a1; background: #f0f9ff;">
                    <i class="pi pi-external-link"></i><span>อพยพออกนอกพื้นที่โรงเรียนแล้ว (ปลอดภัย)</span>
                </button>
            </form>
        </section>

        <aside class="safety-sticky-panel safety-card" style="margin-bottom: 0; background: #fffdfd; border-color: #fecaca;">
            <h4 style="margin: 0 0 0.5rem; font-size: 0.95rem; font-weight: 700; color: #991b1b; display: flex; align-items: center; gap: 0.4rem;">
                <i class="pi pi-shield"></i><span>แนวทางปฏิบัติขณะเกิดเหตุ</span>
            </h4>
            <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.84rem; color: #475569; line-height: 1.65;">
                <li><b>รหัส 3 หลัก:</b> หลักแรก = อาคาร (1), หลักสอง = ชั้น (1–4), หลักสาม = ห้อง (1–5)</li>
                <li><b>ปลอดภัย:</b> กด "ฉันปลอดภัยแล้ว" เมื่อถึงจุดรวมพลหรือพื้นที่ปลอดภัย</li>
                <li><b>ติดค้าง/บาดเจ็บ:</b> ระบุอาการและกด "ขอความช่วยเหลือ (SOS)" ทันที</li>
            </ul>
        </aside>
    </div>
@endif
@endsection

@push('scripts')
<script>
function captureOffCampusGps() {
    var hint = document.getElementById('gps-status-hint');
    if (!navigator.geolocation) { hint.textContent = 'เบราว์เซอร์ไม่รองรับการดึงพิกัด GPS'; return; }
    hint.textContent = 'กำลังดึงพิกัด GPS...';
    navigator.geolocation.getCurrentPosition(function(pos) {
        document.getElementById('off_campus_lat').value = pos.coords.latitude.toFixed(6);
        document.getElementById('off_campus_lon').value = pos.coords.longitude.toFixed(6);
        hint.textContent = 'บันทึกพิกัดแล้ว: ' + pos.coords.latitude.toFixed(5) + ', ' + pos.coords.longitude.toFixed(5);
    }, function() { hint.textContent = 'ไม่สามารถดึงพิกัดได้'; }, { timeout: 6000 });
}
(function() {
    var form = document.getElementById('confirm-location-form');
    if (!form) return;
    var clickedAction = '';
    form.querySelectorAll('button[type="submit"]').forEach(function(btn) {
        btn.addEventListener('click', function() { clickedAction = btn.value || ''; });
    });
    form.addEventListener('submit', function(e) {
        if (clickedAction !== 'evacuated_off_campus' && typeof validateSafetyRoomCodeInput === 'function') {
            if (!validateSafetyRoomCodeInput('confirm_location_code', 'confirm_location_code_error')) e.preventDefault();
        }
    });
})();
</script>
@endpush
