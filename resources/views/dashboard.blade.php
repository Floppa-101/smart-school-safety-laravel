@extends('layouts.app', ['title' => 'ภาพรวมความปลอดภัย'])

@section('content')
<div class="safety-card" id="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <h2 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a;">ภาพรวมระบบความปลอดภัย</h2>
        <p style="margin: 0.2rem 0 0; color: #64748b; font-size: 0.85rem;">
            ผู้ใช้งาน: <b style="color: #334155;">{{ $currentUser->profileDisplayName() }}</b>
            @if (!empty($currentUser->class_dept))
                <span style="color: #cbd5e1; margin: 0 4px;">•</span> {{ $currentUser->class_dept }}
            @endif
        </p>
    </div>
    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
        <button type="button" id="btn-report-incident" onclick="openReportIncidentModal()" class="btn" style="padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; background: #fff1f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.86rem;">
            <i class="pi pi-exclamation-triangle"></i>
            <span>แจ้งเหตุการณ์ (Report an Incident)</span>
        </button>
        @if ($activeIncident)
            <a href="{{ route('status') }}" class="btn btn-danger" style="padding: 0.55rem 1.1rem; border-radius: 8px; font-weight: 700; font-size: 0.88rem;">
                <i class="pi pi-megaphone"></i>
                <span>แจ้งขอความช่วยเหลือ (SOS)</span>
            </a>
        @endif
    </div>
</div>

@if ($activeIncident)
    <section id="active-emergency-alert" style="background: #fffdfd; border: 1px solid #fecaca; border-left: 5px solid #ef4444; border-radius: 10px; padding: 1.15rem 1.25rem; margin-bottom: 1rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
            <div style="flex: 1 1 480px;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
                    <span class="p-tag p-tag-danger" style="font-size: 0.72rem; padding: 2px 6px; font-weight: 700;">
                        ฉุกเฉินระดับ: {{ $activeIncident['severity'] }}
                    </span>
                    @if (count($activeIncidents) > 1)
                        <span class="p-tag p-tag-warning" style="font-size: 0.72rem; padding: 2px 6px; font-weight: 700;">
                            มีเหตุการณ์พร้อมกัน {{ count($activeIncidents) }} จุด
                        </span>
                    @endif
                    @if ((int) ($activeIncident['report_count'] ?? 1) > 1)
                        <span class="p-tag p-tag-info" style="font-size: 0.72rem; padding: 2px 6px; font-weight: 700;">
                            มีผู้รายงานซ้ำ {{ (int) $activeIncident['report_count'] }} คน
                        </span>
                    @endif
                    <h3 style="margin: 0; color: #991b1b; font-size: 1.15rem; font-weight: 700;">
                        {{ \App\Services\IncidentDataflowService::getTypeThaiName($activeIncident['incident_type']) }}
                    </h3>
                </div>

                <div style="font-size: 0.88rem; color: #334155; line-height: 1.45; margin-bottom: 0.5rem;">
                    จุดเกิดเหตุ: <b>{{ $activeIncident['building_name'] }} ชั้น {{ $activeIncident['floor_number'] }}</b> ({{ $activeIncident['room_name'] ?? 'พื้นที่ทั่วไป' }})
                    <span style="color: #64748b; margin-left: 6px;">(เวลา: {{ $activeIncident['announced_at'] }})</span>
                </div>

                @if (!empty($activeIncident['description']))
                    <div style="padding: 0.6rem 0.85rem; background: #ffffff; border-radius: 6px; border: 1px solid #fed7d7; font-size: 0.88rem; color: #991b1b; line-height: 1.45;">
                        <i class="pi pi-info-circle" style="margin-right: 4px;"></i> <b>คำสั่งการ:</b> {{ $activeIncident['description'] }}
                    </div>
                @endif
            </div>

            <div class="safety-alert-actions">
                <a href="{{ route('confirm-location') }}" class="btn btn-primary" style="font-weight: 700;">
                    <i class="pi pi-check-circle" aria-hidden="true"></i><span>ยืนยันความปลอดภัย</span>
                </a>
                <a href="{{ route('map') }}" class="btn btn-outline" style="font-weight: 600;">
                    <i class="pi pi-map" aria-hidden="true"></i><span>แผนผังหนีภัย</span>
                </a>
            </div>
        </div>

        <div class="safety-protocol-grid">
            @if ($activeIncident['incident_type'] === 'fire')
                <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-directions"></i></div><div><div style="font-weight: 700; font-size: 0.84rem; color: #991b1b;">1. หนี (Run)</div><div style="font-size: 0.78rem; color: #475569;">ก้มต่ำหลบควัน ใช้บันไดหนีไฟ ห้ามใช้ลิฟต์ มุ่งหน้าสู่จุดรวมพล</div></div></div>
                <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-map-marker"></i></div><div><div style="font-weight: 700; font-size: 0.84rem; color: #991b1b;">2. ยืนยันจุดปลอดภัย</div><div style="font-size: 0.78rem; color: #475569;">เมื่อถึงพื้นที่ปลอดภัย กดยืนยันตำแหน่งในระบบทันที</div></div></div>
                <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-phone"></i></div><div><div style="font-weight: 700; font-size: 0.84rem; color: #991b1b;">3. ขอความช่วยเหลือ (SOS)</div><div style="font-size: 0.78rem; color: #475569;">หากติดค้างหรือมีควันปิดทาง กด SOS พร้อมระบุห้อง</div></div></div>
            @else
                <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-directions"></i></div><div><div style="font-weight: 700; font-size: 0.84rem; color: #991b1b;">1. หนี (Run)</div><div style="font-size: 0.78rem; color: #475569;">หากมีเส้นทางปลอดภัย ให้ออกจากพื้นที่เสี่ยงโดยเร็วที่สุด</div></div></div>
                <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-lock"></i></div><div><div style="font-weight: 700; font-size: 0.84rem; color: #991b1b;">2. ซ่อน (Hide)</div><div style="font-size: 0.78rem; color: #475569;">ล็อกประตู ปิดไฟ ปิดเสียงโทรศัพท์ และหลบให้พ้นสายตา</div></div></div>
                <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-shield"></i></div><div><div style="font-weight: 700; font-size: 0.84rem; color: #991b1b;">3. สู้ (Fight)</div><div style="font-size: 0.78rem; color: #475569;">เป็นทางเลือกสุดท้ายเมื่อจวนตัว ใช้สิ่งของใกล้ตัวป้องกันตัว</div></div></div>
            @endif
        </div>
    </section>
