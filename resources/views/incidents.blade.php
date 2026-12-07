@extends('layouts.app', ['title' => 'จัดการเหตุฉุกเฉิน'])

@section('content')
<div class="safety-card" id="incident-mgmt-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <h2 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a;">จัดการและประกาศเหตุฉุกเฉิน</h2>
        <p style="margin: 0.2rem 0 0; color: #64748b; font-size: 0.85rem;">Emergency Dispatch & Incident Lifecycle Control</p>
    </div>
    <span class="p-tag p-tag-secondary">ผู้ดูแลระบบ</span>
</div>

@if ($activeIncident)
    <section class="safety-card" id="current-active-incident" style="background: #fffdfd; border: 1px solid #fecaca; border-left: 5px solid #ef4444; margin-bottom: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
            <div style="flex: 1 1 450px;">
                <span class="p-tag p-tag-danger">กำลังดำเนินการ (ACTIVE)</span>
                <h3 style="margin: 0.35rem 0; color: #991b1b;">{{ \App\Services\IncidentDataflowService::getTypeThaiName($activeIncident['incident_type']) }} ({{ $activeIncident['incident_code'] }})</h3>
                <div style="font-size: 0.88rem; color: #334155;">จุดเกิดเหตุ: <b>{{ $activeIncident['building_name'] }} ชั้น {{ $activeIncident['floor_number'] }}</b> ({{ $activeIncident['room_name'] ?? 'พื้นที่ทั่วไป' }})</div>
                @if (!empty($activeIncident['description']))
                    <div style="margin-top: 0.4rem; font-size: 0.85rem; color: #7f1d1d;"><b>คำสั่งการ:</b> {{ $activeIncident['description'] }}</div>
                @endif
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.45rem; min-width: 180px;">
                <form action="{{ route('incidents.status') }}" method="POST">
                    @csrf
                    <input type="hidden" name="incident_id" value="{{ $activeIncident['incident_id'] }}">
                    <input type="hidden" name="status" value="resolved">
                    <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="pi pi-check-circle"></i><span>ยุติเหตุการณ์ (Resolved)</span></button>
                </form>
                <form action="{{ route('incidents.status') }}" method="POST">
                    @csrf
                    <input type="hidden" name="incident_id" value="{{ $activeIncident['incident_id'] }}">
                    <input type="hidden" name="status" value="contained">
                    <button type="submit" class="btn btn-outline" style="width: 100%;"><i class="pi pi-lock"></i><span>ควบคุมสถานการณ์ได้แล้ว</span></button>
                </form>
            </div>
        </div>
    </section>
@endif

<section class="safety-card" id="announce-incident-section" style="margin-bottom: 1.25rem;">
    <h3 style="margin: 0 0 0.85rem 0; font-size: 1.05rem; font-weight: 700; color: #1e293b;"><i class="pi pi-volume-up" style="color: #ef4444;"></i> ประกาศเหตุฉุกเฉินใหม่</h3>
    <form action="{{ route('incidents.store') }}" method="POST" onsubmit="return confirm('ยืนยันประกาศเหตุฉุกเฉินและส่งสัญญาณเตือนภัยไปยังผู้ใช้งานทุกคนในสถานศึกษาหรือไม่?');">
        @csrf
        <div class="safety-form-grid-2" style="margin-bottom: 0.85rem;">
            <div>
                <label for="incident_type" class="form-label">ประเภทเหตุการณ์:</label>
                <select id="incident_type" name="incident_type" class="form-control">
                    <option value="fire">อัคคีภัย / ไฟไหม้ (Fire)</option>
                    <option value="threat">บุคคลภายนอกคุกคาม (Active Threat)</option>
                    <option value="general_emergency">เหตุฉุกเฉินอื่น ๆ (General)</option>
                </select>
            </div>
            <div>
                <label for="severity" class="form-label">ระดับความเร่งด่วน:</label>
                <select id="severity" name="severity" class="form-control">
                    <option value="emergency">ฉุกเฉินสูงสุด (Emergency - อพยพทันที)</option>
                    <option value="urgent" selected>เร่งด่วน (Urgent - ปฏิบัติตามคำสั่งการ)</option>
                    <option value="alert">แจ้งเตือนเฝ้าระวัง (Alert)</option>
                </select>
            </div>
        </div>
        <div style="margin-bottom: 0.85rem;">
            <label for="location_code" class="form-label">จุดเกิดเหตุ (หมายเลขห้อง 1–3) <span style="color: #ef4444;">*</span></label>
            <input type="text" id="location_code" name="location_code" class="form-control font-mono" required maxlength="1" pattern="[1-3]" inputmode="numeric" placeholder="เช่น 1">
        </div>
        <div style="margin-bottom: 1.25rem;">
            <label for="description" class="form-label">คำสั่งการและข้อความแจ้งเตือน:</label>
            <textarea id="description" name="description" class="form-control" rows="2" required placeholder="ระบุคำสั่งการ เช่น ให้อพยพทางบันไดหนีไฟทันที"></textarea>
        </div>
        <button type="submit" class="btn btn-danger" style="width: 100%;"><i class="pi pi-volume-up"></i><span>ประกาศเหตุฉุกเฉินและส่งสัญญาณเตือนภัยทันที</span></button>
    </form>
