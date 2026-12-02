@extends('layouts.app', ['title' => 'รายงานความปลอดภัย'])

@section('content')
<div class="safety-card" id="reports-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <h2 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a;">รายงานสถานการณ์ความปลอดภัย</h2>
        <p style="margin: 0.2rem 0 0; color: #64748b; font-size: 0.85rem;">Incident Safety & Evacuation Status</p>
    </div>
    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        <button type="button" id="btn-report-incident" onclick="openReportIncidentModal()" class="btn" style="padding: 0.45rem 0.95rem; border-radius: 8px; font-weight: 700; background: #fff1f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.85rem;">
            <i class="pi pi-exclamation-triangle"></i><span>รายงานเหตุการณ์ (Report an Incident)</span>
        </button>
        @if (!empty($allIncidents))
            <form action="{{ route('reports') }}" method="GET" style="display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                <label for="incident_id" style="font-size: 0.82rem; color: #64748b; font-weight: 500;">เลือกเหตุการณ์:</label>
                <select id="incident_id" name="incident_id" class="form-control" style="width: auto; min-height: 36px;" onchange="this.form.submit()">
                    <option value="0">-- รายงานล่าสุด --</option>
                    @foreach ($allIncidents as $inc)
                        <option value="{{ $inc['incident_id'] }}" {{ $selectedIncidentId === (int) $inc['incident_id'] ? 'selected' : '' }}>
                            {{ $inc['incident_code'] }} ({{ $inc['status'] }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>
</div>

@if (!$incident || !$metrics)
    <div class="safety-card" id="reports-empty-state" style="text-align: center; padding: 3.5rem 1.5rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
        <h3 style="margin: 0 0 0.35rem; font-size: 1.15rem; font-weight: 600; color: #1e293b;">ขณะนี้ไม่มีรายงานเหตุการณ์ (No Incident Reports)</h3>
        <p style="margin: 0 auto; color: #64748b; font-size: 0.9rem; max-width: 440px;">ไม่มีรายงานเหตุฉุกเฉินหรือความไม่ปลอดภัยที่ต้องดำเนินการ ทุกพื้นที่อยู่ในสภาวะปกติ</p>
    </div>
@else
    <section class="safety-card" style="margin-bottom: 1rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.65rem; margin-bottom: 0.85rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #1e293b;">{{ $incident['incident_code'] }}</h3>
                <span class="p-tag {{ $incident['status'] === 'active' ? 'p-tag-danger' : 'p-tag-secondary' }}">{{ strtoupper($incident['status']) }}</span>
                @if ((int) ($incident['report_count'] ?? 1) > 1)
                    <span class="p-tag p-tag-info">มีผู้รายงานซ้ำ {{ (int) $incident['report_count'] }} คน</span>
                @endif
            </div>
            <div style="font-size: 0.82rem; color: #64748b;">ประกาศเมื่อ: {{ $incident['announced_at'] }}</div>
        </div>

        <div style="font-size: 0.88rem; color: #475569; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <span>สถานที่: <b>{{ $incident['building_name'] }} ชั้น {{ $incident['floor_number'] }} ({{ $incident['room_name'] ?? 'บริเวณทั่วไป' }})</b></span>
            @if ($reportMapCode !== null)
                <code style="background: #ecfdf5; color: #047857; padding: 2px 6px; border-radius: 4px; font-size: 0.8rem;">รหัส {{ $reportMapCode }}</code>
            @endif
        </div>

        <div class="safety-stats-grid" style="margin-bottom: 0;">
            <div class="safety-stat-card"><div><div class="safety-stat-lbl">ผู้ใช้งานทั้งหมด</div><div class="safety-stat-val">{{ $metrics['total_users'] }}</div></div></div>
            <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยืนยันว่าปลอดภัย</div><div class="safety-stat-val" style="color: #00a86b;">{{ max(0, $metrics['confirmed_users'] - $metrics['need_help_count']) }}</div></div></div>
            <div class="safety-stat-card" style="{{ $metrics['need_help_count'] > 0 ? 'background: #fef2f2; border-color: #fca5a5;' : '' }}">
                <div>
                    <div class="safety-stat-lbl">ต้องการความช่วยเหลือ (SOS)</div>
                    <div class="safety-stat-val" style="color: {{ $metrics['need_help_count'] > 0 ? '#ef4444' : '#1e293b' }};">{{ $metrics['need_help_count'] }}</div>
                </div>
            </div>
            <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยังไม่ตอบกลับ</div><div class="safety-stat-val" style="color: #64748b;">{{ $metrics['unconfirmed_users'] }}</div></div></div>
            <div class="safety-stat-card"><div><div class="safety-stat-lbl">อพยพออกนอกพื้นที่</div><div class="safety-stat-val" style="color: #0284c7;">{{ (int) ($metrics['evacuated_off_campus_count'] ?? 0) }}</div></div></div>
        </div>
    </section>

    @if (auth()->user()->hasRole(['super_admin', 'admin', 'staff']))
        @if (!empty($needHelpList))
            <section class="safety-card" style="border: 1px solid #fecaca; background: #fffdfd; margin-bottom: 1rem;">
                <h4 style="margin: 0 0 0.65rem 0; color: #991b1b;">ผู้ประสบเหตุที่ต้องการความช่วยเหลือเร่งด่วน ({{ count($needHelpList) }} คน)</h4>
                <div class="table-responsive">
                    <table class="tp-table">
                        <thead><tr><th>ชื่อ-นามสกุล</th><th>สังกัด / ห้อง</th><th>อาการ / อุปสรรค</th><th>เวลา</th></tr></thead>
                        <tbody>
                            @foreach ($needHelpList as $u)
                                <tr>
                                    <td style="font-weight: 600;">{{ $u['full_name'] }}</td>
                                    <td>{{ $u['room_name'] }} ({{ $u['class_dept'] }})</td>
                                    <td style="color: #991b1b; font-weight: 600;">{{ $u['help_details'] }}</td>
                                    <td class="font-mono">{{ $u['updated_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="safety-card">
            <h4 style="margin: 0 0 0.75rem 0;">รายชื่อผู้ยืนยันตำแหน่งแล้ว ({{ count($confirmedList) }} คน)</h4>
            <div class="table-responsive">
                <table class="tp-table" id="confirmedUsersTable">
                    <thead><tr><th>ชื่อ-นามสกุล</th><th>ห้อง / ตำแหน่ง</th><th>สถานะ</th><th>เวลา</th></tr></thead>
                    <tbody>
                        @foreach ($confirmedList as $u)
                            <tr>
                                <td>{{ $u['full_name'] }}</td>
                                <td>{{ ($u['status'] ?? '') === 'evacuated_off_campus' ? 'อพยพออกนอกพื้นที่ (OUTSIDE)' : ($u['room_name'] ?? '-') }}</td>
                                <td>
                                    @if (!empty($u['needs_help']))
                                        <span class="p-tag p-tag-danger">ต้องการความช่วยเหลือ (SOS)</span>
                                    @elseif (($u['status'] ?? '') === 'evacuated_off_campus')
                                        <span style="color: #0284c7; font-weight: 600;">อพยพออกนอกพื้นที่แล้ว</span>
                                    @else
                                        <span class="p-tag p-tag-success">ปลอดภัย</span>
                                    @endif
                                </td>
                                <td class="font-mono">{{ $u['updated_at'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <section class="safety-card" style="text-align: center; padding: 1.5rem;">
            <p style="margin: 0; color: #64748b; font-size: 0.88rem;"><i class="pi pi-lock"></i> ข้อมูลตำแหน่งเฉพาะบุคคลถูกจำกัดการเข้าถึงเฉพาะเจ้าหน้าที่กู้ภัย เพื่อปกป้องความเป็นส่วนตัวของนักเรียน</p>
        </section>
    @endif
@endif
@endsection
