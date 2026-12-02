@extends('layouts.app', ['title' => 'รายงานเหตุการณ์ (Report an Incident)'])

@section('content')
<div class="report-page-shell">
    <header class="safety-card report-page-header" id="report-incident-header">
        <div class="report-page-title-wrap">
            <span class="report-page-icon-badge" aria-hidden="true"><i class="pi pi-exclamation-triangle"></i></span>
            <div>
                <h2 class="report-page-title">รายงานเหตุการณ์ (Report an Incident)</h2>
                <p class="report-page-subtitle">แจ้งเหตุฉุกเฉินภายในโรงเรียนเพื่อส่งต่อทีมความปลอดภัยทันที</p>
            </div>
        </div>
        <a href="{{ route('dashboard') }}" class="report-page-back-btn"><i class="pi pi-arrow-left"></i><span>กลับ</span></a>
    </header>

    <section class="safety-card report-page-card" aria-label="แบบฟอร์มรายงานเหตุการณ์">
        <form action="{{ route('report-incident.post') }}" method="POST" enctype="multipart/form-data" id="page-report-form" class="report-page-form" onsubmit="return validateSafetyRoomCodeInput('report_location_code', 'report_location_code_error')" novalidate>
            @csrf
            <fieldset class="report-page-group">
                <legend class="report-page-group-legend"><span class="report-page-step-num">1</span><span>สถานที่และประเภทเหตุ</span></legend>
                <div class="report-page-field">
                    <x-location-picker
                        id="report-location-picker"
                        input-id="report_location_code"
                        input-name="location_code"
                        error-id="report_location_code_error"
                        hint-id="report_location_code_hint"
                        :value="old('location_code', $prefillCode)"
                        :required="true"
                        label="รหัสห้อง 3 หลัก (Room Code)"
                        placeholder="เช่น 123 (ช่วง 111–145)"
                        input-class="form-control font-mono report-page-room-input"
                        :collapsible="true"
                        :start-open="false"
                    />
                </div>
                <div class="report-page-grid-2">
                    <div class="report-page-field">
                        <label for="incident_type" class="form-label report-page-label">ประเภทของเหตุ (Incident Type) <span class="report-page-req">*</span></label>
                        <select id="incident_type" name="incident_type" required class="form-control report-page-control">
                            <option value="fire">อัคคีภัย / ไฟไหม้ (Fire)</option>
                            <option value="threat">บุคคลภายนอกคุกคาม / ผู้บุกรุก (Active Threat)</option>
                            <option value="general_emergency" selected>เหตุฉุกเฉินทั่วไป / อุบัติเหตุ (General Emergency)</option>
                        </select>
                    </div>
                    <div class="report-page-field">
                        <label for="severity" class="form-label report-page-label">ระดับความเร่งด่วน (Urgency Level)</label>
                        <select id="severity" name="severity" class="form-control report-page-control">
                            <option value="urgent" selected>เร่งด่วน (Urgent - ปฏิบัติตามคำสั่งการ)</option>
                            <option value="emergency">ฉุกเฉินสูงสุด (Emergency - อพยพทันที)</option>
                            <option value="alert">แจ้งเตือนเฝ้าระวัง (Alert)</option>
                        </select>
                    </div>
                </div>
            </fieldset>

            <fieldset class="report-page-group">
                <legend class="report-page-group-legend"><span class="report-page-step-num">2</span><span>รายละเอียดเหตุการณ์</span></legend>
                <div class="report-page-field">
                    <label for="description" class="form-label report-page-label">รายละเอียดเหตุการณ์ (Description) <span class="report-page-req">*</span></label>
                    <textarea id="description" name="description" rows="4" required class="form-control report-page-textarea" placeholder="ระบุสิ่งที่พบเห็นและข้อมูลสำคัญ...">{{ old('description') }}</textarea>
                </div>
            </fieldset>

            <div class="report-page-actions">
                <button type="submit" id="btn-page-submit-report" class="btn btn-danger report-page-submit">
                    <i class="pi pi-send"></i><span>ส่งรายงานเหตุฉุกเฉินทันที</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