@else
    <section id="normal-status-banner" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; padding: 1rem 1.25rem; margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem;">
        <div style="display: flex; align-items: center; gap: 0.85rem;">
            <div style="width: 38px; height: 38px; border-radius: 50%; background: #f8fafc; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; color: #00a86b; flex-shrink: 0;">
                <i class="pi pi-check" style="font-size: 1.1rem;"></i>
            </div>
            <div>
                <h3 style="margin: 0; color: #1e293b; font-size: 0.95rem; font-weight: 600;">สถานการณ์ปกติ (Normal Condition)</h3>
                <p style="margin: 0.15rem 0 0; color: #64748b; font-size: 0.82rem; line-height: 1.4;">ไม่มีเหตุการณ์ฉุกเฉินหรือภัยคุกคามในสถานศึกษา</p>
            </div>
        </div>
    </section>
@endif

<section id="user-actions" class="safety-card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <h3 style="margin: 0; font-size: 0.98rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 0.45rem;">
                <span>การระบุสถานะความปลอดภัยส่วนตัว</span>
                @if ($activeIncident && $userStatus)
                    @if (!empty($userStatus['needs_help']))
                        <span class="p-tag p-tag-danger">กำลังรอช่วยเหลือ (SOS)</span>
                    @elseif (($userStatus['status'] ?? '') === 'evacuated_off_campus')
                        <span style="font-weight: 600; color: #0284c7;">อพยพออกนอกพื้นที่แล้ว (ปลอดภัย)</span>
                    @else
                        <span class="p-tag p-tag-success">ยืนยันแล้ว: {{ $userStatus['room_name'] ?? '' }}</span>
                    @endif
                @elseif ($activeIncident)
                    <span class="p-tag p-tag-warning">ยังไม่ยืนยันตำแหน่ง</span>
                @endif
            </h3>
            <p style="margin: 0.2rem 0 0; font-size: 0.85rem; color: #64748b;">ยืนยันตำแหน่งของท่านเพื่อให้ระบบคำนวณเส้นทางหนีภัยและให้หน่วยกู้ภัยทราบสถานะ</p>
        </div>
        <div class="safety-action-row">
            <a href="{{ route('map') }}" class="btn btn-outline" style="min-height: 38px; padding: 0.45rem 0.85rem; font-size: 0.85rem;"><i class="pi pi-map"></i><span>แผนผังตึก</span></a>
            <a href="{{ route('confirm-location') }}" class="btn btn-primary" style="min-height: 38px; padding: 0.45rem 0.85rem; font-size: 0.85rem;"><i class="pi pi-check-circle"></i><span>ยืนยันตำแหน่ง</span></a>
            <a href="{{ route('status') }}" class="btn btn-outline" style="min-height: 38px; padding: 0.45rem 0.85rem; font-size: 0.85rem;"><i class="pi pi-heart"></i><span>สถานะ SOS</span></a>
        </div>
    </div>
</section>

