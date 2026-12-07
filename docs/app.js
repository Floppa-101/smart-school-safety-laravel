(function () {
    'use strict';

    const store = window.SafetyStore;
    const root = document.getElementById('app-root');

    const state = {
        flashSuccess: null,
        flashError: null,
        selectedMapCode: '1',
        mapView: 'top',
        selectedReportIncidentId: 0,
        incidentFilter: 'all',
        offCampusLat: '',
        offCampusLon: '',
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function googleSvgEmblem() {
        return `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M21.8055 10.0415H21V10H12V14H17.6515C16.827 16.3285 14.6115 18 12 18C8.6865 18 6 15.3135 6 12C6 8.6865 8.6865 6 12 6C13.5295 6 14.921 6.577 15.9805 7.5195L18.809 4.691C17.023 3.0265 14.634 2 12 2C6.4775 2 2 6.4775 2 12C2 17.5225 6.4775 22 12 22C17.5225 22 22 17.5225 22 12C22 11.3295 21.931 10.675 21.8055 10.0415Z" fill="#FFC107"/>
            <path d="M3.15295 7.3455L6.43845 9.755C7.32745 7.554 9.48045 6 12 6C13.5295 6 14.921 6.577 15.9805 7.5195L18.809 4.691C17.023 3.0265 14.634 2 12 2C8.15895 2 4.82795 4.1685 3.15295 7.3455Z" fill="#FF3D00"/>
            <path d="M12 22C14.583 22 16.93 21.0115 18.7045 19.404L15.6095 16.785C14.5718 17.5742 13.3037 18.0011 12 18C9.39903 18 7.19053 16.3415 6.35853 14.027L3.09753 16.5395C4.75253 19.778 8.11353 22 12 22Z" fill="#4CAF50"/>
            <path d="M21.8055 10.0415H21V10H12V14H17.6515C17.2571 15.1082 16.5467 16.0766 15.608 16.7855L15.6095 16.7845L18.7045 19.4035C18.4855 19.6025 22 17 22 12C22 11.3295 21.931 10.675 21.8055 10.0415Z" fill="#1976D2"/>
        </svg>`;
    }

    function getRoute() {
        const raw = window.location.hash.replace(/^#\/?/, '');
        const parts = raw.split('?');
        return {
            path: parts[0] || '',
            query: new URLSearchParams(parts[1] || ''),
        };
    }

    function navigate(path) {
        window.location.hash = '#/' + path.replace(/^\/+/, '');
    }

    function setFlash(successMsg, errorMsg) {
        state.flashSuccess = successMsg || null;
        state.flashError = errorMsg || null;
    }

    function consumeFlashHtml() {
        let html = '';
        if (state.flashSuccess) {
            html += `<div id="alert-success" style="background:#f0fdf4;border:1px solid #bbf7d0;border-left:4px solid #00a86b;border-radius:8px;padding:0.85rem 1.25rem;margin-bottom:1.25rem;" role="alert">
                <div style="font-size:0.95rem;font-weight:600;color:#166534;display:flex;align-items:center;gap:0.5rem;">
                    <i class="pi pi-check-circle" style="color:#00a86b;font-size:1.2rem;"></i>
                    <span>${escapeHtml(state.flashSuccess)}</span>
                </div>
            </div>`;
        }
        if (state.flashError) {
            html += `<div id="alert-error" style="background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #ef4444;border-radius:8px;padding:0.85rem 1.25rem;margin-bottom:1.25rem;" role="alert">
                <div style="font-size:0.92rem;font-weight:600;color:#991b1b;display:flex;align-items:center;gap:0.4rem;">
                    <i class="pi pi-exclamation-triangle" style="color:#ef4444;"></i>
                    <span>${escapeHtml(state.flashError)}</span>
                </div>
            </div>`;
        }
        state.flashSuccess = null;
        state.flashError = null;
        return html;
    }

    function renderLogin() {
        const roles = store.QUICK_LOGIN_ROLES;
        const buttonsHtml = Object.keys(roles)
            .map((key) => {
                const m = roles[key];
                return `<button type="button" class="role-sso-btn" data-role-login="${escapeHtml(key)}">
                    <span class="role-sso-emblem" aria-hidden="true">${googleSvgEmblem()}</span>
                    <span class="role-sso-body">
                        <span class="role-sso-title-row">
                            <span class="role-sso-title">Sign in as ${escapeHtml(m.title)}</span>
                            <span class="role-sso-pill" style="color:${escapeHtml(m.accent)};">${escapeHtml(m.thai)}</span>
                        </span>
                        <span class="role-sso-desc">${escapeHtml(m.desc)}</span>
                    </span>
                    <i class="pi pi-arrow-right role-sso-arrow" aria-hidden="true"></i>
                </button>`;
            })
            .join('');

        const errHtml = state.flashError
            ? `<div style="background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #ef4444;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;color:#991b1b;font-size:0.88rem;">${escapeHtml(state.flashError)}</div>`
            : '';
        state.flashError = null;
        state.flashSuccess = null;

        root.innerHTML = `<div class="login-stage">
            <div class="login-card">
                <div style="text-align:center;margin-bottom:1.35rem;">
                    <img src="./assets/img/TP_Logo.png" alt="TP Logo" style="width:68px;height:auto;margin-bottom:0.65rem;">
                    <h1 style="margin:0;font-size:1.35rem;font-weight:700;color:#0f172a;">Smart School Safety (ECIMS)</h1>
                    <p style="margin:0.25rem 0 0;font-size:0.84rem;color:#64748b;">เลือกบทบาทเพื่อเข้าสู่ระบบได้ทันทีในคลิกเดียว (One-Click Role Sign-In)</p>
                </div>
                ${errHtml}
                <div class="role-sso-list" role="group" aria-label="One-Click Role Sign-In">${buttonsHtml}</div>
                <div class="login-notice">
                    <i class="pi pi-database" style="margin-top:2px;flex-shrink:0;"></i>
                    <span>ฐานข้อมูลบทบาทและบัญชีผู้ใช้ยังคงอยู่ครบถ้วน โดยปิดการบังคับตรวจสอบรหัสผ่านเพื่อให้เข้าสู่ระบบตามบทบาทได้ทันที (บันทึกข้อมูลลงเบราว์เซอร์อัตโนมัติ)</span>
                </div>
                <details class="legacy-details">
                    <summary><i class="pi pi-sliders-h" style="margin-right:4px;"></i>ตัวเลือกเพิ่มเติม (เข้าสู่ระบบด้วยชื่อบัญชี)</summary>
                    <form id="legacy-login-form" style="margin-top:0.85rem;">
                        <div style="margin-bottom:0.65rem;">
                            <label for="legacy_username" style="display:block;font-size:0.82rem;font-weight:600;color:#334155;margin-bottom:0.25rem;">ชื่อบัญชีผู้ใช้ (Username)</label>
                            <input type="text" id="legacy_username" name="username" style="width:100%;padding:0.55rem 0.75rem;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;" placeholder="เช่น admin1, staff1, student1">
                        </div>
                        <div style="margin-bottom:0.85rem;">
                            <label for="legacy_password" style="display:block;font-size:0.82rem;font-weight:600;color:#334155;margin-bottom:0.25rem;">รหัสผ่าน (ไม่บังคับ)</label>
                            <input type="password" id="legacy_password" name="password" style="width:100%;padding:0.55rem 0.75rem;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;" placeholder="password123">
                        </div>
                        <button type="submit" style="width:100%;padding:0.6rem 1rem;border:none;border-radius:8px;background:#0f172a;color:#ffffff;font-weight:600;font-size:0.88rem;cursor:pointer;">เข้าสู่ระบบด้วยบัญชีผู้ใช้</button>
                    </form>
                </details>
            </div>
        </div>`;

        root.querySelectorAll('[data-role-login]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const roleKey = btn.getAttribute('data-role-login');
                const res = store.loginAsRole(roleKey);
                if (!res.ok) {
                    setFlash(null, res.error);
                    render();
                    return;
                }
                setFlash(null, null);
                navigate('dashboard');
            });
        });

        const legacyForm = document.getElementById('legacy-login-form');
        if (legacyForm) {
            legacyForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const res = store.loginWithCredentials(
                    document.getElementById('legacy_username').value,
                    document.getElementById('legacy_password').value
                );
                if (!res.ok) {
                    setFlash(null, res.error);
                    render();
                    return;
                }
                navigate('dashboard');
            });
        }
    }

    function renderLocationPicker({ id, inputId, value, required, label, collapsible, startOpen, initialView, isMainMap }) {
        const cleanVal = String(value || '').trim();
        const isValid = store.isValidMapCode(cleanVal);
        const selFloor = isValid ? Number(cleanVal[1]) : 0;
        const selRoom = isValid ? Number(cleanVal[2]) : 0;
        const resolvedView = (initialView || (isValid ? 'front' : 'top')) === 'front' ? 'front' : 'top';
        const openPanel = startOpen !== undefined ? startOpen : !collapsible;

        // Collect all 4 floors risk data
        let dangerCount = 0;
        let warningCount = 0;
        let offlineCount = 0;
        const floorData = {};
        [1, 2, 3, 4].forEach((fl) => {
            const d = store.getMapData(fl);
            floorData[fl] = d;
            Object.keys(d.zones || {}).forEach((k) => {
                const z = d.zones[k];
                if (z === 'danger') dangerCount++;
                else if (z === 'warning') warningCount++;
                else if (z === 'sensor_offline') offlineCount++;
            });
        });

        let bldgClass = '';
        let pillClass = '';
        let pillText = 'สถานะปกติ';
        if (dangerCount > 0) {
            bldgClass = 'zone-danger';
            pillClass = 'is-danger';
            pillText = `พื้นที่เสี่ยง (${dangerCount} จุด)`;
        } else if (warningCount > 0) {
            bldgClass = 'zone-warning';
            pillClass = 'is-warning';
            pillText = `เฝ้าระวัง (${warningCount} จุด)`;
        } else if (offlineCount > 0) {
            bldgClass = 'zone-sensor-offline';
            pillText = `เซนเซอร์ออฟไลน์ (${offlineCount} จุด)`;
        }

        let floorsHtml = '';
        for (let f = 1; f >= 1; f--) {
            const fd = floorData[f];
            const rooms = fd.rooms || [];
            const zones = fd.zones || {};
            let baysHtml = '';
            for (let r = 1; r <= 3; r++) {
                const code = String(r);
                const active = selFloor === f && selRoom === r;
                const rm = rooms[r - 1];
                const z = rm && zones[String(rm.room_id)] ? zones[String(rm.room_id)] : 'normal';
                let zoneCls = '';
                if (z === 'danger') zoneCls = 'zone-danger';
                else if (z === 'warning') zoneCls = 'zone-warning';
                else if (z === 'sensor_offline') zoneCls = 'zone-sensor-offline';
                else if (z === 'safe') zoneCls = 'zone-safe';

                baysHtml += `<button type="button"
                    class="safety-elevation-bay ${active ? 'selected' : ''} ${zoneCls}"
                    data-lp-floor="${f}" data-lp-room="${r}" data-lp-code="${code}"
                    aria-pressed="${active ? 'true' : 'false'}"
                    aria-label="อาคาร 1 ชั้น ${f} ห้อง ${r} รหัส ${code}"
                    ${z === 'sensor_offline' ? 'title="เซนเซอร์ออฟไลน์/ขัดข้อง (Blind Spot) — ต้องตรวจสอบพื้นที่ด้วยตนเอง"' : ''}>
                    <span class="safety-elevation-bay-dot" aria-hidden="true"></span>
                    <span class="safety-elevation-bay-code font-mono">${code}</span>
                    <span class="safety-elevation-bay-label">ห้อง ${r}</span>
                </button>`;
            }
            floorsHtml += `<div class="safety-elevation-floor ${selFloor === f ? 'is-active-floor' : ''}" data-lp-floor-row="${f}">
                <div class="safety-elevation-stair safety-elevation-stair--left" aria-hidden="true">
                    <span class="safety-elevation-stair-fl font-mono">${f}F</span>
                    <span class="safety-elevation-stair-lbl">บันไดซ้าย</span>
                </div>
                <div class="safety-elevation-bays" role="group" aria-label="ชั้น ${f}">${baysHtml}</div>
                <div class="safety-elevation-stair safety-elevation-stair--right" aria-hidden="true">
                    <span class="safety-elevation-stair-lbl">บันไดขวา</span>
                </div>
            </div>`;
        }

        return `<div class="safety-lp" id="${escapeHtml(id)}" data-location-picker data-input-id="${escapeHtml(inputId)}">
            <div class="safety-lp-input-row">
                <label for="${escapeHtml(inputId)}" class="form-label" style="display:block;margin-bottom:0.35rem;">
                    ${escapeHtml(label || 'รหัสห้อง (1–3)')} ${required ? '<span style="color:#ef4444;" aria-hidden="true">*</span>' : ''}
                </label>
                <div class="safety-lp-input-wrap">
                    <input type="text" id="${escapeHtml(inputId)}" name="location_code" inputmode="numeric" maxlength="1" pattern="[1-3]"
                        ${required ? 'required' : ''} placeholder="เช่น 1" value="${escapeHtml(cleanVal)}"
                        class="form-control font-mono" style="font-size:1.1rem;font-weight:700;letter-spacing:0.1em;" data-lp-input>
                    ${collapsible ? `<button type="button" class="btn btn-outline safety-lp-toggle-btn" data-lp-toggle aria-expanded="${openPanel ? 'true' : 'false'}">
                        <i class="pi pi-map" aria-hidden="true"></i><span>${openPanel ? 'ซ่อนแผนผัง' : 'เลือกจากแผนผัง'}</span>
                    </button>` : ''}
                </div>
                <div class="safety-lp-hint">พิมพ์รหัส 1–3 (อาคาร 1 · ชั้น 1 · ห้อง 1–3) หรือแตะเลือกห้องบนแผนผังด้านล่าง</div>
                <div id="${escapeHtml(inputId)}_error" role="alert" aria-live="polite" style="display:none;margin-top:0.35rem;font-size:0.82rem;font-weight:600;color:#ef4444;"></div>
            </div>
            <div class="safety-lp-map-box" data-lp-panel ${openPanel ? '' : 'hidden'}>
                <div class="safety-lp-map-root" id="${escapeHtml(id)}-map" data-safety-map>
                    <div ${isMainMap ? 'id="map-view-top"' : ''} class="safety-lp-view" data-lp-view="top" ${resolvedView !== 'top' ? 'hidden' : ''}>
                        <div class="safety-lp-bar">
                            <span class="safety-lp-bar-title">ผังโรงเรียน (มุมมองด้านบน)</span>
                            <span class="safety-lp-bar-note">แตะที่อาคารเพื่อเลือกห้อง</span>
                        </div>
                        <div class="safety-topview-canvas" role="region" aria-label="ผังโรงเรียน มุมมองด้านบน">
                            <div class="safety-topview-building-zone">
                                <button type="button" class="safety-topview-building ${bldgClass}" data-topview-building="1" data-lp-open-building="1">
                                    <span class="safety-topview-building-head">
                                        <span class="safety-topview-building-title">อาคาร 1</span>
                                        <span class="safety-topview-building-pill ${pillClass}" data-lp-b1-status>${escapeHtml(pillText)}</span>
                                    </span>
                                    <span class="safety-topview-building-meta font-mono">1 ชั้น · 3 ห้อง (1–3)</span>
                                    <span class="safety-topview-building-cta">แตะเพื่อเลือกชั้นและห้อง →</span>
                                </button>
                            </div>
                            <div class="safety-topview-field">สนามหน้าอาคาร</div>
                        </div>
                    </div>
                    <div ${isMainMap ? 'id="map-view-front"' : ''} class="safety-lp-view" data-lp-view="front" ${resolvedView !== 'front' ? 'hidden' : ''}>
                        <div class="safety-lp-bar">
                            <button type="button" class="safety-back-btn safety-back-btn--sm" data-lp-back><span>← กลับผังโรงเรียน</span></button>
                            <span class="safety-lp-bar-title">อาคาร 1 (มุมมองด้านหน้า)</span>
                        </div>
                        <div class="safety-elevation-shell" role="region" aria-label="แผนผังมุมมองด้านหน้า อาคาร 1">
                            <div class="safety-elevation-facade">${floorsHtml}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function bindLocationPickers(onPick) {
        document.querySelectorAll('[data-safety-map]').forEach((mapRoot) => {
            const picker = mapRoot.closest('[data-location-picker]');
            const input = picker ? picker.querySelector('[data-lp-input]') : null;
            const panel = picker ? picker.querySelector('[data-lp-panel]') : null;
            const toggleBtn = picker ? picker.querySelector('[data-lp-toggle]') : null;
            const topView = mapRoot.querySelector('[data-lp-view="top"]');
            const frontView = mapRoot.querySelector('[data-lp-view="front"]');
            const openBldg = mapRoot.querySelector('[data-lp-open-building]');
            const backBtn = mapRoot.querySelector('[data-lp-back]');
            const bays = mapRoot.querySelectorAll('[data-lp-code]');
            const rows = mapRoot.querySelectorAll('[data-lp-floor-row]');

            function setView(name) {
                if (topView) topView.hidden = name !== 'top';
                if (frontView) frontView.hidden = name !== 'front';
                if (onPick && mapRoot.id === 'main-map-map') state.mapView = name;
            }

            function highlight(code, openFront) {
                const valid = store.isValidMapCode(code);
                const fl = valid ? code[1] : '';
                bays.forEach((b) => {
                    const m = valid && b.getAttribute('data-lp-code') === code;
                    b.classList.toggle('selected', m);
                    b.setAttribute('aria-pressed', m ? 'true' : 'false');
                });
                rows.forEach((r) => r.classList.toggle('is-active-floor', valid && r.getAttribute('data-lp-floor-row') === fl));
                if (valid && openFront) setView('front');
            }

            if (toggleBtn && panel) {
                toggleBtn.addEventListener('click', () => {
                    const isHidden = panel.hidden;
                    panel.hidden = !isHidden;
                    toggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                    const span = toggleBtn.querySelector('span');
                    if (span) span.textContent = isHidden ? 'ซ่อนแผนผัง' : 'เลือกจากแผนผัง';
                });
            }
            if (openBldg) openBldg.addEventListener('click', () => setView('front'));
            if (backBtn) backBtn.addEventListener('click', () => setView('top'));

            bays.forEach((b) => {
                b.addEventListener('click', () => {
                    const code = b.getAttribute('data-lp-code');
                    if (input) input.value = code;
                    highlight(code, true);
                    if (onPick) onPick(code);
                });
            });

            if (input) {
                input.addEventListener('input', () => {
                    const cleaned = input.value.replace(/\D/g, '').slice(0, 3);
                    if (input.value !== cleaned) input.value = cleaned;
                    highlight(cleaned, true);
                    if (store.isValidMapCode(cleaned) && onPick) onPick(cleaned);
                });
            }
        });
    }

    function renderDashboard(user) {
        const activeIncidents = store.getActiveIncidents();
        const activeIncident = activeIncidents[0] || null;
        const metrics = activeIncident
            ? store.getSummaryMetrics(activeIncident.incident_id)
            : { total_users: 0, confirmed_users: 0, unconfirmed_users: 0, need_help_count: 0, evacuated_off_campus_count: 0 };
        const userStatus = activeIncident ? store.getUserLocationForIncident(activeIncident.incident_id, user.user_id) : null;
        const sosUsers =
            activeIncident && user.hasRole(['staff', 'admin', 'super_admin'])
                ? store.getAllConfirmedUsers(activeIncident.incident_id).filter((u) => Number(u.needs_help) === 1)
                : [];

        let alertBanner = '';
        if (activeIncident) {
            const typeName = store.TYPE_THAI_NAMES[activeIncident.incident_type] || store.TYPE_THAI_NAMES.general_emergency;
            const protocols =
                activeIncident.incident_type === 'fire'
                    ? `<div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-directions"></i></div><div><div style="font-weight:700;font-size:0.84rem;color:#991b1b;">1. หนี (Run)</div><div style="font-size:0.78rem;color:#475569;">ก้มต่ำหลบควัน ใช้บันไดหนีไฟ ห้ามใช้ลิฟต์ มุ่งหน้าสู่จุดรวมพล</div></div></div>
                       <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-map-marker"></i></div><div><div style="font-weight:700;font-size:0.84rem;color:#991b1b;">2. ยืนยันจุดปลอดภัย</div><div style="font-size:0.78rem;color:#475569;">เมื่อถึงพื้นที่ปลอดภัย กดยืนยันตำแหน่งในระบบทันที</div></div></div>
                       <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-phone"></i></div><div><div style="font-weight:700;font-size:0.84rem;color:#991b1b;">3. ขอความช่วยเหลือ (SOS)</div><div style="font-size:0.78rem;color:#475569;">หากติดค้างหรือมีควันปิดทาง กด SOS พร้อมระบุห้อง</div></div></div>`
                    : `<div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-directions"></i></div><div><div style="font-weight:700;font-size:0.84rem;color:#991b1b;">1. หนี (Run)</div><div style="font-size:0.78rem;color:#475569;">หากมีเส้นทางปลอดภัย ให้ออกจากพื้นที่เสี่ยงโดยเร็วที่สุด</div></div></div>
                       <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-lock"></i></div><div><div style="font-weight:700;font-size:0.84rem;color:#991b1b;">2. ซ่อน (Hide)</div><div style="font-size:0.78rem;color:#475569;">ล็อกประตู ปิดไฟ ปิดเสียงโทรศัพท์ และหลบให้พ้นสายตา</div></div></div>
                       <div class="safety-protocol-step"><div class="safety-protocol-badge"><i class="pi pi-shield"></i></div><div><div style="font-weight:700;font-size:0.84rem;color:#991b1b;">3. สู้ (Fight)</div><div style="font-size:0.78rem;color:#475569;">เป็นทางเลือกสุดท้ายเมื่อจวนตัว ใช้สิ่งของใกล้ตัวป้องกันตัว</div></div></div>`;

            alertBanner = `<section id="active-emergency-alert" style="background:#fffdfd;border:1px solid #fecaca;border-left:5px solid #ef4444;border-radius:10px;padding:1.15rem 1.25rem;margin-bottom:1rem;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
                    <div style="flex:1 1 480px;">
                        <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.4rem;flex-wrap:wrap;">
                            <span class="p-tag p-tag-danger" style="font-size:0.72rem;padding:2px 6px;font-weight:700;">ฉุกเฉินระดับ: ${escapeHtml(activeIncident.severity)}</span>
                            ${activeIncidents.length > 1 ? `<span class="p-tag p-tag-warning" style="font-size:0.72rem;padding:2px 6px;font-weight:700;">มีเหตุการณ์พร้อมกัน ${activeIncidents.length} จุด</span>` : ''}
                            ${Number(activeIncident.report_count || 1) > 1 ? `<span class="p-tag p-tag-info" style="font-size:0.72rem;padding:2px 6px;font-weight:700;">มีผู้รายงานซ้ำ ${Number(activeIncident.report_count)} คน</span>` : ''}
                            <h3 style="margin:0;color:#991b1b;font-size:1.15rem;font-weight:700;">${escapeHtml(typeName)}</h3>
                        </div>
                        <div style="font-size:0.88rem;color:#334155;line-height:1.45;margin-bottom:0.5rem;">
                            จุดเกิดเหตุ: <b>${escapeHtml(activeIncident.building_name)} ชั้น ${escapeHtml(activeIncident.floor_number)}</b> (${escapeHtml(activeIncident.room_name || 'พื้นที่ทั่วไป')})
                            <span style="color:#64748b;margin-left:6px;">(เวลา: ${escapeHtml(activeIncident.announced_at)})</span>
                        </div>
                        ${activeIncident.description ? `<div style="padding:0.6rem 0.85rem;background:#ffffff;border-radius:6px;border:1px solid #fed7d7;font-size:0.88rem;color:#991b1b;line-height:1.45;"><i class="pi pi-info-circle" style="margin-right:4px;"></i> <b>คำสั่งการ:</b> ${escapeHtml(activeIncident.description)}</div>` : ''}
                    </div>
                    <div class="safety-alert-actions">
                        <a href="#/confirm-location" class="btn btn-primary" style="font-weight:700;"><i class="pi pi-check-circle"></i><span>ยืนยันความปลอดภัย</span></a>
                        <a href="#/map" class="btn btn-outline" style="font-weight:600;"><i class="pi pi-map"></i><span>แผนผังหนีภัย</span></a>
                    </div>
                </div>
                <div class="safety-protocol-grid">${protocols}</div>
            </section>`;
        } else {
            alertBanner = `<section id="normal-status-banner" style="background:#ffffff;border-radius:10px;border:1px solid #e2e8f0;padding:1rem 1.25rem;margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.85rem;">
                <div style="display:flex;align-items:center;gap:0.85rem;">
                    <div style="width:38px;height:38px;border-radius:50%;background:#f8fafc;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;color:#00a86b;flex-shrink:0;"><i class="pi pi-check" style="font-size:1.1rem;"></i></div>
                    <div>
                        <h3 style="margin:0;color:#1e293b;font-size:0.95rem;font-weight:600;">สถานการณ์ปกติ (Normal Condition)</h3>
                        <p style="margin:0.15rem 0 0;color:#64748b;font-size:0.82rem;line-height:1.4;">ไม่มีเหตุการณ์ฉุกเฉินหรือภัยคุกคามในสถานศึกษา</p>
                    </div>
                </div>
            </section>`;
        }

        let userTag = '';
        if (activeIncident && userStatus) {
            if (Number(userStatus.needs_help)) userTag = '<span class="p-tag p-tag-danger">กำลังรอช่วยเหลือ (SOS)</span>';
            else if (userStatus.status === 'evacuated_off_campus') userTag = '<span style="font-weight:600;color:#0284c7;">อพยพออกนอกพื้นที่แล้ว (ปลอดภัย)</span>';
            else userTag = `<span class="p-tag p-tag-success">ยืนยันแล้ว: ${escapeHtml(userStatus.room_name || '')}</span>`;
        } else if (activeIncident) {
            userTag = '<span class="p-tag p-tag-warning">ยังไม่ยืนยันตำแหน่ง</span>';
        }

        let staffSection = '';
        if (user.hasRole(['staff', 'admin', 'super_admin'])) {
            let body = '';
            if (activeIncident && sosUsers.length > 0) {
                const rows = sosUsers
                    .map(
                        (u) => `<tr style="background:#ffffff;border-bottom:1px solid #fee2e2;">
                            <td style="font-weight:600;color:#1e293b;">${escapeHtml(u.full_name)}</td>
                            <td style="color:#475569;">${escapeHtml(u.room_name || '-')}</td>
                            <td style="font-weight:600;color:#991b1b;">${escapeHtml(u.help_details)}</td>
                            <td class="font-mono" style="font-size:0.8rem;color:#64748b;">${escapeHtml(u.updated_at)}</td>
                        </tr>`
                    )
                    .join('');
                body = `<div class="table-responsive" style="border-color:#fecaca;"><table class="tp-table"><thead><tr style="background:#fef2f2;color:#991b1b;"><th>ชื่อ-สกุล</th><th>ห้อง / ตำแหน่ง</th><th>รายละเอียดอาการ / สถานการณ์</th><th>เวลา</th></tr></thead><tbody>${rows}</tbody></table></div>`;
            } else if (activeIncident) {
                body = `<div style="font-size:0.88rem;color:#64748b;padding:0.5rem 0;"><i class="pi pi-check" style="color:#00a86b;margin-right:4px;"></i> ขณะนี้ยังไม่มีผู้ส่งคำขอความช่วยเหลือฉุกเฉิน (SOS)</div>`;
            } else {
                body = `<div style="font-size:0.88rem;color:#64748b;padding:0.25rem 0;">ไม่มีเหตุการณ์ฉุกเฉิน เจ้าหน้าที่เตรียมพร้อมตามปกติ</div>`;
            }
            staffSection = `<section id="staff-controls" class="safety-card"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.65rem;border-bottom:1px solid #f1f5f9;padding-bottom:0.5rem;"><h3 style="margin:0;font-size:0.95rem;font-weight:700;color:#1e293b;">ติดตามการกู้ภัย (Rescue Monitor)</h3></div>${body}</section>`;
        }

        let adminSection = '';
        if (user.hasRole(['super_admin', 'admin'])) {
            adminSection = `<section id="admin-controls" class="safety-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.65rem;border-bottom:1px solid #f1f5f9;padding-bottom:0.5rem;"><h3 style="margin:0;font-size:0.95rem;font-weight:700;color:#1e293b;">เครื่องมือผู้ดูแลระบบ</h3></div>
                <div class="safety-actions-grid">
                    <a href="#/incidents" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-volume-up"></i></div><div><div class="safety-action-title">จัดการเหตุฉุกเฉิน</div><div class="safety-action-desc">ประกาศ / อัปเดตสถานะ</div></div></a>
                    <a href="#/map" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-map"></i></div><div><div class="safety-action-title">แผนผังอาคาร</div><div class="safety-action-desc">ตรวจสอบผังและทางหนีไฟ</div></div></a>
                    <a href="#/users" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-users"></i></div><div><div class="safety-action-title">จัดการผู้ใช้งาน</div><div class="safety-action-desc">รายชื่อและสิทธิ์</div></div></a>
                    <a href="#/buildings" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-building"></i></div><div><div class="safety-action-title">จัดการอาคาร/ห้อง</div><div class="safety-action-desc">โครงสร้างพื้นที่</div></div></a>
                    <a href="#/reports" class="safety-action-item"><div class="safety-action-icon"><i class="pi pi-chart-bar"></i></div><div><div class="safety-action-title">รายงานความปลอดภัย</div><div class="safety-action-desc">สรุปผลและสถิติ</div></div></a>
                </div>
            </section>`;
        }

        return `<div class="safety-card" id="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                <div>
                    <h2 style="margin:0;font-size:1.25rem;font-weight:700;color:#0f172a;">ภาพรวมระบบความปลอดภัย</h2>
                    <p style="margin:0.2rem 0 0;color:#64748b;font-size:0.85rem;">
                        ผู้ใช้งาน: <b style="color:#334155;">${escapeHtml(user.display_name)}</b>
                        ${user.class_dept ? `<span style="color:#cbd5e1;margin:0 4px;">•</span> ${escapeHtml(user.class_dept)}` : ''}
                    </p>
                </div>
                <div style="display:flex;align-items:center;gap:0.65rem;flex-wrap:wrap;">
                    <button type="button" id="btn-report-incident" onclick="window.__openReportModal()" class="btn" style="padding:0.5rem 1rem;border-radius:8px;font-weight:700;background:#fff1f2;color:#dc2626;border:1px solid #fecaca;font-size:0.86rem;">
                        <i class="pi pi-exclamation-triangle"></i><span>แจ้งเหตุการณ์ (Report an Incident)</span>
                    </button>
                    ${activeIncident ? `<a href="#/status" class="btn btn-danger" style="padding:0.55rem 1.1rem;border-radius:8px;font-weight:700;font-size:0.88rem;"><i class="pi pi-megaphone"></i><span>แจ้งขอความช่วยเหลือ (SOS)</span></a>` : ''}
                </div>
            </div>
            ${alertBanner}
            <section id="user-actions" class="safety-card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                    <div>
                        <h3 style="margin:0;font-size:0.98rem;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                            <span>การระบุสถานะความปลอดภัยส่วนตัว</span>${userTag}
                        </h3>
                        <p style="margin:0.2rem 0 0;font-size:0.85rem;color:#64748b;">ยืนยันตำแหน่งของท่านเพื่อให้ระบบคำนวณเส้นทางหนีภัยและให้หน่วยกู้ภัยทราบสถานะ</p>
                    </div>
                    <div class="safety-action-row">
                        <a href="#/map" class="btn btn-outline" style="min-height:38px;padding:0.45rem 0.85rem;font-size:0.85rem;"><i class="pi pi-map"></i><span>แผนผังตึก</span></a>
                        <a href="#/confirm-location" class="btn btn-primary" style="min-height:38px;padding:0.45rem 0.85rem;font-size:0.85rem;"><i class="pi pi-check-circle"></i><span>ยืนยันตำแหน่ง</span></a>
                        <a href="#/status" class="btn btn-outline" style="min-height:38px;padding:0.45rem 0.85rem;font-size:0.85rem;"><i class="pi pi-heart"></i><span>สถานะ SOS</span></a>
                    </div>
                </div>
            </section>
            <section id="stats-overview">
                <div class="safety-stats-grid">
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">ผู้ใช้งานทั้งหมด</div><div class="safety-stat-val">${metrics.total_users}</div></div></div>
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยืนยันว่าปลอดภัย</div><div class="safety-stat-val" style="color:#00a86b;">${Math.max(0, metrics.confirmed_users - metrics.need_help_count)}</div></div></div>
                    <div class="safety-stat-card" style="${metrics.need_help_count > 0 ? 'border-color:#fca5a5;background:#fff8f8;' : ''}"><div><div class="safety-stat-lbl" style="${metrics.need_help_count > 0 ? 'color:#991b1b;' : ''}">ต้องการความช่วยเหลือ (SOS)</div><div class="safety-stat-val" style="color:${metrics.need_help_count > 0 ? '#ef4444' : '#1e293b'};">${metrics.need_help_count}</div></div></div>
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยังไม่ตอบกลับ</div><div class="safety-stat-val" style="color:#64748b;">${metrics.unconfirmed_users}</div></div></div>
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">อพยพออกนอกพื้นที่</div><div class="safety-stat-val" style="color:#0284c7;">${metrics.evacuated_off_campus_count || 0}</div></div></div>
                </div>
            </section>
            ${staffSection}
            ${adminSection}`;
    }

    function renderMap(user, query) {
        const qLoc = query.get('loc');
        if (qLoc && store.isValidMapCode(qLoc)) {
            state.selectedMapCode = qLoc;
            state.mapView = 'front';
        }
        const code = store.isValidMapCode(state.selectedMapCode) ? state.selectedMapCode : '1';
        const b = Number(code[0]);
        const f = Number(code[1]);
        const r = Number(code[2]);
        const mapData = store.getMapData(f);
        const safePath = mapData.safe_path || [];

        const badgeHtml =
            safePath.length > 0
                ? `<span class="p-tag p-tag-success"><i class="pi pi-directions" style="margin-right:4px;"></i> เส้นทางอพยพพร้อมใช้งาน (${safePath.length} จุด)</span>`
                : `<span class="p-tag p-tag-secondary"><i class="pi pi-check" style="color:#00a86b;margin-right:4px;"></i> เชื่อมต่อแผนผังครบ 4 ชั้นแล้ว (${escapeHtml(mapData.engine)})</span>`;

        const routeBoxHtml =
            safePath.length > 0
                ? `<div id="map-safe-route-box" style="margin-top:1rem;text-align:left;padding:0.85rem 1rem;border-radius:8px;background:#ecfdf5;border:1px solid #a7f3d0;font-size:0.86rem;color:#065f46;">
                    <b><i class="pi pi-directions"></i> เส้นทางหนีภัยแนะนำ (Dijkstra Safe Path):</b> ${safePath.join(' → ')} ${mapData.path_distance ? `<span class="font-mono">(ระยะทาง ~${mapData.path_distance} ม.)</span>` : ''}
                  </div>`
                : '';

        const sensorControls = user.hasRole(['staff', 'admin', 'super_admin'])
            ? `<div style="display:grid;grid-template-columns:1fr 1fr;gap:0.4rem;margin-top:0.25rem;">
                <button type="button" id="btn-report-sensor-fault" class="btn btn-outline" style="font-size:0.78rem;padding:0.45rem 0.5rem;border-color:#64748b;color:#334155;"><i class="pi pi-wrench"></i><span>แจ้งเซนเซอร์เสีย</span></button>
                <button type="button" id="btn-reset-sensor-online" class="btn btn-outline" style="font-size:0.78rem;padding:0.45rem 0.5rem;border-color:#10b981;color:#047857;"><i class="pi pi-refresh"></i><span>รีเซ็ตปกติ</span></button>
              </div>`
            : '';

        return `<div id="map-header" class="safety-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
                <div>
                    <h2 class="safety-page-title">แผนผังอาคารเรียนและเส้นทางหนีภัย</h2>
                    <p style="margin:0.2rem 0 0;color:#64748b;font-size:0.85rem;">ผังโรงเรียน (มุมมองด้านบน) และมุมมองด้านหน้าอาคารเรียน 1 • รหัสตำแหน่ง 3 หลัก</p>
                </div>
                <div id="map-live-route-badge" style="font-size:0.82rem;color:#475569;">${badgeHtml}</div>
            </div>
            <div class="safety-split-layout" style="margin-bottom:1.5rem;">
                <section id="map-diagram-section" class="safety-card" style="padding:1.25rem;margin-bottom:0;">
                    ${renderLocationPicker({ id: 'main-map', inputId: 'map_location_code', value: code, required: false, label: 'รหัสห้อง (1–3)', collapsible: false, startOpen: true, initialView: state.mapView, isMainMap: true })}
                    ${routeBoxHtml}
                </section>
                <aside class="safety-sticky-panel" style="display:flex;flex-direction:column;gap:1rem;">
                    <section id="selected-location-card" aria-live="polite" class="safety-card" style="text-align:center;padding:1.25rem;margin-bottom:0;border-color:#a7f3d0;background:#fcfffd;">
                        <div style="font-size:0.85rem;font-weight:600;color:#047857;margin-bottom:0.35rem;">รหัสตำแหน่งที่เลือก (Location Code)</div>
                        <div id="location-code-display" class="font-mono" style="font-size:clamp(2.5rem,5vw,3.5rem);font-weight:700;color:#00a86b;line-height:1.1;letter-spacing:0.08em;margin-bottom:0.65rem;">${code}</div>
                        <div style="display:inline-flex;align-items:center;gap:0.45rem;padding:0.4rem 0.85rem;border-radius:9999px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:0.86rem;font-weight:600;margin-bottom:1rem;">
                            <span>อาคาร <span id="lbl-building">${b}</span></span><span>•</span>
                            <span>ชั้น <span id="lbl-floor">${f}</span></span><span>•</span>
                            <span>ห้อง <span id="lbl-room">${r}</span></span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:0.5rem;">
                            <a id="btn-map-confirm-here" href="#/confirm-location?loc=${code}" class="btn btn-primary" style="width:100%;"><i class="pi pi-check-circle"></i><span>ยืนยันว่าฉันอยู่ห้องนี้</span></a>
                            ${sensorControls}
                        </div>
                    </section>
                    <section id="map-legend" class="safety-card" style="padding:1rem 1.25rem;margin-bottom:0;">
                        <div style="font-weight:700;color:#0f172a;font-size:0.92rem;margin-bottom:0.65rem;display:flex;align-items:center;gap:0.4rem;"><i class="pi pi-info-circle" style="color:#00a86b;"></i><span>คำอธิบายแผนผัง (Map Legend)</span></div>
                        <div style="display:grid;grid-template-columns:1fr;gap:0.5rem;font-size:0.84rem;color:#334155;">
                            <div style="display:flex;align-items:center;gap:0.55rem;"><span style="display:inline-block;width:15px;height:15px;background:#dcfce7;border:2px solid #00a86b;border-radius:4px;"></span><span><b>ตำแหน่งที่เลือก (Selected)</b></span></div>
                            <div style="display:flex;align-items:center;gap:0.55rem;"><span style="display:inline-block;width:15px;height:15px;background:#fee2e2;border:2px solid #ef4444;border-radius:4px;"></span><span><b>พื้นที่เสี่ยง/แจ้งเหตุ (Danger)</b></span></div>
                            <div style="display:flex;align-items:center;gap:0.55rem;"><span style="display:inline-block;width:15px;height:15px;background:#fef3c7;border:2px solid #f59e0b;border-radius:4px;"></span><span><b>เฝ้าระวัง (Warning)</b></span></div>
                            <div style="display:flex;align-items:center;gap:0.55rem;"><span style="display:inline-block;width:15px;height:15px;background:#f1f5f9;border:2px dashed #64748b;border-radius:4px;"></span><span><b>จุดอับสัญญาณ (Sensor Offline / Fault)</b></span></div>
                            <div style="display:flex;align-items:center;gap:0.55rem;"><span style="display:inline-block;width:15px;height:15px;background:#ffffff;border:1.5px solid #cbd5e1;border-radius:4px;"></span><span><b>ปกติ (Normal)</b></span></div>
                        </div>
                    </section>
                </aside>
            </div>`;
    }

    function renderConfirmLocation(user, query) {
        const activeIncident = store.getActiveIncident();
        const userLoc = activeIncident ? store.getUserLocationForIncident(activeIncident.incident_id, user.user_id) : null;
        const qLoc = query.get('loc') || '';
        const prefill = store.isValidMapCode(qLoc) ? qLoc : userLoc && store.isValidMapCode(userLoc.room_code || '') ? userLoc.room_code : '';

        const header = `<div class="safety-card" id="confirm-location-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
            <div><h2 class="safety-page-title">ยืนยันตำแหน่งและความปลอดภัย</h2><p style="margin:0.2rem 0 0;color:#64748b;font-size:0.85rem;">Emergency Location & Safety Status Check-in / SOS</p></div>
            <a href="#/map" class="btn btn-outline" style="min-height:36px;padding:0.4rem 0.85rem;font-size:0.85rem;"><i class="pi pi-map"></i><span>ดูแผนผังหนีภัย</span></a>
        </div>`;

        if (!activeIncident) {
            return `${header}<div class="safety-card" style="text-align:center;padding:3rem 1.5rem;background:#ffffff;border-radius:12px;border:1px solid #e2e8f0;">
                <div style="width:52px;height:52px;border-radius:50%;background:#f8fafc;border:1px solid #e2e8f0;display:inline-flex;align-items:center;justify-content:center;margin-bottom:0.85rem;color:#00a86b;"><i class="pi pi-shield" style="font-size:1.4rem;"></i></div>
                <h3 style="margin:0 0 0.35rem;font-size:1.1rem;font-weight:600;color:#1e293b;">ขณะนี้ไม่มีเหตุการณ์ฉุกเฉิน</h3>
                <p style="margin:0 auto;color:#64748b;font-size:0.88rem;max-width:420px;line-height:1.5;">ระบบเปิดรับการยืนยันตำแหน่งเฉพาะช่วงซ้อมอพยพหรือเมื่อมีประกาศเหตุฉุกเฉินจริง</p>
            </div>`;
        }

        let currentLocBanner = '';
        if (userLoc) {
            const locText =
                userLoc.status === 'evacuated_off_campus'
                    ? `ตำแหน่งล่าสุด: <b>อพยพออกนอกพื้นที่โรงเรียนแล้ว (OUTSIDE)</b> ${userLoc.location_note ? `<span style="color:#64748b;">(${escapeHtml(userLoc.location_note)})</span>` : ''}`
                    : `ตำแหน่งล่าสุด: <b>${escapeHtml(userLoc.building_name || '')} - ${escapeHtml(userLoc.room_name || '')}</b>`;
            const tagHtml = userLoc.needs_help
                ? '<span class="p-tag p-tag-danger" style="font-size:0.75rem;font-weight:700;"><i class="pi pi-exclamation-triangle"></i> ขอความช่วยเหลือ (SOS)</span>'
                : userLoc.status === 'evacuated_off_campus'
                    ? '<span style="font-size:0.85rem;font-weight:600;color:#0284c7;">อพยพออกนอกพื้นที่แล้ว (ปลอดภัย)</span>'
                    : '<span class="p-tag p-tag-success" style="font-size:0.75rem;font-weight:600;"><i class="pi pi-check"></i> ปลอดภัยแล้ว</span>';
            currentLocBanner = `<section class="safety-card" style="background:#f8fafc;border-radius:10px;padding:0.85rem 1.15rem;margin-bottom:1rem;"><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;"><div style="font-size:0.88rem;color:#334155;">${locText}</div><div>${tagHtml}</div></div></section>`;
        }

        return `${header}${currentLocBanner}
            <div class="safety-split-layout">
                <section class="safety-card" id="location-form-section" style="margin-bottom:0;">
                    <h3 style="margin:0 0 0.85rem 0;font-size:1.05rem;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:0.4rem;"><i class="pi pi-map-marker" style="color:#00a86b;"></i><span>เลือกตำแหน่งและระบุสถานะ</span></h3>
                    <form id="confirm-location-form" novalidate>
                        <div style="margin-bottom:1.1rem;">${renderLocationPicker({ id: 'confirm-location-picker', inputId: 'confirm_location_code', value: prefill, required: true, label: 'รหัสห้อง (Room Code 1–3)', collapsible: false, startOpen: true })}</div>
                        <div style="margin-bottom:1.25rem;">
                            <label for="help_details" style="display:block;font-weight:500;margin-bottom:0.35rem;color:#64748b;font-size:0.85rem;">ระบุอาการบาดเจ็บหรืออุปสรรค (เฉพาะกรณีขอความช่วยเหลือ SOS):</label>
                            <input type="text" id="help_details" class="form-control" value="${escapeHtml(userLoc ? userLoc.help_details : '')}" placeholder="เช่น บาดเจ็บที่ข้อเท้า, ประตูล็อค, มีควันหนาแน่น">
                        </div>
                        <div style="margin-bottom:1.1rem;padding:0.85rem;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px;">
                            <label for="location_note" style="display:block;font-weight:600;margin-bottom:0.35rem;color:#334155;font-size:0.85rem;">กรณีอพยพออกนอกพื้นที่โรงเรียนแล้ว (ไม่ต้องกรอกรหัสห้อง):</label>
                            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
                                <input type="text" id="location_note" class="form-control" style="flex:1 1 220px;" value="${escapeHtml(userLoc && userLoc.location_note ? userLoc.location_note : '')}" placeholder="เช่น อยู่ที่บ้าน, ร้านค้าฝั่งตรงข้ามโรงเรียน (ไม่บังคับ)">
                                <button type="button" id="btn-capture-gps" class="btn btn-outline" style="padding:0.5rem 0.8rem;font-size:0.82rem;border-radius:8px;"><i class="pi pi-compass"></i><span>แนบพิกัด GPS</span></button>
                            </div>
                            <div id="gps-status-hint" style="font-size:0.76rem;color:#64748b;margin-top:0.3rem;"></div>
                        </div>
                        <div class="safety-form-grid-2" style="margin-bottom:0.75rem;">
                            <button type="submit" data-action="safe" class="btn btn-primary" style="padding:0.8rem 1rem;font-size:0.95rem;border-radius:8px;"><i class="pi pi-check-circle"></i><span>ฉันปลอดภัยแล้ว</span></button>
                            <button type="submit" data-action="sos" class="btn btn-danger" style="padding:0.8rem 1rem;font-size:0.95rem;border-radius:8px;"><i class="pi pi-exclamation-triangle"></i><span>ขอความช่วยเหลือ (SOS)</span></button>
                        </div>
                        <button type="submit" data-action="evacuated_off_campus" class="btn btn-outline" style="width:100%;padding:0.75rem 1rem;font-size:0.92rem;border-radius:8px;font-weight:600;border-color:#0284c7;color:#0369a1;background:#f0f9ff;"><i class="pi pi-external-link"></i><span>อพยพออกนอกพื้นที่โรงเรียนแล้ว (ปลอดภัย)</span></button>
                    </form>
                </section>
                <aside class="safety-sticky-panel safety-card" style="margin-bottom:0;background:#fffdfd;border-color:#fecaca;">
                    <h4 style="margin:0 0 0.5rem;font-size:0.95rem;font-weight:700;color:#991b1b;display:flex;align-items:center;gap:0.4rem;"><i class="pi pi-shield"></i><span>แนวทางปฏิบัติขณะเกิดเหตุ</span></h4>
                    <ul style="margin:0;padding-left:1.15rem;font-size:0.84rem;color:#475569;line-height:1.65;">
                        <li><b>รหัส 3 หลัก:</b> หลักแรก = อาคาร (1), หลักสอง = ชั้น (1–4), หลักสาม = ห้อง (1–5)</li>
                        <li><b>ปลอดภัย:</b> กด "ฉันปลอดภัยแล้ว" เมื่อถึงจุดรวมพลหรือพื้นที่ปลอดภัย</li>
                        <li><b>ติดค้าง/บาดเจ็บ:</b> ระบุอาการและกด "ขอความช่วยเหลือ (SOS)" ทันที</li>
                    </ul>
                </aside>
            </div>`;
    }

    function renderStatus(user) {
        const activeIncident = store.getActiveIncident();
        const userLoc = activeIncident ? store.getUserLocationForIncident(activeIncident.incident_id, user.user_id) : null;
        const header = `<div class="safety-card" id="sos-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
            <div><h2 class="safety-page-title">สถานะความปลอดภัยและขอความช่วยเหลือ</h2><p style="margin:0.2rem 0 0;color:#64748b;font-size:0.85rem;">SOS Emergency Assistance & Safety Check-in</p></div>
            <a href="#/confirm-location" class="btn btn-outline" style="min-height:36px;padding:0.4rem 0.85rem;font-size:0.85rem;"><i class="pi pi-map-marker"></i><span>ระบุตำแหน่งห้อง (Check-in)</span></a>
        </div>`;

        if (!activeIncident) {
            return `${header}<div class="safety-card" id="no-incident-box" style="text-align:center;padding:3rem 1.5rem;background:#ffffff;border-radius:12px;border:1px solid #e2e8f0;">
                <h3 style="margin:0 0 0.35rem;font-size:1.1rem;font-weight:600;color:#1e293b;">สถานการณ์ปกติ (Normal Condition)</h3>
                <p style="margin:0 auto 1.25rem;color:#64748b;font-size:0.88rem;max-width:440px;">ไม่มีเหตุการณ์ฉุกเฉินหรือภัยคุกคามในสถานศึกษา ระบบเฝ้าระวังพร้อมทำงานตลอด 24 ชั่วโมง</p>
                <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:0.65rem;">
                    <a href="#/report-incident" class="btn btn-danger"><i class="pi pi-exclamation-triangle"></i><span>แจ้งเหตุการณ์ฉุกเฉิน</span></a>
                    <a href="#/confirm-location" class="btn btn-outline"><i class="pi pi-map-marker"></i><span>เช็คอินตำแหน่งห้อง</span></a>
                </div>
            </div>`;
        }

        const typeName = store.TYPE_THAI_NAMES[activeIncident.incident_type] || store.TYPE_THAI_NAMES.general_emergency;
        const statusTag =
            userLoc && Number(userLoc.needs_help)
                ? '<span class="p-tag p-tag-danger" style="font-size:0.78rem;font-weight:700;">กำลังรอความช่วยเหลือ (SOS)</span>'
                : userLoc
                    ? '<span class="p-tag p-tag-success" style="font-size:0.78rem;font-weight:600;">ปลอดภัยแล้ว</span>'
                    : '<span class="p-tag p-tag-secondary" style="font-size:0.78rem;">ยังไม่ได้บันทึกตำแหน่ง</span>';

        return `${header}
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:1rem;align-items:start;">
                <div style="display:flex;flex-direction:column;gap:1rem;">
                    <section class="safety-card" style="border:1px solid #fecaca;background:#fffdfd;margin:0;">
                        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.5rem;">
                            <span class="p-tag p-tag-danger" style="font-size:0.72rem;padding:2px 6px;font-weight:700;">ฉุกเฉินระดับ: ${escapeHtml(activeIncident.severity)}</span>
                            <strong style="color:#991b1b;font-size:1.05rem;">${escapeHtml(typeName)}</strong>
                        </div>
                        <div style="font-size:0.88rem;color:#475569;line-height:1.55;">
                            จุดเกิดเหตุ: <b>${escapeHtml(activeIncident.building_name)} ชั้น ${escapeHtml(activeIncident.floor_number)}</b> (${escapeHtml(activeIncident.room_name || 'พื้นที่ทั่วไป')})
                            ${activeIncident.description ? `<div style="margin-top:0.5rem;color:#991b1b;font-weight:500;"><i class="pi pi-info-circle"></i> ${escapeHtml(activeIncident.description)}</div>` : ''}
                        </div>
                    </section>
                    <section class="safety-card" style="margin:0;background:#f8fafc;" aria-live="polite">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.65rem;">
                            <div style="font-size:0.9rem;color:#334155;display:flex;align-items:center;flex-wrap:wrap;gap:0.45rem;">
                                <span>สถานะของคุณ:</span>${statusTag}
                                ${userLoc && userLoc.room_name ? `<span class="p-tag p-tag-secondary font-mono" style="font-size:0.76rem;">${escapeHtml(userLoc.room_name)}</span>` : ''}
                            </div>
                            <a href="#/confirm-location" class="btn btn-outline" style="min-height:36px;padding:0.35rem 0.75rem;font-size:0.82rem;">เปลี่ยนห้อง / ระบุรหัสห้อง</a>
                        </div>
                    </section>
                </div>
                <section class="safety-card" id="sos-trigger-section" style="margin:0;text-align:center;padding:1.5rem;">
                    <form id="form-trigger-sos">
                        <div style="text-align:left;margin-bottom:1rem;">
                            <label for="sos_details" style="display:block;font-weight:600;margin-bottom:0.35rem;color:#334155;font-size:0.88rem;">ระบุอาการบาดเจ็บหรืออุปสรรค (ถ้ามี):</label>
                            <input type="text" id="sos_details" class="form-control" placeholder="เช่น บาดเจ็บที่ขา, ประตูล็อค, มีควันไฟ">
                        </div>
                        <button type="submit" class="btn-sos" style="width:100%;"><i class="pi pi-exclamation-triangle"></i><span>[ SOS ] ส่งคำขอความช่วยเหลือฉุกเฉินทันที</span></button>
                    </form>
                    <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid #f1f5f9;">
                        <button type="button" id="btn-mark-safe" class="btn btn-outline" style="width:100%;border-color:#00a86b;color:#00a86b;font-weight:600;"><i class="pi pi-check"></i><span>ฉันปลอดภัยแล้ว (Mark as Safe)</span></button>
                    </div>
                </section>
            </div>`;
    }

    function renderReportIncidentPage(query) {
        const prefill = store.isValidMapCode(query.get('loc') || '') ? query.get('loc') : '';
        return `<div class="report-page-shell">
            <header class="safety-card report-page-header" id="report-incident-header">
                <div class="report-page-title-wrap">
                    <span class="report-page-icon-badge" aria-hidden="true"><i class="pi pi-exclamation-triangle"></i></span>
                    <div><h2 class="report-page-title">รายงานเหตุการณ์ (Report an Incident)</h2><p class="report-page-subtitle">แจ้งเหตุฉุกเฉินภายในโรงเรียนเพื่อส่งต่อทีมความปลอดภัยทันที</p></div>
                </div>
                <a href="#/dashboard" class="report-page-back-btn"><i class="pi pi-arrow-left"></i><span>กลับ</span></a>
            </header>
            <section class="safety-card report-page-card">
                <form id="page-report-form" class="report-page-form" novalidate>
                    <fieldset class="report-page-group">
                        <legend class="report-page-group-legend"><span class="report-page-step-num">1</span><span>สถานที่และประเภทเหตุ</span></legend>
                        <div class="report-page-field">
                            ${renderLocationPicker({ id: 'report-location-picker', inputId: 'report_location_code', value: prefill, required: true, label: 'รหัสห้อง 3 หลัก (Room Code)', collapsible: true, startOpen: false })}
                        </div>
                        <div class="report-page-grid-2">
                            <div class="report-page-field">
                                <label for="page_incident_type" class="form-label report-page-label">ประเภทของเหตุ (Incident Type) <span class="report-page-req">*</span></label>
                                <select id="page_incident_type" class="form-control report-page-control">
                                    <option value="fire">อัคคีภัย / ไฟไหม้ (Fire)</option>
                                    <option value="threat">บุคคลภายนอกคุกคาม / ผู้บุกรุก (Active Threat)</option>
                                    <option value="general_emergency" selected>เหตุฉุกเฉินทั่วไป / อุบัติเหตุ (General Emergency)</option>
                                </select>
                            </div>
                            <div class="report-page-field">
                                <label for="page_severity" class="form-label report-page-label">ระดับความเร่งด่วน (Urgency Level)</label>
                                <select id="page_severity" class="form-control report-page-control">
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
                            <label for="page_description" class="form-label report-page-label">รายละเอียดเหตุการณ์ (Description) <span class="report-page-req">*</span></label>
                            <textarea id="page_description" rows="4" required class="form-control report-page-textarea" placeholder="ระบุสิ่งที่พบเห็นและข้อมูลสำคัญ..."></textarea>
                        </div>
                    </fieldset>
                    <div class="report-page-actions"><button type="submit" class="btn btn-danger report-page-submit"><i class="pi pi-send"></i><span>ส่งรายงานเหตุฉุกเฉินทันที</span></button></div>
                </form>
            </section>
        </div>`;
    }

    function renderNotifications(user) {
        const list = store.getUserNotifications(user.user_id);
        const unread = list.filter((n) => n.status !== 'read').length;

        const header = `<div class="safety-card" id="notifications-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
            <div><h2 style="margin:0;font-size:1.25rem;font-weight:700;color:#0f172a;">การแจ้งเตือนเหตุฉุกเฉิน</h2><p style="margin:0.2rem 0 0;color:#64748b;font-size:0.85rem;">Emergency Broadcast & Notifications</p></div>
            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                <span style="font-size:0.82rem;color:#64748b;">${list.length > 0 ? `${list.length} ข้อความ` : 'ไม่มีข้อความ'}</span>
                ${unread > 0 ? `<button type="button" id="btn-mark-all-read" class="btn btn-outline" style="min-height:36px;padding:0.35rem 0.85rem;font-size:0.82rem;"><i class="pi pi-check-square"></i><span>อ่านทั้งหมด (${unread})</span></button>` : ''}
            </div>
        </div>`;

        if (list.length === 0) {
            return `${header}<div class="safety-card" id="notifications-empty" style="text-align:center;padding:3.5rem 1.5rem;background:#ffffff;border-radius:12px;border:1px solid #e2e8f0;">
                <h3 style="margin:0 0 0.35rem;font-size:1.15rem;font-weight:600;color:#1e293b;">ไม่มีการแจ้งเตือน</h3>
                <p style="margin:0 auto;color:#64748b;font-size:0.9rem;max-width:440px;">ยังไม่มีประวัติการแจ้งเตือนเหตุฉุกเฉินสำหรับบัญชีของท่าน ทุกพื้นที่อยู่ในสภาวะปกติ</p>
            </div>`;
        }

        const cards = list
            .map((n) => {
                const isUnread = n.status !== 'read';
                const ch =
                    n.channel === 'push'
                        ? 'IoT / Push Alert'
                        : n.channel === 'line'
                            ? 'LINE Notify'
                            : n.channel === 'maintenance'
                                ? 'Maintenance / Sensor'
                                : 'Web / Sensor Broadcast';
                return `<article class="safety-notif-card ${isUnread ? 'unread' : ''}">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                        <h3 style="margin:0;font-size:0.95rem;font-weight:700;color:#0f172a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${escapeHtml(n.title)}</h3>
                        <span class="p-tag ${isUnread ? 'p-tag-success' : 'p-tag-secondary'}">${isUnread ? 'ใหม่' : 'อ่านแล้ว'}</span>
                    </div>
                    <p style="margin:0.45rem 0;font-size:0.88rem;color:#334155;">${escapeHtml(n.message)}</p>
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.78rem;color:#64748b;">
                        <span>${escapeHtml(ch)} • ${escapeHtml(n.sent_at)}</span>
                        ${isUnread ? `<button type="button" data-read-notif="${n.notification_id}" class="btn btn-outline" style="padding:2px 8px;font-size:0.75rem;min-height:26px;">ทำเครื่องหมายอ่านแล้ว</button>` : ''}
                    </div>
                </article>`;
            })
            .join('');

        return `${header}<section id="notifications-list"><div class="safety-notif-grid" style="margin-bottom:1.25rem;">${cards}</div></section>`;
    }

    function renderReports(user, query) {
        const all = store.getAllIncidents(30);
        const qId = Number(query.get('incident_id') || state.selectedReportIncidentId || 0);
        const inc = qId > 0 ? store.getIncidentById(qId) : store.getActiveIncident() || all[0] || null;
        const selectedId = inc ? Number(inc.incident_id) : 0;

        const selector =
            all.length > 0
                ? `<div style="display:flex;align-items:center;gap:0.5rem;">
                    <label for="report_incident_select" style="font-size:0.82rem;color:#64748b;font-weight:500;">เลือกเหตุการณ์:</label>
                    <select id="report_incident_select" class="form-control" style="width:auto;min-height:36px;">
                        <option value="0">-- รายงานล่าสุด --</option>
                        ${all.map((i) => `<option value="${i.incident_id}" ${selectedId === Number(i.incident_id) ? 'selected' : ''}>${escapeHtml(i.incident_code)} (${escapeHtml(i.status)})</option>`).join('')}
                    </select>
                </div>`
                : '';

        const header = `<div class="safety-card" id="reports-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
            <div><h2 style="margin:0;font-size:1.25rem;font-weight:700;color:#0f172a;">รายงานสถานการณ์ความปลอดภัย</h2><p style="margin:0.2rem 0 0;color:#64748b;font-size:0.85rem;">Incident Safety & Evacuation Status</p></div>
            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                <button type="button" onclick="window.__openReportModal()" class="btn" style="padding:0.45rem 0.95rem;border-radius:8px;font-weight:700;background:#fff1f2;color:#dc2626;border:1px solid #fecaca;font-size:0.85rem;"><i class="pi pi-exclamation-triangle"></i><span>รายงานเหตุการณ์ (Report an Incident)</span></button>
                ${selector}
            </div>
        </div>`;

        if (!inc) {
            return `${header}<div class="safety-card" id="reports-empty-state" style="text-align:center;padding:3.5rem 1.5rem;background:#ffffff;border-radius:12px;border:1px solid #e2e8f0;">
                <h3 style="margin:0 0 0.35rem;font-size:1.15rem;font-weight:600;color:#1e293b;">ขณะนี้ไม่มีรายงานเหตุการณ์ (No Incident Reports)</h3>
                <p style="margin:0 auto;color:#64748b;font-size:0.9rem;max-width:440px;">ไม่มีรายงานเหตุฉุกเฉินหรือความไม่ปลอดภัยที่ต้องดำเนินการ ทุกพื้นที่อยู่ในสภาวะปกติ</p>
            </div>`;
        }

        const metrics = store.getSummaryMetrics(inc.incident_id);
        let occupantPanels = '';
        if (user.hasRole(['super_admin', 'admin', 'staff'])) {
            const confirmed = store.getAllConfirmedUsers(inc.incident_id);
            const needHelp = confirmed.filter((u) => Number(u.needs_help) === 1);

            if (needHelp.length > 0) {
                occupantPanels += `<section class="safety-card" style="border:1px solid #fecaca;background:#fffdfd;margin-bottom:1rem;">
                    <h4 style="margin:0 0 0.65rem 0;color:#991b1b;">ผู้ประสบเหตุที่ต้องการความช่วยเหลือเร่งด่วน (${needHelp.length} คน)</h4>
                    <div class="table-responsive"><table class="tp-table"><thead><tr><th>ชื่อ-นามสกุล</th><th>สังกัด / ห้อง</th><th>อาการ / อุปสรรค</th><th>เวลา</th></tr></thead><tbody>
                        ${needHelp.map((u) => `<tr><td style="font-weight:600;">${escapeHtml(u.full_name)}</td><td>${escapeHtml(u.room_name || '-')} (${escapeHtml(u.class_dept)})</td><td style="color:#991b1b;font-weight:600;">${escapeHtml(u.help_details)}</td><td class="font-mono">${escapeHtml(u.updated_at)}</td></tr>`).join('')}
                    </tbody></table></div>
                </section>`;
            }

            occupantPanels += `<section class="safety-card">
                <h4 style="margin:0 0 0.75rem 0;">รายชื่อผู้ยืนยันตำแหน่งแล้ว (${confirmed.length} คน)</h4>
                <div class="table-responsive"><table class="tp-table" id="confirmedUsersTable"><thead><tr><th>ชื่อ-นามสกุล</th><th>ห้อง / ตำแหน่ง</th><th>สถานะ</th><th>เวลา</th></tr></thead><tbody>
                    ${confirmed.map((u) => {
                        const locLbl = u.status === 'evacuated_off_campus' ? 'อพยพออกนอกพื้นที่ (OUTSIDE)' : u.room_name || '-';
                        const stLbl = Number(u.needs_help)
                            ? '<span class="p-tag p-tag-danger">ต้องการความช่วยเหลือ (SOS)</span>'
                            : u.status === 'evacuated_off_campus'
                                ? '<span style="color:#0284c7;font-weight:600;">อพยพออกนอกพื้นที่แล้ว</span>'
                                : '<span class="p-tag p-tag-success">ปลอดภัย</span>';
                        return `<tr><td>${escapeHtml(u.full_name)}</td><td>${escapeHtml(locLbl)}</td><td>${stLbl}</td><td class="font-mono">${escapeHtml(u.updated_at)}</td></tr>`;
                    }).join('')}
                </tbody></table></div>
            </section>`;
        } else {
            occupantPanels = `<section class="safety-card" style="text-align:center;padding:1.5rem;"><p style="margin:0;color:#64748b;font-size:0.88rem;"><i class="pi pi-lock"></i> ข้อมูลตำแหน่งเฉพาะบุคคลถูกจำกัดการเข้าถึงเฉพาะเจ้าหน้าที่กู้ภัย เพื่อปกป้องความเป็นส่วนตัวของนักเรียน</p></section>`;
        }

        return `${header}
            <section class="safety-card" style="margin-bottom:1rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;border-bottom:1px solid #f1f5f9;padding-bottom:0.65rem;margin-bottom:0.85rem;">
                    <div style="display:flex;align-items:center;gap:0.5rem;">
                        <h3 style="margin:0;font-size:1.05rem;font-weight:700;color:#1e293b;">${escapeHtml(inc.incident_code)}</h3>
                        <span class="p-tag ${inc.status === 'active' ? 'p-tag-danger' : 'p-tag-secondary'}">${escapeHtml(inc.status.toUpperCase())}</span>
                        ${Number(inc.report_count || 1) > 1 ? `<span class="p-tag p-tag-info">มีผู้รายงานซ้ำ ${Number(inc.report_count)} คน</span>` : ''}
                    </div>
                    <div style="font-size:0.82rem;color:#64748b;">ประกาศเมื่อ: ${escapeHtml(inc.announced_at)}</div>
                </div>
                <div style="font-size:0.88rem;color:#475569;margin-bottom:0.75rem;">สถานที่: <b>${escapeHtml(inc.building_name)} ชั้น ${escapeHtml(inc.floor_number)} (${escapeHtml(inc.room_name || inc.specific_location || 'บริเวณทั่วไป')})</b></div>
                <div class="safety-stats-grid" style="margin-bottom:0;">
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">ผู้ใช้งานทั้งหมด</div><div class="safety-stat-val">${metrics.total_users}</div></div></div>
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยืนยันว่าปลอดภัย</div><div class="safety-stat-val" style="color:#00a86b;">${Math.max(0, metrics.confirmed_users - metrics.need_help_count)}</div></div></div>
                    <div class="safety-stat-card" style="${metrics.need_help_count > 0 ? 'background:#fef2f2;border-color:#fca5a5;' : ''}"><div><div class="safety-stat-lbl">ต้องการความช่วยเหลือ (SOS)</div><div class="safety-stat-val" style="color:${metrics.need_help_count > 0 ? '#ef4444' : '#1e293b'};">${metrics.need_help_count}</div></div></div>
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">ยังไม่ตอบกลับ</div><div class="safety-stat-val" style="color:#64748b;">${metrics.unconfirmed_users}</div></div></div>
                    <div class="safety-stat-card"><div><div class="safety-stat-lbl">อพยพออกนอกพื้นที่</div><div class="safety-stat-val" style="color:#0284c7;">${metrics.evacuated_off_campus_count}</div></div></div>
                </div>
            </section>
            ${occupantPanels}`;
    }

    function renderIncidents(user) {
        if (!user.hasRole(['admin', 'super_admin'])) {
            return `<div class="safety-card" style="text-align:center;padding:3rem 1.5rem;border-color:#fecaca;"><h3 style="color:#991b1b;">403 — คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h3><p style="color:#64748b;">หน้าจัดการเหตุฉุกเฉินจำกัดเฉพาะบทบาท admin และ super_admin</p><a href="#/dashboard" class="btn btn-outline">กลับหน้าหลัก</a></div>`;
        }
        const incidents = store.getAllIncidents(30);
        const activeIncident = store.getActiveIncident();

        const activeCard = activeIncident
            ? `<section class="safety-card" id="current-active-incident" style="background:#fffdfd;border:1px solid #fecaca;border-left:5px solid #ef4444;margin-bottom:1.25rem;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
                    <div style="flex:1 1 450px;">
                        <span class="p-tag p-tag-danger">กำลังดำเนินการ (ACTIVE)</span>
                        <h3 style="margin:0.35rem 0;color:#991b1b;">${escapeHtml(store.TYPE_THAI_NAMES[activeIncident.incident_type] || '')} (${escapeHtml(activeIncident.incident_code)})</h3>
                        <div style="font-size:0.88rem;color:#334155;">จุดเกิดเหตุ: <b>${escapeHtml(activeIncident.building_name)} ชั้น ${escapeHtml(activeIncident.floor_number)}</b> (${escapeHtml(activeIncident.room_name || 'พื้นที่ทั่วไป')})</div>
                        ${activeIncident.description ? `<div style="margin-top:0.4rem;font-size:0.85rem;color:#7f1d1d;"><b>คำสั่งการ:</b> ${escapeHtml(activeIncident.description)}</div>` : ''}
                    </div>
                    <div style="display:flex;flex-direction:column;gap:0.45rem;min-width:180px;">
                        <button type="button" data-inc-update="${activeIncident.incident_id}" data-inc-next="resolved" class="btn btn-primary" style="width:100%;"><i class="pi pi-check-circle"></i><span>ยุติเหตุการณ์ (Resolved)</span></button>
                        <button type="button" data-inc-update="${activeIncident.incident_id}" data-inc-next="contained" class="btn btn-outline" style="width:100%;"><i class="pi pi-lock"></i><span>ควบคุมสถานการณ์ได้แล้ว</span></button>
                    </div>
                </div>
            </section>`
            : '';

        const filtered = incidents.filter((i) => state.incidentFilter === 'all' || i.status === state.incidentFilter);
        const cardsHtml =
            filtered.length > 0
                ? filtered
                      .map(
                          (inc, idx) => `<div class="safety-triage-card ${inc.status === 'active' ? 'is-active' : ''}">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <b>#${idx + 1} ${escapeHtml(inc.incident_code)}</b>
                            <span class="p-tag ${inc.status === 'active' ? 'p-tag-danger' : 'p-tag-secondary'}">${escapeHtml(inc.status)}</span>
                        </div>
                        <div style="font-size:0.84rem;color:#334155;margin:0.4rem 0;">
                            <div><b>ประเภท:</b> ${escapeHtml(store.TYPE_THAI_NAMES[inc.incident_type] || inc.incident_type)}</div>
                            <div><b>สถานที่:</b> ${escapeHtml(inc.building_name)} ชั้น ${escapeHtml(inc.floor_number)}${inc.room_code ? ` (ห้อง ${escapeHtml(inc.room_code)})` : inc.specific_location ? ` (${escapeHtml(inc.specific_location)})` : ''}</div>
                            <div><b>เวลา:</b> ${escapeHtml(inc.announced_at)}</div>
                            ${inc.description ? `<div>${escapeHtml(inc.description)}</div>` : ''}
                        </div>
                        <div class="safety-triage-actions">
                            <button type="button" data-inc-update="${inc.incident_id}" data-inc-next="resolved" class="safety-triage-btn dismiss">ยุติเหตุ</button>
                            <button type="button" data-inc-update="${inc.incident_id}" data-inc-next="contained" class="safety-triage-btn verify">ควบคุมแล้ว</button>
                        </div>
                    </div>`
                      )
                      .join('')
                : '<div style="text-align:center;padding:1.5rem;color:#64748b;">ยังไม่มีรายงานเหตุการณ์ในระบบ</div>';

        return `<div class="safety-card" id="incident-mgmt-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                <div><h2 style="margin:0;font-size:1.25rem;font-weight:700;color:#0f172a;">จัดการและประกาศเหตุฉุกเฉิน</h2><p style="margin:0.2rem 0 0;color:#64748b;font-size:0.85rem;">Emergency Dispatch & Incident Lifecycle Control</p></div>
                <span class="p-tag p-tag-secondary">ผู้ดูแลระบบ</span>
            </div>
            ${activeCard}
            <section class="safety-card" id="announce-incident-section" style="margin-bottom:1.25rem;">
                <h3 style="margin:0 0 0.85rem 0;font-size:1.05rem;font-weight:700;color:#1e293b;"><i class="pi pi-volume-up" style="color:#ef4444;"></i> ประกาศเหตุฉุกเฉินใหม่</h3>
                <form id="admin-announce-form">
                    <div class="safety-form-grid-2" style="margin-bottom:0.85rem;">
                        <div><label for="adm_incident_type" class="form-label">ประเภทเหตุการณ์:</label><select id="adm_incident_type" class="form-control"><option value="fire">อัคคีภัย / ไฟไหม้ (Fire)</option><option value="threat">บุคคลภายนอกคุกคาม (Active Threat)</option><option value="general_emergency">เหตุฉุกเฉินอื่น ๆ (General)</option></select></div>
                        <div><label for="adm_severity" class="form-label">ระดับความเร่งด่วน:</label><select id="adm_severity" class="form-control"><option value="emergency">ฉุกเฉินสูงสุด (Emergency - อพยพทันที)</option><option value="urgent" selected>เร่งด่วน (Urgent - ปฏิบัติตามคำสั่งการ)</option><option value="alert">แจ้งเตือนเฝ้าระวัง (Alert)</option></select></div>
                    </div>
                    <div style="margin-bottom:0.85rem;"><label for="adm_location_code" class="form-label">จุดเกิดเหตุ (รหัสห้อง 1–3) <span style="color:#ef4444;">*</span></label><input type="text" id="adm_location_code" class="form-control font-mono" required maxlength="1" pattern="[1-3]" inputmode="numeric" placeholder="เช่น 1"></div>
                    <div style="margin-bottom:1.25rem;"><label for="adm_description" class="form-label">คำสั่งการและข้อความแจ้งเตือน:</label><textarea id="adm_description" class="form-control" rows="2" required placeholder="ระบุคำสั่งการ เช่น ให้อพยพทางบันไดหนีไฟทันที"></textarea></div>
                    <button type="submit" class="btn btn-danger" style="width:100%;"><i class="pi pi-volume-up"></i><span>ประกาศเหตุฉุกเฉินและส่งสัญญาณเตือนภัยทันที</span></button>
                </form>
            </section>
            <section class="safety-card" id="incident-triage-section">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.9rem;flex-wrap:wrap;gap:0.5rem;">
                    <h3 style="margin:0;font-size:1rem;font-weight:700;">ตรวจสอบและจัดการรายงานเหตุการณ์ (${incidents.length} รายการ)</h3>
                    <div class="safety-segmented" id="incidentStatusFilter">
                        ${['all', 'active', 'contained', 'resolved'].map((f) => `<button type="button" class="${state.incidentFilter === f ? 'active' : ''}" data-inc-filter="${f}">${f === 'all' ? 'ทั้งหมด' : f}</button>`).join('')}
                    </div>
                </div>
                <div class="safety-triage-list" id="incident-cards-list">${cardsHtml}</div>
            </section>`;
    }

    function renderBuildings(user) {
        if (!user.hasRole(['admin', 'super_admin'])) {
            return `<div class="safety-card" style="text-align:center;padding:3rem 1.5rem;border-color:#fecaca;"><h3 style="color:#991b1b;">403 — คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h3><p style="color:#64748b;">หน้าจัดการอาคารจำกัดเฉพาะบทบาท admin และ super_admin</p><a href="#/dashboard" class="btn btn-outline">กลับหน้าหลัก</a></div>`;
        }
        const db = store.loadDb();
        const catalog = store.getSimulatedMapCatalog();
        const risk = window.SpatialRiskEngine.evaluateSafetyGraph(db, null, null);
        const sensorStatuses = risk.sensor_statuses || {};

        const rows = catalog
            .map((rm) => {
                const rid = Number(rm.room_id || 0);
                const sInfo = rid > 0 ? sensorStatuses[String(rid)] : null;
                const sState = sInfo ? sInfo.device_status : 'online';
                return `<tr>
                    <td><code>${escapeHtml(rm.room_code)}</code></td>
                    <td>ชั้น ${rm.floor_number}</td>
                    <td>ห้อง ${rm.room_number}</td>
                    <td>${escapeHtml(rm.room_name)}</td>
                    <td>${escapeHtml(rm.room_type)}</td>
                    <td>${rm.is_exit ? '<span class="p-tag p-tag-success">ทางออก</span> ' : ''}${rm.is_assembly_point ? '<span class="p-tag p-tag-info">จุดรวมพล</span>' : ''}${!rm.is_exit && !rm.is_assembly_point ? '-' : ''}</td>
                    <td data-telemetry-room="${escapeHtml(rm.room_code)}"><span class="p-tag p-tag-secondary" style="font-size:0.78rem;">รอข้อมูล (A${Math.max(0, Number(rm.room_code) - 1)})</span></td>
                    <td><span class="p-tag ${sState === 'online' ? 'p-tag-success' : 'p-tag-secondary'}">${escapeHtml(sState.toUpperCase())}</span>
                        ${rid > 0 ? `<button type="button" data-bld-sensor="${rid}" data-bld-next="${sState === 'online' ? 'fault' : 'online'}" class="btn btn-outline" style="padding:2px 8px;font-size:0.72rem;min-height:26px;margin-left:0.35rem;">${sState === 'online' ? 'แจ้งขัดข้อง' : 'รีเซ็ตปกติ'}</button>` : ''}
                    </td>
                </tr>`;
            })
            .join('');

        return `<div id="building-mgmt-header" class="safety-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
                <div><h2 class="safety-page-title">จัดการข้อมูลอาคาร ชั้น และห้องเรียน (Building Management)</h2><p style="margin:0.25rem 0 0;color:#64748b;font-size:0.88rem;">ข้อมูลอาคาร: <strong>${escapeHtml(db.buildings[0].building_name)}</strong></p></div>
                <span class="p-tag p-tag-secondary"><i class="pi pi-building"></i> อาคารเรียน 1</span>
            </div>
            <section id="add-room-section" class="safety-card">
                <h3 style="margin:0 0 1rem;font-size:1.05rem;font-weight:700;">เพิ่มหรืออัปเดตห้องตามแผนที่จำลอง (1–3)</h3>
                <form id="upsert-room-form">
                    <div class="safety-form-grid-2" style="margin-bottom:0.75rem;">
                        <div><label for="bld_floor_id" class="form-label">เลือกชั้นของอาคาร (ชั้น 1):</label><select id="bld_floor_id" class="form-control">${db.floors.map((f) => `<option value="${f.floor_id}">${escapeHtml(f.floor_name)}</option>`).join('')}</select></div>
                        <div><label for="bld_room_code" class="form-label">รหัสพื้นที่ / ห้องตามแผนที่จำลอง (1–3):</label><select id="bld_room_code" class="form-control font-mono" required>${catalog.map((s) => `<option value="${s.room_code}">${s.room_code} — ชั้น ${s.floor_number} ห้อง ${s.room_number}${s.configured ? ` (${escapeHtml(s.room_name)})` : ''}</option>`).join('')}</select></div>
                        <div><label for="bld_room_name" class="form-label">ชื่อห้องหรือจุด:</label><input type="text" id="bld_room_name" class="form-control" required placeholder="ห้องเรียน ม.1/1"></div>
                        <div><label for="bld_room_type" class="form-label">ประเภทพื้นที่:</label><select id="bld_room_type" class="form-control"><option value="classroom">ห้องเรียน (Classroom)</option><option value="lab">ห้องปฏิบัติการ (Lab)</option><option value="office">ห้องพักครู / สำนักงาน (Office)</option><option value="corridor">โถงทางเดิน (Corridor)</option><option value="staircase">บันไดหนีไฟ (Staircase)</option><option value="exit">ทางออกฉุกเฉิน (Emergency Exit)</option><option value="assembly_point">จุดรวมพล (Assembly Point)</option></select></div>
                    </div>
                    <div style="display:flex;gap:1.5rem;margin:0.75rem 0 1.25rem;flex-wrap:wrap;">
                        <label><input type="checkbox" id="bld_is_exit"> เป็นทางออกฉุกเฉิน (Emergency Exit)</label>
                        <label><input type="checkbox" id="bld_is_assembly"> เป็นจุดรวมพลปลอดภัย (Assembly Point)</label>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="pi pi-check"></i><span>บันทึกข้อมูลห้องตามแผนที่</span></button>
                </form>
            </section>
            <section id="rooms-table-section" class="safety-card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:1rem;">
                    <h3 style="margin:0;font-size:1.05rem;">โครงสร้างห้องตามแผนที่จำลอง อาคาร 1 (${catalog.length} พื้นที่)</h3>
                    <span id="telemetry-live-status" class="p-tag p-tag-secondary" style="font-size:0.78rem;">DHT11: กำลังเชื่อมต่อ...</span>
                </div>
                <div class="table-responsive"><table class="tp-table" id="rooms-table"><thead><tr><th>รหัส</th><th>ชั้น</th><th>ห้อง</th><th>ชื่อห้อง</th><th>ประเภท</th><th>คุณลักษณะ</th><th>อุณหภูมิ / ความชื้น (DHT11)</th><th>สถานะเซนเซอร์ (IoT)</th></tr></thead><tbody>${rows}</tbody></table></div>
            </section>`;
    }

    function renderUsers(user) {
        if (!user.hasRole(['admin', 'super_admin'])) {
            return `<div class="safety-card" style="text-align:center;padding:3rem 1.5rem;border-color:#fecaca;"><h3 style="color:#991b1b;">403 — คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h3><p style="color:#64748b;">หน้าจัดการผู้ใช้จำกัดเฉพาะบทบาท admin และ super_admin</p><a href="#/dashboard" class="btn btn-outline">กลับหน้าหลัก</a></div>`;
        }
        const db = store.loadDb();
        const roleOptions = db.roles
            .filter((r) => !(Number(r.role_id) === 1 && !user.hasRole('super_admin')))
            .map((r) => `<option value="${r.role_id}" ${Number(r.role_id) === 4 ? 'selected' : ''}>${escapeHtml(r.role_name)}</option>`)
            .join('');

        const rows = db.users
            .slice()
            .sort((a, b) => Number(a.role_id) - Number(b.role_id) || Number(a.user_id) - Number(b.user_id))
            .map((u) => {
                const rObj = db.roles.find((r) => Number(r.role_id) === Number(u.role_id));
                const rName = rObj ? rObj.role_name : '';
                const actionCell =
                    Number(u.user_id) !== Number(user.user_id)
                        ? `<button type="button" data-user-toggle="${u.user_id}" data-user-next="${u.status === 'active' ? 'suspended' : 'active'}" class="btn btn-outline" style="padding:0.35rem 0.75rem;font-size:0.8rem;">${u.status === 'active' ? 'ระงับบัญชี' : 'เปิดใช้งาน'}</button>`
                        : '<span class="p-tag p-tag-secondary">(บัญชีของคุณ)</span>';
                return `<tr>
                    <td>${u.user_id}</td>
                    <td><code>${escapeHtml(u.username)}</code></td>
                    <td style="font-weight:600;">${escapeHtml(u.full_name)}</td>
                    <td><span class="tp-role-pill ${escapeHtml(rName)}">${escapeHtml(rName)}</span></td>
                    <td>${escapeHtml(u.class_dept || '-')}</td>
                    <td><span class="p-tag ${u.status === 'active' ? 'p-tag-success' : 'p-tag-danger'}">${u.status === 'active' ? 'ปกติ' : 'ถูกระงับ'}</span></td>
                    <td>${actionCell}</td>
                </tr>`;
            })
            .join('');

        return `<div id="user-mgmt-header" class="safety-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
                <div><h2 class="safety-page-title">จัดการบัญชีผู้ใช้งานและกำหนดสิทธิ์ (User Management)</h2><p style="margin:0.25rem 0 0;color:#64748b;font-size:0.88rem;">ระบบกำหนดสิทธิ์ 4 ระดับ (Super Admin, Admin, Staff, User) — ฐานข้อมูลเดิมยังอยู่ครบถ้วน</p></div>
                <span class="p-tag p-tag-secondary"><i class="pi pi-users"></i> กำหนดสิทธิ์ผู้ใช้</span>
            </div>
            <section id="create-user-section" class="safety-card">
                <h3 style="margin:0 0 1rem;font-size:1.05rem;">เพิ่มบัญชีผู้ใช้งานใหม่</h3>
                <form id="create-user-form">
                    <div class="safety-form-grid-2">
                        <div><label for="cu_username" class="form-label">ชื่อบัญชีผู้ใช้:</label><input type="text" id="cu_username" class="form-control" required></div>
                        <div><label for="cu_full_name" class="form-label">ชื่อ-นามสกุล:</label><input type="text" id="cu_full_name" class="form-control" required></div>
                        <div><label for="cu_password" class="form-label">รหัสผ่าน:</label><input type="password" id="cu_password" class="form-control" required></div>
                        <div><label for="cu_role_id" class="form-label">บทบาทผู้ใช้งาน (Role):</label><select id="cu_role_id" class="form-control">${roleOptions}</select></div>
                        <div><label for="cu_class_dept" class="form-label">ชั้นเรียน / สังกัด:</label><input type="text" id="cu_class_dept" class="form-control"></div>
                        <div><label for="cu_phone" class="form-label">เบอร์โทรศัพท์:</label><input type="text" id="cu_phone" class="form-control"></div>
                        <div><label for="cu_line_id" class="form-label">LINE ID:</label><input type="text" id="cu_line_id" class="form-control"></div>
                    </div>
                    <div style="margin-top:1rem;"><button type="submit" class="btn btn-primary"><i class="pi pi-check"></i><span>บันทึกสร้างบัญชี</span></button></div>
                </form>
            </section>
            <section id="user-list-section" class="safety-card">
                <h3 style="margin:0 0 1rem;font-size:1.05rem;">รายชื่อบัญชีผู้ใช้งานในระบบ (${db.users.length} บัญชี)</h3>
                <div class="table-responsive"><table class="tp-table"><thead><tr><th>ID</th><th>ชื่อบัญชี</th><th>ชื่อ-นามสกุล</th><th>บทบาท</th><th>สังกัด</th><th>สถานะ</th><th>การจัดการ</th></tr></thead><tbody>${rows}</tbody></table></div>
            </section>`;
    }

    function renderAppShell(user, route) {
        const db = store.loadDb();
        const activeIncident = store.getActiveIncident();
        const hasActiveIncident = Boolean(activeIncident);
        const fullName = user.display_name;
        const roleName = user.profile_role || user.role_name || 'user';
        const classDept = user.class_dept || 'บุคลากร';
        const avatarInitial = (fullName.trim().slice(0, 1) || 'U').toUpperCase();
        const activeUserCount = db.users.filter((u) => u.status === 'active').length;

        const navItems = [
            { path: 'dashboard', label: 'ภาพรวมความปลอดภัย', icon: 'pi pi-shield' },
            { path: 'map', label: 'แผนผังฉุกเฉินและเส้นทางหนีภัย', icon: 'pi pi-map' },
            { path: 'confirm-location', label: 'ยืนยันตำแหน่งของท่าน', icon: 'pi pi-map-marker' },
            { path: 'status', label: 'สถานะและขอความช่วยเหลือ (SOS)', icon: 'pi pi-heart' },
            { path: 'notifications', label: 'การแจ้งเตือน', icon: 'pi pi-bell' },
            { path: 'reports', label: 'รายงานความปลอดภัย', icon: 'pi pi-chart-bar' },
        ];
        if (user.hasRole(['admin', 'super_admin'])) {
            navItems.push({ path: 'incidents', label: 'จัดการเหตุฉุกเฉิน', icon: 'pi pi-volume-up' });
            navItems.push({ path: 'buildings', label: 'จัดการอาคารและห้อง', icon: 'pi pi-building' });
            navItems.push({ path: 'users', label: 'จัดการผู้ใช้และสิทธิ์', icon: 'pi pi-users' });
        }

        const pagePath = route.path || 'dashboard';
        let pageContent = '';
        if (pagePath === 'map') pageContent = renderMap(user, route.query);
        else if (pagePath === 'confirm-location') pageContent = renderConfirmLocation(user, route.query);
        else if (pagePath === 'status') pageContent = renderStatus(user);
        else if (pagePath === 'report-incident') pageContent = renderReportIncidentPage(route.query);
        else if (pagePath === 'notifications') pageContent = renderNotifications(user);
        else if (pagePath === 'reports') pageContent = renderReports(user, route.query);
        else if (pagePath === 'incidents') pageContent = renderIncidents(user);
        else if (pagePath === 'buildings') pageContent = renderBuildings(user);
        else if (pagePath === 'users') pageContent = renderUsers(user);
        else pageContent = renderDashboard(user);

        const canResolveEmergency = user.hasRole(['admin', 'super_admin']);

        root.innerHTML = `<a href="#main-content" class="skip-link">ข้ามไปยังเนื้อหาหลัก</a>
        <div class="main-container">
            <div class="aside-container close" id="safetySidebar" style="box-shadow:rgba(0,0,0,0.24) 0px 1px 4px;">
                <div class="aside-content">
                    <div style="padding:4px 12px 10px;">
                        <div class="close-button" style="text-align:right;margin-bottom:2px;">
                            <button type="button" id="closeSidebarBtn" class="close-button" aria-label="ปิดเมนู" style="color:#00a86b;border:none;background:transparent;cursor:pointer;min-width:40px;min-height:40px;padding:6px;font-size:1.1rem;display:inline-flex;align-items:center;justify-content:center;"><span class="pi pi-times"></span></button>
                        </div>
                        <div align="center" style="margin-bottom:6px;">
                            <img src="./assets/img/TP_Logo_L.png" style="width:100%;max-width:200px;padding:4px;cursor:pointer;" onclick="window.location.hash='#/dashboard'" alt="TP-APPS">
                        </div>
                        <div align="center" style="margin-bottom:8px;">
                            <label style="font-size:0.85rem;color:#00A86B;"><i class="pi pi-building" style="margin-right:4px;"></i> ปีการศึกษา: <b>2569</b> ภาคเรียนที่: <b>2</b></label>
                        </div>
                        <div style="background-color:#e6f8f0;padding:0.65rem 0.75rem;border-radius:8px;margin-bottom:0.85rem;">
                            <div style="display:flex;align-items:center;gap:0.6rem;">
                                <div class="safety-avatar-badge" style="width:2.6rem;height:2.6rem;font-size:1.05rem;">${escapeHtml(avatarInitial)}</div>
                                <div style="overflow:hidden;">
                                    <b style="color:#00A86B;font-size:0.9rem;display:block;white-space:nowrap;text-overflow:ellipsis;overflow:hidden;">${escapeHtml(fullName)}</b>
                                    <span style="color:#475569;font-size:0.8rem;">ระดับ: ${escapeHtml(classDept)}</span>
                                </div>
                            </div>
                        </div>
                        <div class="tp-section-label">ระบบหลัก</div>
                        <ul style="list-style:none;padding:0;margin:0;">
                            ${navItems.map((item) => `<li><a href="#/${item.path}" class="tp-nav-item-link ${pagePath === item.path ? 'active' : ''}"><i class="${item.icon}"></i><span>${item.label}</span></a></li>`).join('')}
                        </ul>
                    </div>
                </div>
            </div>

            <header class="navbar p-menubar p-component">
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <button type="button" id="hamburgerBtn" class="hamburger-button" aria-label="เปิดหรือปิดเมนูหลัก" style="color:#00a86b;border:none;background:transparent;cursor:pointer;min-width:40px;min-height:40px;padding:6px;font-size:1.25rem;display:flex;align-items:center;justify-content:center;"><span class="pi pi-bars"></span></button>
                    <a href="#/dashboard" class="safety-header-brand">
                        <img src="./assets/img/TP_Logo.png" alt="ตราสัญลักษณ์โรงเรียนทวีธาภิเศก">
                        <div>
                            <h1 class="safety-header-title">TP-SAFETY</h1>
                            <p class="safety-header-sub">Smart School Safety System (ECIMS)</p>
                        </div>
                    </a>
                </div>
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    ${hasActiveIncident
                        ? '<span class="p-tag p-tag-danger" style="font-size:0.75rem;padding:3px 8px;font-weight:700;border-radius:9999px;animation:beaconPulse 1.8s infinite;"><i class="pi pi-exclamation-triangle" style="font-size:0.72rem;margin-right:4px;"></i> มีเหตุฉุกเฉิน</span>'
                        : '<span class="p-tag p-tag-secondary" style="font-size:0.75rem;padding:3px 8px;font-weight:500;border-radius:9999px;background:#f8fafc;color:#475569;border:1px solid #e2e8f0;"><i class="pi pi-check" style="font-size:0.72rem;color:#00a86b;margin-right:4px;"></i> สภาวะปกติ</span>'}
                    <button type="button" id="safetyProfileBtn" aria-haspopup="true" aria-expanded="false" style="color:#00a86b;border:1px solid #e2e8f0;background:#ffffff;cursor:pointer;display:flex;align-items:center;gap:0.5rem;padding:0.35rem 0.65rem;min-height:40px;border-radius:8px;">
                        <div class="safety-avatar-badge" style="width:1.8rem;height:1.8rem;font-size:0.82rem;">${escapeHtml(avatarInitial)}</div>
                        <span style="font-size:0.85rem;font-weight:600;color:#1e293b;" class="hide-mobile">${escapeHtml(fullName)}</span>
                        <i class="pi pi-chevron-down" style="font-size:0.7rem;color:#64748b;"></i>
                    </button>
                </div>
            </header>
        </div>

        <div id="safety-profile-popup" role="menu" style="display:none;position:fixed;top:58px;right:16px;z-index:500;background:#ffffff;border-radius:8px;box-shadow:0 4px 16px rgba(0,0,0,0.15);border:1px solid #e2e8f0;min-width:220px;padding:6px 0;">
            <div style="padding:10px 16px;border-bottom:1px solid #f1f5f9;font-size:0.9rem;">
                <b style="color:#00A86B;">${escapeHtml(fullName)}</b>
                <div style="font-size:0.8rem;color:#64748b;margin-top:2px;">${escapeHtml(classDept)} (${escapeHtml(roleName)})</div>
            </div>
            <a href="#/dashboard" role="menuitem" style="display:flex;align-items:center;gap:0.6rem;padding:10px 16px;color:#334155;text-decoration:none;font-size:0.9rem;"><i class="pi pi-shield" style="color:#00A86B;"></i><span>ภาพรวมความปลอดภัย</span></a>
            <a href="#" id="menu-open-settings" role="menuitem" style="display:flex;align-items:center;gap:0.6rem;padding:10px 16px;color:#334155;text-decoration:none;font-size:0.9rem;"><i class="pi pi-cog" style="color:#00A86B;"></i><span>การตั้งค่า (Settings)</span></a>
            <div style="border-top:1px solid #f1f5f9;margin:4px 0;"></div>
            <a href="#" id="menu-logout" role="menuitem" style="display:flex;align-items:center;gap:0.6rem;padding:10px 16px;color:#ef4444;text-decoration:none;font-size:0.9rem;font-weight:500;"><i class="pi pi-sign-out"></i><span>สลับบทบาท / ออกจากระบบ</span></a>
        </div>

        <main id="main-content" tabindex="-1" class="tp-student-page-wrapper">
            <div class="safety-content-container">
                ${consumeFlashHtml()}
                ${pageContent}
            </div>
        </main>

        <footer class="safety-footer" style="text-align:center;color:#64748b;font-size:0.85rem;padding:24px 16px 48px;border-top:1px solid #e2e8f0;margin-top:2rem;">
            <div style="max-width:1200px;margin:0 auto;">
                <div style="margin-bottom:6px;"><i class="pi pi-circle-on" style="color:#10b981;font-size:0.55rem;vertical-align:middle;"></i><b style="margin-left:4px;color:#475569;">บัญชีที่พร้อมใช้งานในระบบ:</b> ${activeUserCount} บัญชี</div>
                <div><b>© Copyright ${new Date().getFullYear()}</b> โรงเรียนทวีธาภิเศก (Taweethapisek School). Smart School Safety System (ECIMS).</div>
            </div>
        </footer>

        <nav class="safety-mobile-dock" aria-label="เมนูด่วน">
            <a href="#/dashboard" class="safety-dock-item ${pagePath === 'dashboard' ? 'active' : ''}"><i class="pi pi-shield"></i><span>ภาพรวม</span></a>
            <a href="#/map" class="safety-dock-item ${pagePath === 'map' ? 'active' : ''}"><i class="pi pi-map"></i><span>แผนผัง</span></a>
            <a href="#/confirm-location" class="safety-dock-item danger ${pagePath === 'confirm-location' || pagePath === 'status' ? 'active' : ''}"><i class="pi pi-map-marker"></i><span>เช็คอิน/SOS</span></a>
            <a href="#/notifications" class="safety-dock-item ${pagePath === 'notifications' ? 'active' : ''}"><i class="pi pi-bell"></i><span>แจ้งเตือน</span></a>
            ${canResolveEmergency ? `<a href="#/incidents" class="safety-dock-item ${pagePath === 'incidents' ? 'active' : ''}"><i class="pi pi-shield"></i><span>จัดการเหตุ</span></a>` : ''}
        </nav>

        <div id="modal-user-settings" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:1000;align-items:center;justify-content:center;padding:1rem;backdrop-filter:blur(2px);">
            <div class="modal-dialog-card" style="background:#ffffff;border-radius:12px;max-width:420px;width:100%;box-shadow:0 20px 25px -5px rgba(0,0,0,0.2);border:1px solid #e2e8f0;overflow:hidden;">
                <div style="padding:1rem 1.25rem;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;">
                    <h3 style="margin:0;font-size:1.05rem;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:0.5rem;"><i class="pi pi-cog" style="color:#00a86b;"></i><span>การตั้งค่า (Settings)</span></h3>
                    <button type="button" id="btn-close-settings-x" style="background:transparent;border:none;color:#94a3b8;font-size:1.4rem;cursor:pointer;padding:2px 6px;line-height:1;">&times;</button>
                </div>
                <div style="padding:1.25rem;display:flex;flex-direction:column;gap:1rem;">
                    <div style="display:flex;align-items:center;gap:0.75rem;padding:0.85rem;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;">
                        <div class="safety-avatar-badge" style="width:3rem;height:3rem;font-size:1.2rem;">${escapeHtml(avatarInitial)}</div>
                        <div style="min-width:0;">
                            <div style="font-weight:700;color:#065f46;font-size:0.95rem;">${escapeHtml(fullName)}</div>
                            <div style="font-family:'Geist Mono',monospace;font-size:0.8rem;color:#047857;">@${escapeHtml(user.username)} • ${escapeHtml(classDept)}</div>
                            <div style="font-size:0.75rem;color:#64748b;">Role: ${escapeHtml(roleName)}</div>
                        </div>
                    </div>
                    <div style="border-top:1px solid #f1f5f9;padding-top:0.85rem;display:flex;gap:0.65rem;">
                        <button type="button" id="btn-reset-demo" class="btn btn-outline" style="flex:1;color:#dc2626;border-color:#fecaca;">รีเซ็ตข้อมูลเริ่มต้น</button>
                        <button type="button" id="btn-close-settings" class="btn btn-outline" style="flex:1;">ปิด</button>
                    </div>
                </div>
            </div>
        </div>

        <div id="modal-report-incident" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.6);z-index:1000;align-items:center;justify-content:center;padding:1rem;backdrop-filter:blur(2px);">
            <div class="modal-dialog-card" style="background:#ffffff;border-radius:12px;max-width:540px;width:100%;max-height:92vh;overflow-y:auto;box-shadow:0 20px 25px -5px rgba(0,0,0,0.2);border:1px solid #e2e8f0;">
                <div style="background:#ffffff;padding:1rem 1.25rem;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:2;">
                    <div style="display:flex;align-items:center;gap:0.5rem;">
                        <div style="width:34px;height:34px;border-radius:50%;background:#fee2e2;color:#ef4444;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;"><i class="pi pi-exclamation-triangle"></i></div>
                        <h3 style="margin:0;font-size:1.05rem;font-weight:700;color:#1e293b;">รายงานเหตุการณ์ (Report an Incident)</h3>
                    </div>
                    <button type="button" id="btn-close-report-x" style="background:transparent;border:none;color:#94a3b8;font-size:1.4rem;cursor:pointer;padding:2px 6px;line-height:1;">&times;</button>
                </div>
                <form id="modal-report-form" style="padding:1.25rem;" novalidate>
                    <div style="margin-bottom:0.85rem;">
                        <label for="modal_location_code" style="display:block;font-weight:600;font-size:0.88rem;color:#334155;margin-bottom:0.35rem;">รหัสห้อง (Room Code 1–3) <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="modal_location_code" inputmode="numeric" maxlength="1" pattern="[1-3]" required placeholder="เช่น 1" class="form-control font-mono" style="font-size:1.05rem;font-weight:600;letter-spacing:0.1em;">
                        <div id="modal_location_code_error" style="display:none;margin-top:0.35rem;font-size:0.8rem;font-weight:600;color:#ef4444;"></div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0.75rem;margin-bottom:0.85rem;">
                        <div><label for="modal_incident_type" style="display:block;font-weight:600;font-size:0.88rem;color:#334155;margin-bottom:0.35rem;">ประเภทของเหตุ</label><select id="modal_incident_type" class="form-control"><option value="fire">อัคคีภัย / ไฟไหม้ (Fire)</option><option value="threat">บุคคลภายนอกคุกคาม (Threat)</option><option value="general_emergency" selected>เหตุฉุกเฉินทั่วไป (General)</option></select></div>
                        <div><label for="modal_severity" style="display:block;font-weight:600;font-size:0.88rem;color:#334155;margin-bottom:0.35rem;">ระดับความเร่งด่วน</label><select id="modal_severity" class="form-control"><option value="urgent" selected>เร่งด่วน (Urgent)</option><option value="emergency">ฉุกเฉินสูงสุด (Emergency)</option><option value="alert">แจ้งเตือนเฝ้าระวัง (Alert)</option></select></div>
                    </div>
                    <div style="margin-bottom:0.85rem;">
                        <label for="modal_description" style="display:block;font-weight:600;font-size:0.88rem;color:#334155;margin-bottom:0.35rem;">รายละเอียดเหตุการณ์ (Description) <span style="color:#ef4444;">*</span></label>
                        <textarea id="modal_description" rows="3" required placeholder="ระบุสิ่งที่พบเห็นและข้อมูลสำคัญ..." class="form-control"></textarea>
                    </div>
                    <div style="display:flex;gap:0.65rem;">
                        <button type="button" id="btn-cancel-report" class="btn btn-outline" style="flex:1;">ยกเลิก</button>
                        <button type="submit" class="btn btn-danger" style="flex:2;"><i class="pi pi-send"></i><span>Submit (ส่งรายงาน)</span></button>
                    </div>
                </form>
            </div>
        </div>`;

        bindShellEvents(pagePath);
    }

    function bindShellEvents(pagePath) {
        const aside = document.getElementById('safetySidebar');
        const hamburger = document.getElementById('hamburgerBtn');
        const closeBtn = document.getElementById('closeSidebarBtn');
        if (hamburger) {
            hamburger.addEventListener('click', (e) => {
                e.stopPropagation();
                if (window.innerWidth > 1024) document.body.classList.toggle('sidebar-collapsed');
                else if (aside && aside.classList.contains('open')) {
                    aside.classList.remove('open');
                    aside.classList.add('close');
                } else if (aside) {
                    aside.classList.remove('close');
                    aside.classList.add('open');
                }
            });
        }
        if (closeBtn && aside) {
            closeBtn.addEventListener('click', () => {
                aside.classList.remove('open');
                aside.classList.add('close');
            });
        }

        const profileBtn = document.getElementById('safetyProfileBtn');
        const popup = document.getElementById('safety-profile-popup');
        if (profileBtn && popup) {
            profileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                popup.style.display = popup.style.display === 'none' ? 'block' : 'none';
            });
            document.addEventListener(
                'click',
                (e) => {
                    if (popup && popup.style.display !== 'none' && !popup.contains(e.target) && !profileBtn.contains(e.target)) {
                        popup.style.display = 'none';
                    }
                },
                { once: false }
            );
        }

        const settingsModal = document.getElementById('modal-user-settings');
        const reportModal = document.getElementById('modal-report-incident');
        window.__openReportModal = () => {
            if (reportModal) reportModal.style.display = 'flex';
        };

        const openSettings = document.getElementById('menu-open-settings');
        if (openSettings && settingsModal) {
            openSettings.addEventListener('click', (e) => {
                e.preventDefault();
                if (popup) popup.style.display = 'none';
                settingsModal.style.display = 'flex';
            });
        }
        ['btn-close-settings', 'btn-close-settings-x'].forEach((id) => {
            const el = document.getElementById(id);
            if (el && settingsModal) el.addEventListener('click', () => (settingsModal.style.display = 'none'));
        });
        const resetBtn = document.getElementById('btn-reset-demo');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                store.resetDemoData();
                if (settingsModal) settingsModal.style.display = 'none';
                setFlash('รีเซ็ตข้อมูลเริ่มต้นในระบบเรียบร้อยแล้ว', null);
                render();
            });
        }

        ['btn-close-report-x', 'btn-cancel-report'].forEach((id) => {
            const el = document.getElementById(id);
            if (el && reportModal) el.addEventListener('click', () => (reportModal.style.display = 'none'));
        });

        const modalReportForm = document.getElementById('modal-report-form');
        if (modalReportForm) {
            const codeInput = document.getElementById('modal_location_code');
            codeInput.addEventListener('input', () => {
                codeInput.value = codeInput.value.replace(/\D/g, '').slice(0, 3);
            });
            modalReportForm.addEventListener('submit', (e) => {
                e.preventDefault();
                if (modalReportForm.dataset.submitting === 'true') return;
                const submitBtn = modalReportForm.querySelector('button[type="submit"]');
                modalReportForm.dataset.submitting = 'true';
                if (submitBtn) submitBtn.disabled = true;
                const res = store.createIncident({
                    location_code: codeInput.value,
                    incident_type: document.getElementById('modal_incident_type').value,
                    severity: document.getElementById('modal_severity').value,
                    description: document.getElementById('modal_description').value,
                });
                if (!res.ok) {
                    modalReportForm.dataset.submitting = 'false';
                    if (submitBtn) submitBtn.disabled = false;
                    const errEl = document.getElementById('modal_location_code_error');
                    if (errEl) {
                        errEl.textContent = res.error;
                        errEl.style.display = 'block';
                    }
                    return;
                }
                if (reportModal) reportModal.style.display = 'none';
                state.selectedReportIncidentId = res.incident_id;
                setFlash(res.message, null);
                navigate(`reports?incident_id=${res.incident_id}`);
                render();
            });
        }

        const logoutBtn = document.getElementById('menu-logout');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                store.logout();
                navigate('login');
                render();
            });
        }

        // Page-specific bindings
        bindLocationPickers((code) => {
            if (pagePath === 'map') {
                state.selectedMapCode = code;
                const disp = document.getElementById('location-code-display');
                if (disp) disp.textContent = code;
                const bEl = document.getElementById('lbl-building');
                const fEl = document.getElementById('lbl-floor');
                const rEl = document.getElementById('lbl-room');
                if (bEl) bEl.textContent = code[0];
                if (fEl) fEl.textContent = code[1];
                if (rEl) rEl.textContent = code[2];
                const cBtn = document.getElementById('btn-map-confirm-here');
                if (cBtn) cBtn.href = `#/confirm-location?loc=${code}`;
            }
        });

        if (pagePath === 'map') {
            const btnFault = document.getElementById('btn-report-sensor-fault');
            const btnOnline = document.getElementById('btn-reset-sensor-online');
            if (btnFault) {
                btnFault.addEventListener('click', () => {
                    const res = store.setSensorStatus(state.selectedMapCode, 'fault', 'แจ้งเซนเซอร์ขัดข้องจากหน้าแผนผัง');
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
            if (btnOnline) {
                btnOnline.addEventListener('click', () => {
                    const res = store.setSensorStatus(state.selectedMapCode, 'online', '');
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
        }

        if (pagePath === 'confirm-location') {
            const gpsBtn = document.getElementById('btn-capture-gps');
            if (gpsBtn) {
                gpsBtn.addEventListener('click', () => {
                    const hint = document.getElementById('gps-status-hint');
                    if (!navigator.geolocation) {
                        hint.textContent = 'เบราว์เซอร์ไม่รองรับการดึงพิกัด GPS';
                        return;
                    }
                    hint.textContent = 'กำลังดึงพิกัด GPS...';
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            state.offCampusLat = pos.coords.latitude.toFixed(6);
                            state.offCampusLon = pos.coords.longitude.toFixed(6);
                            hint.textContent = `บันทึกพิกัดแล้ว: ${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)}`;
                        },
                        () => {
                            hint.textContent = 'ไม่สามารถดึงพิกัดได้';
                        },
                        { timeout: 6000 }
                    );
                });
            }

            const confirmForm = document.getElementById('confirm-location-form');
            if (confirmForm) {
                let clickedAction = 'safe';
                confirmForm.querySelectorAll('button[type="submit"]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        clickedAction = btn.getAttribute('data-action') || 'safe';
                    });
                });
                confirmForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const res = store.confirmLocation({
                        submit_action: clickedAction,
                        location_code: document.getElementById('confirm_location_code').value,
                        help_details: document.getElementById('help_details').value,
                        location_note: document.getElementById('location_note').value,
                        latitude: state.offCampusLat,
                        longitude: state.offCampusLon,
                    });
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
        }

        if (pagePath === 'status') {
            const sosForm = document.getElementById('form-trigger-sos');
            if (sosForm) {
                sosForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const res = store.updateSafetyStatus('trigger_sos', document.getElementById('sos_details').value);
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
            const safeBtn = document.getElementById('btn-mark-safe');
            if (safeBtn) {
                safeBtn.addEventListener('click', () => {
                    const res = store.updateSafetyStatus('mark_safe', '');
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
        }

        if (pagePath === 'report-incident') {
            const pageReportForm = document.getElementById('page-report-form');
            if (pageReportForm) {
                pageReportForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    if (pageReportForm.dataset.submitting === 'true') return;
                    const submitBtn = pageReportForm.querySelector('button[type="submit"]');
                    pageReportForm.dataset.submitting = 'true';
                    if (submitBtn) submitBtn.disabled = true;
                    const res = store.createIncident({
                        location_code: document.getElementById('report_location_code').value,
                        incident_type: document.getElementById('page_incident_type').value,
                        severity: document.getElementById('page_severity').value,
                        description: document.getElementById('page_description').value,
                    });
                    if (!res.ok) {
                        pageReportForm.dataset.submitting = 'false';
                        if (submitBtn) submitBtn.disabled = false;
                        setFlash(null, res.error);
                        render();
                        return;
                    }
                    state.selectedReportIncidentId = res.incident_id;
                    setFlash(res.message, null);
                    navigate(`reports?incident_id=${res.incident_id}`);
                    render();
                });
            }
        }

        if (pagePath === 'notifications') {
            const allRead = document.getElementById('btn-mark-all-read');
            if (allRead) {
                allRead.addEventListener('click', () => {
                    store.markAllNotificationsRead();
                    setFlash('ทำเครื่องหมายอ่านการแจ้งเตือนทั้งหมดแล้ว', null);
                    render();
                });
            }
            document.querySelectorAll('[data-read-notif]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    store.markNotificationRead(Number(btn.getAttribute('data-read-notif')));
                    render();
                });
            });
        }

        if (pagePath === 'reports') {
            const sel = document.getElementById('report_incident_select');
            if (sel) {
                sel.addEventListener('change', () => {
                    state.selectedReportIncidentId = Number(sel.value);
                    navigate(`reports?incident_id=${sel.value}`);
                });
            }
        }

        if (pagePath === 'incidents') {
            const admForm = document.getElementById('admin-announce-form');
            if (admForm) {
                admForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    if (admForm.dataset.submitting === 'true') return;
                    const submitBtn = admForm.querySelector('button[type="submit"]');
                    admForm.dataset.submitting = 'true';
                    if (submitBtn) submitBtn.disabled = true;
                    const res = store.createIncident({
                        incident_type: document.getElementById('adm_incident_type').value,
                        severity: document.getElementById('adm_severity').value,
                        location_code: document.getElementById('adm_location_code').value,
                        description: document.getElementById('adm_description').value,
                    });
                    if (!res.ok) {
                        admForm.dataset.submitting = 'false';
                        if (submitBtn) submitBtn.disabled = false;
                    }
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
            document.querySelectorAll('[data-inc-update]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-inc-update'));
                    const next = btn.getAttribute('data-inc-next');
                    const res = store.updateIncidentStatus(id, next);
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            });
            document.querySelectorAll('[data-inc-filter]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    state.incidentFilter = btn.getAttribute('data-inc-filter');
                    render();
                });
            });
        }

        if (pagePath === 'buildings') {
            const roomForm = document.getElementById('upsert-room-form');
            if (roomForm) {
                roomForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const res = store.upsertRoom({
                        floor_id: Number(document.getElementById('bld_floor_id').value),
                        room_code: document.getElementById('bld_room_code').value,
                        room_name: document.getElementById('bld_room_name').value,
                        room_type: document.getElementById('bld_room_type').value,
                        is_exit: document.getElementById('bld_is_exit').checked,
                        is_assembly: document.getElementById('bld_is_assembly').checked,
                    });
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
            document.querySelectorAll('[data-bld-sensor]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const rid = Number(btn.getAttribute('data-bld-sensor'));
                    const next = btn.getAttribute('data-bld-next');
                    const res = store.setSensorStatus(rid, next, next === 'fault' ? 'แจ้งซ่อมบำรุงโดยเจ้าหน้าที่' : '');
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            });
            startBuildingsTelemetryPoll();
        }

        if (pagePath === 'users') {
            const cuForm = document.getElementById('create-user-form');
            if (cuForm) {
                cuForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const res = store.createUser({
                        username: document.getElementById('cu_username').value,
                        full_name: document.getElementById('cu_full_name').value,
                        password: document.getElementById('cu_password').value,
                        role_id: Number(document.getElementById('cu_role_id').value),
                        class_dept: document.getElementById('cu_class_dept').value,
                        phone: document.getElementById('cu_phone').value,
                        line_id: document.getElementById('cu_line_id').value,
                    });
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            }
            document.querySelectorAll('[data-user-toggle]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const uid = Number(btn.getAttribute('data-user-toggle'));
                    const next = btn.getAttribute('data-user-next');
                    const res = store.toggleUserStatus(uid, next);
                    setFlash(res.ok ? res.message : null, res.ok ? null : res.error);
                    render();
                });
            });
        }
    }

    let buildingsTelemetryTimer = null;

    function stopBuildingsTelemetryPoll() {
        if (buildingsTelemetryTimer !== null) {
            clearInterval(buildingsTelemetryTimer);
            buildingsTelemetryTimer = null;
        }
    }

    function getHardwareStatusUrl() {
        if (window.SAFETY_API_BASE) {
            return String(window.SAFETY_API_BASE).replace(/\/$/, '') + '/api/hardware/status';
        }
        const host = window.location.hostname;
        if (host === '127.0.0.1' || host === 'localhost') {
            return 'http://127.0.0.1:8000/api/hardware/status';
        }
        return 'http://127.0.0.1:8000/api/hardware/status';
    }

    function renderBuildingsTelemetryCell(roomCode, t) {
        const cell = document.querySelector(`[data-telemetry-room="${roomCode}"]`);
        if (!cell) return;
        const key = (t && t.sensor_key) ? t.sensor_key : `A${Math.max(0, Number(roomCode) - 1)}`;
        if (!t || t.status === 'offline' || (t.temperature_c === null && t.humidity_pct === null && t.status !== 'err')) {
            cell.innerHTML = `<span class="p-tag p-tag-secondary" style="font-size:0.78rem;">${escapeHtml(key)}: ออฟไลน์</span>`;
            return;
        }
        if (t.status === 'err' || (t.temperature_c === null && t.humidity_pct === null)) {
            cell.innerHTML = `<span class="p-tag p-tag-warning" style="font-size:0.78rem;">${escapeHtml(key)}: ERR / ขัดข้อง</span>`;
            return;
        }
        const tempStr = t.temperature_c !== null ? `${Number(t.temperature_c).toFixed(1)}°C` : '--';
        const humStr = t.humidity_pct !== null ? `${Number(t.humidity_pct).toFixed(0)}%` : '--';
        const tempTagClass = (t.temperature_c !== null && Number(t.temperature_c) >= 45) ? 'p-tag-danger' : 'p-tag-info';
        cell.innerHTML = `<span class="p-tag ${tempTagClass}" style="font-size:0.78rem;margin-right:4px;">${escapeHtml(tempStr)}</span>`
            + `<span class="p-tag p-tag-secondary" style="font-size:0.78rem;">RH ${escapeHtml(humStr)}</span>`;
    }

    function startBuildingsTelemetryPoll() {
        stopBuildingsTelemetryPoll();
        const poll = async () => {
            const badge = document.getElementById('telemetry-live-status');
            if (!badge) {
                stopBuildingsTelemetryPoll();
                return;
            }
            try {
                const res = await fetch(getHardwareStatusUrl(), { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                const rooms = Array.isArray(data.rooms) ? data.rooms : [];
                rooms.forEach((rm) => renderBuildingsTelemetryCell(String(rm.room_code), rm.telemetry || null));
                const updatedAt = data.telemetry && data.telemetry.updated_at ? new Date(data.telemetry.updated_at).toLocaleTimeString('th-TH') : null;
                badge.className = updatedAt ? 'p-tag p-tag-success' : 'p-tag p-tag-secondary';
                badge.textContent = updatedAt ? `DHT11 Live • ${updatedAt}` : 'DHT11: รอสัญญาณจาก Bridge';
            } catch (_err) {
                badge.className = 'p-tag p-tag-secondary';
                badge.textContent = 'DHT11: ออฟไลน์ (Local Bridge)';
            }
        };
        poll();
        buildingsTelemetryTimer = setInterval(poll, 1500);
    }

    function render() {
        stopBuildingsTelemetryPoll();
        const user = store.getCurrentUser();
        const route = getRoute();

        if (!user || route.path === 'login') {
            document.documentElement.classList.add('tp-login-active');
            renderLogin();
            return;
        }

        document.documentElement.classList.remove('tp-login-active');
        renderAppShell(user, route);
    }

    window.addEventListener('hashchange', render);
    render();
})();