</section>

<section class="safety-card" id="incident-triage-section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem; flex-wrap: wrap; gap: 0.5rem;">
        <h3 style="margin: 0; font-size: 1rem; font-weight: 700;">ตรวจสอบและจัดการรายงานเหตุการณ์ ({{ count($incidents) }} รายการ)</h3>
        <div class="safety-segmented" id="incidentStatusFilter">
            <button type="button" class="active" onclick="filterIncidents('all', this)">ทั้งหมด</button>
            <button type="button" onclick="filterIncidents('active', this)">Active</button>
            <button type="button" onclick="filterIncidents('contained', this)">Contained</button>
            <button type="button" onclick="filterIncidents('resolved', this)">Resolved</button>
        </div>
    </div>

    <div class="safety-triage-list" id="incident-cards-list">
        @forelse ($incidents as $idx => $inc)
            <div class="safety-triage-card {{ $inc['status'] === 'active' ? 'is-active' : '' }}" data-inc-status="{{ $inc['status'] }}">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <b>#{{ $idx + 1 }} {{ $inc['incident_code'] }}</b>
                    <span class="p-tag {{ $inc['status'] === 'active' ? 'p-tag-danger' : 'p-tag-secondary' }}">{{ $inc['status'] }}</span>
                </div>
                <div style="font-size: 0.84rem; color: #334155; margin: 0.4rem 0;">
                    <div><b>ประเภท:</b> {{ \App\Services\IncidentDataflowService::getTypeThaiName($inc['incident_type']) }}</div>
                    <div><b>สถานที่:</b> {{ $inc['building_name'] }} ชั้น {{ $inc['floor_number'] }} @if (!empty($inc['room_code']))(ห้อง {{ $inc['room_code'] }})@elseif (!empty($inc['specific_location']))({{ $inc['specific_location'] }})@endif</div>
                    <div><b>เวลา:</b> {{ $inc['announced_at'] }}</div>
                    @if (!empty($inc['description']))<div>{{ $inc['description'] }}</div>@endif
                </div>
                <div class="safety-triage-actions">
                    <form action="{{ route('incidents.status') }}" method="POST" style="margin: 0;">@csrf<input type="hidden" name="incident_id" value="{{ $inc['incident_id'] }}"><input type="hidden" name="status" value="resolved"><button type="submit" class="safety-triage-btn dismiss">ยุติเหตุ</button></form>
                    <form action="{{ route('incidents.status') }}" method="POST" style="margin: 0;">@csrf<input type="hidden" name="incident_id" value="{{ $inc['incident_id'] }}"><input type="hidden" name="status" value="contained"><button type="submit" class="safety-triage-btn verify">ควบคุมแล้ว</button></form>
                </div>
            </div>
        @empty
            <div style="text-align: center; padding: 1.5rem; color: #64748b;">ยังไม่มีรายงานเหตุการณ์ในระบบ</div>
        @endforelse
    </div>
</section>
@endsection

@push('scripts')
<script>
function filterIncidents(status, btn) {
    document.querySelectorAll('#incidentStatusFilter button').forEach(function(b) { b.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#incident-cards-list [data-inc-status]').forEach(function(card) {
        card.style.display = (status === 'all' || card.getAttribute('data-inc-status') === status) ? 'flex' : 'none';
    });
}
</script>
@endpush
