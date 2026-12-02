@extends('layouts.app', ['title' => 'สถานะและขอความช่วยเหลือ'])

@section('content')
<div class="safety-card" id="sos-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <h2 class="safety-page-title">สถานะความปลอดภัยและขอความช่วยเหลือ</h2>
        <p style="margin: 0.2rem 0 0; color: #64748b; font-size: 0.85rem;">SOS Emergency Assistance & Safety Check-in</p>
    </div>
    <a href="{{ route('confirm-location') }}" class="btn btn-outline" style="min-height: 36px; padding: 0.4rem 0.85rem; font-size: 0.85rem;">
        <i class="pi pi-map-marker"></i><span>ระบุตำแหน่งห้อง (Check-in)</span>
    </a>
</div>

@if ($activeIncident)
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 1rem; align-items: start;">
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <section class="safety-card" style="border: 1px solid #fecaca; background: #fffdfd; margin: 0;">
                <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <span class="p-tag p-tag-danger" style="font-size: 0.72rem; padding: 2px 6px; font-weight: 700;">ฉุกเฉินระดับ: {{ $activeIncident['severity'] }}</span>
                    <strong style="color: #991b1b; font-size: 1.05rem;">{{ \App\Services\IncidentDataflowService::getTypeThaiName($activeIncident['incident_type']) }}</strong>
                </div>
                <div style="font-size: 0.88rem; color: #475569; line-height: 1.55;">
                    จุดเกิดเหตุ: <b>{{ $activeIncident['building_name'] }} ชั้น {{ $activeIncident['floor_number'] }}</b> ({{ $activeIncident['room_name'] ?? 'พื้นที่ทั่วไป' }})
                    @if (!empty($activeIncident['description']))
                        <div style="margin-top: 0.5rem; color: #991b1b; font-weight: 500;"><i class="pi pi-info-circle"></i> {{ $activeIncident['description'] }}</div>
                    @endif
                </div>
            </section>

            <section class="safety-card" style="margin: 0; background: #f8fafc;" aria-live="polite">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.65rem;">
                    <div style="font-size: 0.9rem; color: #334155; display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem;">
                        <span>สถานะของคุณ:</span>
                        @if ($userLoc && !empty($userLoc['needs_help']))
                            <span class="p-tag p-tag-danger" style="font-size: 0.78rem; font-weight: 700;">กำลังรอความช่วยเหลือ (SOS)</span>
                        @elseif ($userLoc)
                            <span class="p-tag p-tag-success" style="font-size: 0.78rem; font-weight: 600;">ปลอดภัยแล้ว</span>
                        @else
                            <span class="p-tag p-tag-secondary" style="font-size: 0.78rem;">ยังไม่ได้บันทึกตำแหน่ง</span>
                        @endif
                        @if ($userLoc && !empty($userLoc['room_name']))
                            <span class="p-tag p-tag-secondary font-mono" style="font-size: 0.76rem;">{{ $userLoc['room_name'] }}</span>
                        @endif
                    </div>
                    <a href="{{ route('confirm-location') }}" class="btn btn-outline" style="min-height: 36px; padding: 0.35rem 0.75rem; font-size: 0.82rem;">เปลี่ยนห้อง / ระบุรหัสห้อง</a>
                </div>
            </section>
        </div>

        <section class="safety-card" id="sos-trigger-section" style="margin: 0; text-align: center; padding: 1.5rem;">
            <form action="{{ route('status.post') }}" method="POST">
                @csrf
                <input type="hidden" name="action" value="trigger_sos">
                <div style="text-align: left; margin-bottom: 1rem;">
                    <label for="sos_details" style="display: block; font-weight: 600; margin-bottom: 0.35rem; color: #334155; font-size: 0.88rem;">ระบุอาการบาดเจ็บหรืออุปสรรค (ถ้ามี):</label>
                    <input type="text" id="sos_details" name="sos_details" class="form-control" placeholder="เช่น บาดเจ็บที่ขา, ประตูล็อค, มีควันไฟ">
                </div>
                <button type="submit" class="btn-sos" style="width: 100%;"><i class="pi pi-exclamation-triangle"></i><span>[ SOS ] ส่งคำขอความช่วยเหลือฉุกเฉินทันที</span></button>
            </form>
            <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #f1f5f9;">
                <form action="{{ route('status.post') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="mark_safe">
                    <button type="submit" class="btn btn-outline" style="width: 100%; border-color: #00a86b; color: #00a86b; font-weight: 600;">
                        <i class="pi pi-check"></i><span>ฉันปลอดภัยแล้ว (Mark as Safe)</span>
                    </button>
                </form>
            </div>
        </section>
    </div>
@else
    <div class="safety-card" id="no-incident-box" style="text-align: center; padding: 3rem 1.5rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
        <h3 style="margin: 0 0 0.35rem; font-size: 1.1rem; font-weight: 600; color: #1e293b;">สถานการณ์ปกติ (Normal Condition)</h3>
        <p style="margin: 0 auto 1.25rem; color: #64748b; font-size: 0.88rem; max-width: 440px;">ไม่มีเหตุการณ์ฉุกเฉินหรือภัยคุกคามในสถานศึกษา ระบบเฝ้าระวังพร้อมทำงานตลอด 24 ชั่วโมง</p>
        <div style="display: flex; justify-content: center; flex-wrap: wrap; gap: 0.65rem;">
            <a href="{{ route('report-incident') }}" class="btn btn-danger"><i class="pi pi-exclamation-triangle"></i><span>แจ้งเหตุการณ์ฉุกเฉิน</span></a>
            <a href="{{ route('confirm-location') }}" class="btn btn-outline"><i class="pi pi-map-marker"></i><span>เช็คอินตำแหน่งห้อง</span></a>
        </div>
    </div>
@endif
@endsection
