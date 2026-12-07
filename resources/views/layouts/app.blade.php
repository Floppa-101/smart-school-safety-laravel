@php
    $currentUser = auth()->user();
    $tpAppsPortalUrl = config('safety.tp_apps_portal_url');
    $activeIncident = app(\App\Services\IncidentDataflowService::class)->getActiveIncident();
    $hasActiveIncident = !empty($activeIncident);
    $fullName = $currentUser ? $currentUser->profileDisplayName() : 'ผู้ใช้งาน';
    $username = $currentUser ? $currentUser->username : 'user';
    $roleName = $currentUser ? $currentUser->profileRoleLabel() : 'ทั่วไป';
    $classDept = $currentUser ? ($currentUser->class_dept ?? 'บุคลากร') : '';
    $avatarInitial = mb_strtoupper(mb_substr(trim($fullName), 0, 1, 'UTF-8') ?: 'U', 'UTF-8');

    $activeUserCount = 0;
    try {
        $activeUserCount = \App\Models\User::query()->where('status', 'active')->count();
    } catch (\Throwable $e) {
        $activeUserCount = 0;
    }

    $navItems = [
        ['route' => null, 'url' => $tpAppsPortalUrl, 'label' => 'หน้าแรก TP-APPS', 'icon' => 'pi pi-th-large'],
        ['route' => 'dashboard', 'url' => route('dashboard'), 'label' => 'ภาพรวมความปลอดภัย', 'icon' => 'pi pi-shield'],
        ['route' => 'map', 'url' => route('map'), 'label' => 'แผนผังฉุกเฉินและเส้นทางหนีภัย', 'icon' => 'pi pi-map'],
        ['route' => 'confirm-location', 'url' => route('confirm-location'), 'label' => 'ยืนยันตำแหน่งของท่าน', 'icon' => 'pi pi-map-marker'],
        ['route' => 'status', 'url' => route('status'), 'label' => 'สถานะและขอความช่วยเหลือ (SOS)', 'icon' => 'pi pi-heart'],
        ['route' => 'notifications', 'url' => route('notifications'), 'label' => 'การแจ้งเตือน', 'icon' => 'pi pi-bell'],
        ['route' => 'reports', 'url' => route('reports'), 'label' => 'รายงานความปลอดภัย', 'icon' => 'pi pi-chart-bar'],
    ];

    if ($currentUser && $currentUser->hasRole(['admin', 'super_admin'])) {
        $navItems[] = ['route' => 'incidents.index', 'url' => route('incidents.index'), 'label' => 'จัดการเหตุฉุกเฉิน', 'icon' => 'pi pi-volume-up'];
        $navItems[] = ['route' => 'buildings.index', 'url' => route('buildings.index'), 'label' => 'จัดการอาคารและห้อง', 'icon' => 'pi pi-building'];
        $navItems[] = ['route' => 'users.index', 'url' => route('users.index'), 'label' => 'จัดการผู้ใช้และสิทธิ์', 'icon' => 'pi pi-users'];
    }
    $isAdminOrStaff = $currentUser && $currentUser->hasRole(['admin', 'super_admin', 'staff']);
    $canResolveEmergency = $currentUser && $currentUser->hasRole(['admin', 'super_admin']);
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Smart School Safety' }} - TP-SAFETY</title>
    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('assets/img/TP_Logo.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('assets/img/TP_Logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600;700&family=Kanit:wght@300;400;500;600;700&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/primeicons@6.0.1/primeicons.css">

    <link rel="stylesheet" href="{{ asset('assets/css/styles.0a8dea5bd605c1e2.css') }}" media="all">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">

    <style>
        * { box-sizing: border-box; font-family: 'Kanit', sans-serif; }
        body { background-color: var(--surface-ground, #f8f9fb); margin: 0; padding: 0; font-size: 15px; color: var(--text-body, #415161); }
        .profile-image { border-radius: 50%; object-fit: cover; aspect-ratio: 1/1; border: 2px solid var(--surface-border, #e2e7ed); }
        .safety-avatar-badge {
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color, #3eaf7c) 0%, var(--primary-hover, #33a370) 100%);
            color: #ffffff;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 2px solid var(--primary-border, #b8e3cf);
        }
        .safety-header-brand { display: flex; align-items: center; gap: 0.75rem; text-decoration: none; color: inherit; min-width: 0; }
        .safety-header-brand img { height: 38px; width: auto; object-fit: contain; flex-shrink: 0; }
        .safety-header-title { font-size: clamp(0.95rem, 1.5vw, 1.125rem); font-weight: 700; color: var(--text-main, #2c3e50); line-height: 1.2; margin: 0; text-wrap: balance; }
        .safety-header-sub { font-size: 0.72rem; color: var(--text-muted, #797f86); margin: 0; }
    </style>
</head>
<body class="schoolsafety-page">
<a href="#main-content" class="skip-link">ข้ามไปยังเนื้อหาหลัก</a>
<div class="main-container">
    <div class="aside-container close" id="safetySidebar" style="box-shadow: rgba(0, 0, 0, 0.24) 0px 1px 4px;">
        <div class="aside-content">
            <div style="padding: 4px 12px 10px;">
                <div class="close-button" style="text-align: right; margin-bottom: 2px;">
                    <button type="button" id="closeSidebarBtn" class="close-button" aria-label="ปิดเมนู" style="color: #00a86b; border: none; background: transparent; cursor: pointer; min-width: 40px; min-height: 40px; padding: 6px; font-size: 1.1rem; display: inline-flex; align-items: center; justify-content: center;">
                        <span class="pi pi-times" aria-hidden="true"></span>
                    </button>
                </div>
                <div align="center" style="margin-bottom: 6px;">
                    <img src="{{ asset('assets/img/TP_Logo_L.png') }}" style="width: 100%; max-width: 200px; padding: 4px; cursor: pointer;" onclick="window.location.href='{{ $tpAppsPortalUrl }}'" alt="TP-APPS">
                </div>
                <div align="center" style="margin-bottom: 8px;">
                    <label style="font-size: 0.85rem; color: #00A86B;">
                        <i class="pi pi-building" style="margin-right: 4px;"></i> ปีการศึกษา: <b>2569</b> ภาคเรียนที่: <b>2</b>
                    </label>
                </div>

                <div style="background-color: #e6f8f0; padding: 0.65rem 0.75rem; border-radius: 8px; margin-bottom: 0.85rem;">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <div class="safety-avatar-badge" style="width: 2.6rem; height: 2.6rem; font-size: 1.05rem;">{{ $avatarInitial }}</div>
                        <div style="overflow: hidden;">
                            <b style="color: #00A86B; font-size: 0.9rem; display: block; white-space: nowrap; text-overflow: ellipsis; overflow: hidden;">{{ $fullName }}</b>
                            <span style="color: #475569; font-size: 0.8rem;">ระดับ: {{ $classDept }}</span>
                        </div>
                    </div>
                </div>

                <div class="tp-section-label">ระบบหลัก</div>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    @foreach ($navItems as $item)
                        @php $isActive = $item['route'] && request()->routeIs($item['route']); @endphp
                        <li>
                            <a href="{{ $item['url'] }}" class="tp-nav-item-link {{ $isActive ? 'active' : '' }}">
                                <i class="{{ $item['icon'] }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <header class="navbar p-menubar p-component">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <button type="button" id="hamburgerBtn" class="hamburger-button" aria-label="เปิดหรือปิดเมนูหลัก" aria-controls="safetySidebar" aria-expanded="false" style="color: #00a86b; border: none; background: transparent; cursor: pointer; min-width: 40px; min-height: 40px; padding: 6px; font-size: 1.25rem; display: flex; align-items: center; justify-content: center;">
                <span class="pi pi-bars" aria-hidden="true"></span>
            </button>
            <a href="{{ route('dashboard') }}" class="safety-header-brand">
                <img src="{{ asset('assets/img/TP_Logo.png') }}" alt="ตราสัญลักษณ์โรงเรียนทวีธาภิเศก">
                <div>
                    <h1 class="safety-header-title">TP-SAFETY</h1>
                    <p class="safety-header-sub">Smart School Safety System (Laravel + Rust)</p>
                </div>
            </a>
        </div>

        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span id="global-status-badge" class="p-tag {{ $hasActiveIncident ? 'p-tag-danger' : 'p-tag-secondary' }}" style="{{ $hasActiveIncident ? 'font-size: 0.75rem; padding: 3px 8px; font-weight: 700; border-radius: 9999px; animation: beaconPulse 1.8s infinite;' : 'font-size: 0.75rem; padding: 3px 8px; font-weight: 500; border-radius: 9999px; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;' }}">
                @if ($hasActiveIncident)
                    <i class="pi pi-exclamation-triangle" style="font-size: 0.72rem; margin-right: 4px;"></i> มีเหตุฉุกเฉิน
                @else
                    <i class="pi pi-check" style="font-size: 0.72rem; color: #00a86b; margin-right: 4px;"></i> สภาวะปกติ
                @endif
            </span>

            <button type="button" id="safetyProfileBtn" aria-haspopup="true" aria-expanded="false" aria-controls="safety-profile-popup" style="color: #00a86b; border: 1px solid #e2e8f0; background: #ffffff; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; padding: 0.35rem 0.65rem; min-height: 40px; border-radius: 8px; transition: background 0.15s;">
                <div class="safety-avatar-badge" style="width: 1.8rem; height: 1.8rem; font-size: 0.82rem;">{{ $avatarInitial }}</div>
                <span style="font-size: 0.85rem; font-weight: 600; color: #1e293b;" class="hide-mobile">{{ $fullName }}</span>
                <i class="pi pi-chevron-down" aria-hidden="true" style="font-size: 0.7rem; color: #64748b;"></i>
            </button>
        </div>
    </header>
</div>

<div id="safety-profile-popup" role="menu" style="display: none; position: fixed; top: 58px; right: 16px; z-index: 500; background: #ffffff; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.15); border: 1px solid #e2e8f0; min-width: 220px; padding: 6px 0;">
    <div style="padding: 10px 16px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem;">
        <b style="color: #00A86B;">{{ $fullName }}</b>
        <div style="font-size: 0.8rem; color: #64748b; margin-top: 2px;">{{ $classDept }} ({{ $roleName }})</div>
    </div>
    <a href="{{ $tpAppsPortalUrl }}" role="menuitem" style="display: flex; align-items: center; gap: 0.6rem; padding: 10px 16px; color: #334155; text-decoration: none; font-size: 0.9rem;">
        <i class="pi pi-th-large" aria-hidden="true" style="color: #00A86B;"></i>
        <span>หน้าแรก TP-APPS</span>
    </a>
    <a href="#" role="menuitem" onclick="openSettingsModal(); return false;" style="display: flex; align-items: center; gap: 0.6rem; padding: 10px 16px; color: #334155; text-decoration: none; font-size: 0.9rem;">
        <i class="pi pi-cog" aria-hidden="true" style="color: #00A86B;"></i>
        <span>การตั้งค่า (Settings)</span>
    </a>
    <div style="border-top: 1px solid #f1f5f9; margin: 4px 0;"></div>
    <a href="{{ route('logout') }}" role="menuitem" style="display: flex; align-items: center; gap: 0.6rem; padding: 10px 16px; color: #ef4444; text-decoration: none; font-size: 0.9rem; font-weight: 500;">
        <i class="pi pi-sign-out" aria-hidden="true"></i>
        <span>สลับบทบาท / ออกจากระบบ</span>
    </a>
</div>

<main id="main-content" tabindex="-1" class="tp-student-page-wrapper">
    <div class="safety-content-container">
        <section id="global-live-emergency-bar" role="alert" aria-live="assertive" style="display: {{ $hasActiveIncident ? 'flex' : 'none' }}; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; background: #fef2f2; border: 2px solid #ef4444; border-left: 6px solid #dc2626; border-radius: 10px; padding: 0.85rem 1.1rem; margin-bottom: 1rem; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);">
            <div style="display: flex; flex-direction: column; gap: 0.35rem; min-width: 0; flex: 1 1 320px;">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <span class="p-tag p-tag-danger" style="font-size: 0.72rem; font-weight: 700; animation: beaconPulse 1.8s infinite;">
                        <i class="pi pi-exclamation-triangle" style="margin-right: 3px;"></i> EMERGENCY ALERT
                    </span>
                    <strong id="global-alert-title" style="color: #991b1b; font-size: 0.96rem;">
                        {{ $hasActiveIncident ? \App\Services\IncidentDataflowService::getTypeThaiName($activeIncident['incident_type']) : 'แจ้งเตือนเหตุฉุกเฉิน' }}
                    </strong>
                </div>
                <div id="global-alert-desc" style="font-size: 0.84rem; color: #7f1d1d;">
                    {{ $hasActiveIncident ? ($activeIncident['description'] ?: 'สัญญาณฉุกเฉินทำงาน — ทุกห้องอยู่ในสถานะแจ้งเตือนสีแดง') : '' }}
                </div>
                <div id="global-live-room-pills" style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; margin-top: 0.15rem;">
                    @foreach (['1', '2', '3'] as $rmCode)
                        <span data-global-room="{{ $rmCode }}" class="font-mono" style="display: inline-flex; align-items: center; gap: 0.3rem; padding: 3px 10px; border-radius: 9999px; font-size: 0.78rem; font-weight: 700; background: #dc2626; color: #ffffff; border: 1px solid #991b1b;">
                            <i class="pi pi-bell" style="font-size: 0.7rem;"></i> ห้อง {{ $rmCode }}: ALERT
                        </span>
                    @endforeach
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <a href="{{ route('map') }}" class="btn btn-outline" style="min-height: 36px; padding: 0.4rem 0.85rem; font-size: 0.82rem; border-color: #ef4444; color: #991b1b; background: #ffffff;">
                    <i class="pi pi-map"></i><span>ดูแผนผัง</span>
                </a>
                @if ($canResolveEmergency)
                    <button type="button" id="btn-global-resolve-reset" onclick="resolveGlobalEmergency()" class="btn btn-primary" style="min-height: 36px; padding: 0.4rem 0.9rem; font-size: 0.82rem; font-weight: 700;">
                        <i class="pi pi-check-circle"></i><span>ยุติเหตุ / รีเซ็ตเป็นปกติ</span>
                    </button>
                @endif
            </div>
        </section>

        @if (session('flash_success'))
            <div id="alert-success" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #00a86b; border-radius: 8px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem;" role="alert">
                <div style="font-size: 0.95rem; font-weight: 600; color: #166534; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="pi pi-check-circle" style="color: #00a86b; font-size: 1.2rem;"></i>
                    <span>{{ session('flash_success') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div id="alert-error" style="background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #ef4444; border-radius: 8px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem;" role="alert">
                <div style="font-size: 0.92rem; font-weight: 600; color: #991b1b; display: flex; align-items: center; gap: 0.4rem;">
                    <i class="pi pi-exclamation-triangle" style="color: #ef4444;"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            </div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="safety-footer" style="text-align: center; color: #64748b; font-size: 0.85rem; padding: 24px 16px 48px; border-top: 1px solid #e2e8f0; margin-top: 2rem;">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="margin-bottom: 6px;">
            <i class="pi pi-circle-on" style="color: #10b981; font-size: 0.55rem; vertical-align: middle;"></i>
            <b style="margin-left: 4px; color: #475569;">บัญชีที่พร้อมใช้งานในระบบ:</b> {{ $activeUserCount }} บัญชี
        </div>
        <div>
            <b>© Copyright {{ date('Y') }}</b> โรงเรียนทวีธาภิเศก (Taweethapisek School). Smart School Safety System (ECIMS). All rights reserved.
        </div>
    </div>
</footer>

<nav class="safety-mobile-dock" id="safetyMobileBottomNav" aria-label="เมนูด่วน">
    <a href="{{ route('dashboard') }}" class="safety-dock-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="pi pi-shield"></i><span>ภาพรวม</span>
    </a>
    <a href="{{ route('map') }}" class="safety-dock-item {{ request()->routeIs('map') ? 'active' : '' }}">
        <i class="pi pi-map"></i><span>แผนผัง</span>
    </a>
    <a href="{{ route('confirm-location') }}" class="safety-dock-item danger {{ request()->routeIs('confirm-location', 'status') ? 'active' : '' }}">
        <i class="pi pi-map-marker"></i><span>เช็คอิน/SOS</span>
    </a>
    <a href="{{ route('notifications') }}" class="safety-dock-item {{ request()->routeIs('notifications') ? 'active' : '' }}">
        <i class="pi pi-bell"></i><span>แจ้งเตือน</span>
    </a>
    @if ($canResolveEmergency)
        <a href="{{ route('incidents.index') }}" class="safety-dock-item {{ request()->routeIs('incidents.index') ? 'active' : '' }}">
            <i class="pi pi-shield"></i><span>จัดการเหตุ</span>
        </a>
    @endif
</nav>

<div id="modal-user-settings" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 1000; align-items: center; justify-content: center; padding: 1rem; backdrop-filter: blur(2px);">
    <div class="modal-dialog-card" style="background: #ffffff; border-radius: 12px; max-width: 420px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); border: 1px solid #e2e8f0; overflow: hidden;" role="dialog" aria-modal="true" aria-labelledby="modal-settings-title">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between;">
            <h3 id="modal-settings-title" style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                <i class="pi pi-cog" style="color: #00a86b;"></i><span>การตั้งค่า (Settings)</span>
            </h3>
            <button type="button" onclick="closeSettingsModal()" style="background: transparent; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer; padding: 2px 6px; line-height: 1;" aria-label="Close settings">&times;</button>
        </div>
        <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px;">
                <div class="safety-avatar-badge" style="width: 3rem; height: 3rem; font-size: 1.2rem;">{{ $avatarInitial }}</div>
                <div style="min-width: 0;">
                    <div style="font-weight: 700; color: #065f46; font-size: 0.95rem;">{{ $fullName }}</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 0.8rem; color: #047857;">@{{ $username }} • {{ $classDept }}</div>
                    <div style="font-size: 0.75rem; color: #64748b;">Role: {{ $roleName }}</div>
                </div>
            </div>
            <div style="border-top: 1px solid #f1f5f9; padding-top: 0.85rem; display: flex; gap: 0.65rem;">
                <button type="button" onclick="closeSettingsModal()" class="btn btn-outline" style="flex: 1;">ปิด</button>
            </div>
        </div>
    </div>
</div>

<div id="modal-report-incident" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 1000; align-items: center; justify-content: center; padding: 1rem; backdrop-filter: blur(2px);">
    <div class="modal-dialog-card" style="background: #ffffff; border-radius: 12px; max-width: 540px; width: 100%; max-height: 92vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); border: 1px solid #e2e8f0;" role="dialog" aria-modal="true" aria-labelledby="modal-report-title">
        <div style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 2;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 34px; height: 34px; border-radius: 50%; background: #fee2e2; color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                    <i class="pi pi-exclamation-triangle"></i>
                </div>
                <h3 id="modal-report-title" style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #1e293b;">รายงานเหตุการณ์ (Report an Incident)</h3>
            </div>
            <button type="button" onclick="closeReportIncidentModal()" style="background: transparent; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer; padding: 2px 6px; line-height: 1;" aria-label="Close modal">&times;</button>
        </div>
        <form action="{{ route('report-incident.post') }}" method="POST" enctype="multipart/form-data" id="form-report-incident" onsubmit="return validateSafetyRoomCodeInput('modal_location_code', 'modal_location_code_error')" style="padding: 1.25rem;" novalidate>
            @csrf
            <input type="hidden" id="modal_room_id" name="room_id" value="">
            <div style="margin-bottom: 0.85rem;">
                <label for="modal_location_code" style="display: block; font-weight: 600; font-size: 0.88rem; color: #334155; margin-bottom: 0.35rem;">
                    หมายเลขห้อง (Room 1–3) <span style="color: #ef4444;">*</span>
                </label>
                <input type="text" id="modal_location_code" name="location_code" inputmode="numeric" maxlength="1" pattern="[1-3]" required placeholder="เช่น 1" aria-describedby="modal_location_code_error" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 1);" class="form-control font-mono" style="font-size: 1.05rem; font-weight: 600; letter-spacing: 0.1em;">
                <div id="modal_location_code_error" role="alert" aria-live="polite" style="display: none; margin-top: 0.35rem; font-size: 0.8rem; font-weight: 600; color: #ef4444;"></div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem; margin-bottom: 0.85rem;">
                <div>
                    <label for="modal_incident_type" style="display: block; font-weight: 600; font-size: 0.88rem; color: #334155; margin-bottom: 0.35rem;">ประเภทของเหตุ <span style="color: #ef4444;">*</span></label>
                    <select id="modal_incident_type" name="incident_type" required class="form-control">
                        <option value="fire">อัคคีภัย / ไฟไหม้ (Fire)</option>
                        <option value="threat">บุคคลภายนอกคุกคาม (Threat)</option>
                        <option value="general_emergency" selected>เหตุฉุกเฉินทั่วไป (General)</option>
                    </select>
                </div>
                <div>
                    <label for="modal_severity" style="display: block; font-weight: 600; font-size: 0.88rem; color: #334155; margin-bottom: 0.35rem;">ระดับความเร่งด่วน</label>
                    <select id="modal_severity" name="severity" class="form-control">
                        <option value="urgent" selected>เร่งด่วน (Urgent)</option>
                        <option value="emergency">ฉุกเฉินสูงสุด (Emergency)</option>
                        <option value="alert">แจ้งเตือนเฝ้าระวัง (Alert)</option>
                    </select>
                </div>
            </div>
            <div style="margin-bottom: 0.85rem;">
                <label for="modal_description" style="display: block; font-weight: 600; font-size: 0.88rem; color: #334155; margin-bottom: 0.35rem;">รายละเอียดเหตุการณ์ (Description) <span style="color: #ef4444;">*</span></label>
                <textarea id="modal_description" name="description" rows="3" required placeholder="ระบุสิ่งที่พบเห็นและข้อมูลสำคัญ..." class="form-control"></textarea>
            </div>
            <div style="display: flex; gap: 0.65rem;">
                <button type="button" onclick="closeReportIncidentModal()" class="btn btn-outline" style="flex: 1;">ยกเลิก</button>
                <button type="submit" id="btn-submit-report" class="btn btn-danger" style="flex: 2;">
                    <i class="pi pi-send"></i><span>Submit (ส่งรายงาน)</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('assets/js/app.js') }}"></script>
<script>
function openReportIncidentModal(prefillCode) {
    var modal = document.getElementById('modal-report-incident');
    if (modal) {
        modal.style.display = 'flex';
        var codeInput = document.getElementById('modal_location_code');
        if (codeInput && typeof prefillCode === 'string' && /^[1-3]$/.test(prefillCode)) {
            codeInput.value = prefillCode;
        }
        var desc = document.getElementById('modal_description');
        if (desc) desc.focus();
    }
}
function closeReportIncidentModal() {
    var modal = document.getElementById('modal-report-incident');
    if (modal) modal.style.display = 'none';
}
function openSettingsModal() {
    var modal = document.getElementById('modal-user-settings');
    if (modal) modal.style.display = 'flex';
    var popup = document.getElementById('safety-profile-popup');
    if (popup) popup.style.display = 'none';
}
function closeSettingsModal() {
    var modal = document.getElementById('modal-user-settings');
    if (modal) modal.style.display = 'none';
}
function validateSafetyRoomCodeInput(inputId, errorId, roomSelectId) {
    var input = document.getElementById(inputId);
    var errEl = document.getElementById(errorId);
    var roomSelect = roomSelectId ? document.getElementById(roomSelectId) : null;
    if (!input) return true;
    var val = (input.value || '').trim();
    var hasRoomId = roomSelect && (roomSelect.value || '').trim() !== '';
    if (val === '' && hasRoomId) {
        if (errEl) { errEl.textContent = ''; errEl.style.display = 'none'; }
        return true;
    }
    if (!/^[1-3]$/.test(val)) {
        if (errEl) {
            errEl.textContent = 'หมายเลขห้องไม่ถูกต้อง กรุณากรอกหมายเลขห้อง 1–3 หรือเลือกห้องจากรายการ';
            errEl.style.display = 'block';
        }
        input.focus();
        return false;
    }
    if (errEl) { errEl.textContent = ''; errEl.style.display = 'none'; }
    return true;
}
(function() {
    var aside = document.getElementById('safetySidebar');
    var hamburger = document.getElementById('hamburgerBtn');
    var closeBtn = document.getElementById('closeSidebarBtn');
    function openSidebar() { if (aside) { aside.classList.remove('close'); aside.classList.add('open'); } }
    function closeSidebar() { if (aside) { aside.classList.remove('open'); aside.classList.add('close'); } }
    if (hamburger) {
        hamburger.addEventListener('click', function(e) {
            e.stopPropagation();
            if (window.innerWidth > 1024) document.body.classList.toggle('sidebar-collapsed');
            else if (aside && aside.classList.contains('open')) closeSidebar();
            else openSidebar();
        });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    var profileBtn = document.getElementById('safetyProfileBtn');
    var popup = document.getElementById('safety-profile-popup');
    if (profileBtn && popup) {
        profileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            popup.style.display = popup.style.display === 'none' ? 'block' : 'none';
        });
        document.addEventListener('click', function(e) {
            if (popup.style.display !== 'none' && !popup.contains(e.target) && !profileBtn.contains(e.target)) {
                popup.style.display = 'none';
            }
        });
    }

    var hardwareStatusUrl = @json(route('api.hardware.status'));
    var hardwareResetUrl = @json(route('api.hardware.reset'));
    var globalCsrf = @json(csrf_token());
    var lastStateSig = null;
    var lastActive = @json($hasActiveIncident);

    function renderGlobalStatus(data) {
        var isActive = Boolean(data && data.active);
        var badge = document.getElementById('global-status-badge');
        if (badge) {
            if (isActive) {
                badge.className = 'p-tag p-tag-danger';
                badge.style.cssText = 'font-size: 0.75rem; padding: 3px 8px; font-weight: 700; border-radius: 9999px; animation: beaconPulse 1.8s infinite;';
                badge.innerHTML = '<i class="pi pi-exclamation-triangle" style="font-size: 0.72rem; margin-right: 4px;"></i> มีเหตุฉุกเฉิน';
            } else {
                badge.className = 'p-tag p-tag-secondary';
                badge.style.cssText = 'font-size: 0.75rem; padding: 3px 8px; font-weight: 500; border-radius: 9999px; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;';
                badge.innerHTML = '<i class="pi pi-check" style="font-size: 0.72rem; color: #00a86b; margin-right: 4px;"></i> สภาวะปกติ';
            }
        }

        var bar = document.getElementById('global-live-emergency-bar');
        if (bar) {
            bar.style.display = isActive ? 'flex' : 'none';
            if (isActive && data.incident) {
                var descEl = document.getElementById('global-alert-desc');
                if (descEl && data.incident.description) descEl.textContent = data.incident.description;
            }
            if (Array.isArray(data.rooms)) {
                data.rooms.forEach(function(rm) {
                    var pill = bar.querySelector('[data-global-room="' + rm.room_code + '"]');
                    if (!pill) return;
                    if (rm.zone_status === 'danger') {
                        pill.style.background = '#dc2626';
                        pill.style.color = '#ffffff';
                        pill.style.borderColor = '#991b1b';
                        pill.innerHTML = '<i class="pi pi-bell" style="font-size: 0.7rem;"></i> ห้อง ' + rm.room_code + ': ALERT';
                    } else {
                        pill.style.background = '#ecfdf5';
                        pill.style.color = '#065f46';
                        pill.style.borderColor = '#a7f3d0';
                        pill.innerHTML = '<i class="pi pi-check" style="font-size: 0.7rem;"></i> ห้อง ' + rm.room_code + ': NORMAL';
                    }
                });
            }
        }
    }

    window.resolveGlobalEmergency = function() {
        var btn = document.getElementById('btn-global-resolve-reset');
        if (btn) btn.disabled = true;
        fetch(hardwareResetUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': globalCsrf,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ csrf_token: globalCsrf })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.status === 'success') {
                lastActive = false;
                renderGlobalStatus({ active: false, rooms: res.rooms || [] });
                if (typeof window.refreshSafetyMaps === 'function') window.refreshSafetyMaps();
                if (window.location.pathname !== '/map') window.location.reload();
            }
        })
        .finally(function() {
            if (btn) btn.disabled = false;
        });
    };

    function pollHardwareStatus() {
        if (document.hidden) return;
        fetch(hardwareStatusUrl, { cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.ok ? r.json() : null; })
            .then(function(data) {
                if (!data || data.status !== 'success') return;
                var sig = data.state_signature || '';
                var changed = (lastStateSig !== null && sig !== lastStateSig);
                var activeChanged = (Boolean(data.active) !== Boolean(lastActive));
                lastStateSig = sig;
                lastActive = Boolean(data.active);

                renderGlobalStatus(data);
                if (changed || activeChanged) {
                    if (typeof window.refreshSafetyMaps === 'function') window.refreshSafetyMaps();
                    var activeTag = document.activeElement ? document.activeElement.tagName : '';
                    var isTyping = (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT');
                    if (activeChanged && window.location.pathname !== '/map' && !isTyping) {
                        window.location.reload();
                    }
                }
            })
            .catch(function() {});
    }

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) pollHardwareStatus();
    });
    pollHardwareStatus();
    setInterval(pollHardwareStatus, 1500);
})();
</script>
@stack('scripts')
</body>
</html>