<section id="stats-overview">
    <div class="safety-stats-grid">
        <div class="safety-stat-card"><div><div class="safety-stat-lbl">ผู้ใช้งานทั้งหมด</div><div class="safety-stat-val">{{ $metrics['total_users'] }}</div></div></div>
        <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยืนยันว่าปลอดภัย</div><div class="safety-stat-val" style="color: #00a86b;">{{ max(0, $metrics['confirmed_users'] - $metrics['need_help_count']) }}</div></div></div>
        <div class="safety-stat-card" style="{{ $metrics['need_help_count'] > 0 ? 'border-color: #fca5a5; background: #fff8f8;' : '' }}">
            <div>
                <div class="safety-stat-lbl" style="{{ $metrics['need_help_count'] > 0 ? 'color: #991b1b;' : '' }}">ต้องการความช่วยเหลือ (SOS)</div>
                <div class="safety-stat-val" style="color: {{ $metrics['need_help_count'] > 0 ? '#ef4444' : '#1e293b' }};">{{ $metrics['need_help_count'] }}</div>
            </div>
        </div>
        <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยังไม่ตอบกลับ</div><div class="safety-stat-val" style="color: #64748b;">{{ $metrics['unconfirmed_users'] }}</div></div></div>
        <div class="safety-stat-card"><div><div class="safety-stat-lbl">อพยพออกนอกพื้นที่</div><div class="safety-stat-val" style="color: #0284c7;">{{ (int) ($metrics['evacuated_off_campus_count'] ?? 0) }}</div></div></div>
    </div>
</section>

@if ($currentUser->hasRole(['staff', 'admin', 'super_admin']))
    <section id="staff-controls" class="safety-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
            <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #1e293b;">ติดตามการกู้ภัย (Rescue Monitor)</h3>
        </div>
        @if ($activeIncident && !empty($sosUsers))
            <div class="table-responsive" style="border-color: #fecaca;">
                <table class="tp-table">
                    <thead><tr style="background: #fef2f2; color: #991b1b;"><th>ชื่อ-สกุล</th><th>ห้อง / ตำแหน่ง</th><th>รายละเอียดอาการ / สถานการณ์</th><th>เวลา</th></tr></thead>
                    <tbody>
                        @foreach ($sosUsers as $u)
                            <tr style="background: #ffffff; border-bottom: 1px solid #fee2e2;">
                                <td style="font-weight: 600; color: #1e293b;">{{ $u['full_name'] }}</td>
                                <td style="color: #475569;">{{ $u['room_name'] }}</td>
                                <td style="font-weight: 600; color: #991b1b;">{{ $u['help_details'] }}</td>
                                <td class="font-mono" style="font-size: 0.8rem; color: #64748b;">{{ $u['updated_at'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif ($activeIncident)
            <div style="font-size: 0.88rem; color: #64748b; padding: 0.5rem 0;"><i class="pi pi-check" style="color: #00a86b; margin-right: 4px;"></i> ขณะนี้ยังไม่มีผู้ส่งคำขอความช่วยเหลือฉุกเฉิน (SOS)</div>
        @else
            <div style="font-size: 0.88rem; color: #64748b; padding: 0.25rem 0;">ไม่มีเหตุการณ์ฉุกเฉิน เจ้าหน้าที่เตรียมพร้อมตามปกติ</div>
        @endif
    </section>
@endif

@if ($currentUser->hasRole(['super_admin', 'admin']))
    <section id="admin-controls" class="safety-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem;">
            <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #1e293b;">เครื่องมือผู้ดูแลระบบ</h3>
        </div>
        <div class="safety-actions-grid">
            <a href="{{ route('incidents.index') }}" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-volume-up"></i></div><div><div class="safety-action-title">จัดการเหตุฉุกเฉิน</div><div class="safety-action-desc">ประกาศ / อัปเดตสถานะ</div></div></a>
            <a href="{{ route('map') }}" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-map"></i></div><div><div class="safety-action-title">แผนผังอาคาร</div><div class="safety-action-desc">ตรวจสอบผังและทางหนีไฟ</div></div></a>
            <a href="{{ route('users.index') }}" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-users"></i></div><div><div class="safety-action-title">จัดการผู้ใช้งาน</div><div class="safety-action-desc">รายชื่อและสิทธิ์</div></div></a>
            <a href="{{ route('buildings.index') }}" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-building"></i></div><div><div class="safety-action-title">จัดการอาคาร/ห้อง</div><div class="safety-action-desc">โครงสร้างพื้นที่</div></div></a>
            <a href="{{ route('reports') }}" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-chart-bar"></i></div><div><div class="safety-action-title">รายงานความปลอดภัย</div><div class="safety-action-desc">สรุปผลและสถิติ</div></div></a>
        </div>
    </section>
@endif
@endsection
