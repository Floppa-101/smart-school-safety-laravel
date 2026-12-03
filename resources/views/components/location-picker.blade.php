@props([
    'id' => 'location-picker',
    'inputId' => 'location_code',
    'inputName' => 'location_code',
    'errorId' => null,
    'hintId' => null,
    'value' => '',
    'required' => true,
    'label' => 'หมายเลขห้อง (1–3)',
    'placeholder' => 'เช่น 1',
    'inputClass' => 'form-control font-mono',
    'collapsible' => false,
    'startOpen' => null,
    'initialView' => null,
    'isMainMap' => false,
])
@php
    $errorId = $errorId ?: ($inputId . '_error');
    $hintId = $hintId ?: ($inputId . '_hint');
    $value = trim((string) $value);
    $isValid = (bool) preg_match('/^[1-3]$/', $value);
    $selFloor = $isValid ? 1 : 0;
    $selRoom = $isValid ? (int) $value : 0;
    $startOpen = $startOpen ?? !$collapsible;
    $resolvedInitialView = ($initialView ?? ($isValid ? 'front' : 'top')) === 'front' ? 'front' : 'top';
@endphp

<div class="safety-lp" id="{{ $id }}" data-location-picker data-input-id="{{ $inputId }}">
    <div class="safety-lp-input-row">
        <label for="{{ $inputId }}" class="form-label" style="display: block; margin-bottom: 0.35rem;">
            {{ $label }} @if($required)<span style="color: #ef4444;" aria-hidden="true">*</span>@endif
        </label>
        <div class="safety-lp-input-wrap">
            <input
                type="text"
                id="{{ $inputId }}"
                name="{{ $inputName }}"
                inputmode="numeric"
                maxlength="1"
                pattern="[1-3]"
                @if($required) required @endif
                aria-describedby="{{ $hintId }} {{ $errorId }}"
                placeholder="{{ $placeholder }}"
                value="{{ $value }}"
                class="{{ $inputClass }}"
                style="font-size: 1.1rem; font-weight: 700; letter-spacing: 0.1em;"
                data-lp-input
            >
            @if ($collapsible)
                <button type="button" class="btn btn-outline safety-lp-toggle-btn" data-lp-toggle aria-expanded="{{ $startOpen ? 'true' : 'false' }}">
                    <i class="pi pi-map" aria-hidden="true"></i>
                    <span>{{ $startOpen ? 'ซ่อนแผนผัง' : 'เลือกจากแผนผัง' }}</span>
                </button>
            @endif
        </div>
        <div id="{{ $hintId }}" class="safety-lp-hint">
            พิมพ์หมายเลขห้อง 1–3 (อาคาร 1 · ชั้น 1 · ห้อง 1–3) หรือแตะเลือกห้องบนแผนผังด้านล่าง
        </div>
        <div id="{{ $errorId }}" role="alert" aria-live="polite" style="display: none; margin-top: 0.35rem; font-size: 0.82rem; font-weight: 600; color: #ef4444;"></div>
    </div>

    <div class="safety-lp-map-box" data-lp-panel @if(!$startOpen) hidden @endif>
        <div class="safety-lp-map-root" id="{{ $id }}-map" data-safety-map data-initial-view="{{ $resolvedInitialView }}">
            <div @if($isMainMap) id="map-view-top" @endif class="safety-lp-view" data-lp-view="top" @if($resolvedInitialView !== 'top') hidden @endif>
                <div class="safety-lp-bar">
                    <span class="safety-lp-bar-title">ผังโรงเรียน (มุมมองด้านบน)</span>
                    <span class="safety-lp-bar-note">แตะที่อาคารเพื่อเลือกห้อง</span>
                </div>
                <div class="safety-topview-canvas" role="region" aria-label="ผังโรงเรียน มุมมองด้านบน">
                    <div class="safety-topview-building-zone">
                        <button type="button" class="safety-topview-building" data-topview-building="1" data-lp-open-building="1">
                            <span class="safety-topview-building-head">
                                <span class="safety-topview-building-title">อาคาร 1</span>
                                <span class="safety-topview-building-pill" @if($isMainMap) id="topview-b1-status" @endif data-lp-b1-status>สถานะปกติ</span>
                            </span>
                            <span class="safety-topview-building-meta font-mono">1 ชั้น · 3 ห้อง (ห้อง 1–3)</span>
                            <span class="safety-topview-building-cta">แตะเพื่อเลือกชั้นและห้อง →</span>
                        </button>
                    </div>
                    <div class="safety-topview-field">สนามหน้าอาคาร</div>
                </div>
            </div>

            <div @if($isMainMap) id="map-view-front" @endif class="safety-lp-view" data-lp-view="front" @if($resolvedInitialView !== 'front') hidden @endif>
                <div class="safety-lp-bar">
                    <button type="button" @if($isMainMap) id="btn-back-to-topview" @endif class="safety-back-btn safety-back-btn--sm" data-lp-back>
                        <span>← กลับผังโรงเรียน</span>
                    </button>
                    <span class="safety-lp-bar-title">อาคาร 1 (มุมมองด้านหน้า)</span>
                </div>
                <div class="safety-elevation-shell" role="region" aria-label="แผนผังมุมมองด้านหน้า อาคาร 1">
                    <div class="safety-elevation-facade">
                        @php $f = 1; @endphp
                            <div class="safety-elevation-floor {{ $selFloor === 1 ? 'is-active-floor' : '' }}" data-lp-floor-row="1">
                                <div class="safety-elevation-stair safety-elevation-stair--left" aria-hidden="true">
                                    <span class="safety-elevation-stair-fl font-mono">1F</span>
                                    <span class="safety-elevation-stair-lbl">บันไดซ้าย</span>
                                </div>
                                <div class="safety-elevation-bays" role="group" aria-label="ชั้น 1">
                                    @for ($r = 1; $r <= 3; $r++)
                                        @php
                                            $code = (string) $r;
                                            $active = ($selRoom === $r);
                                        @endphp
                                        <button
                                            type="button"
                                            class="safety-elevation-bay {{ $active ? 'selected' : '' }}"
                                            data-lp-floor="1"
                                            data-lp-room="{{ $r }}"
                                            data-lp-code="{{ $code }}"
                                            aria-pressed="{{ $active ? 'true' : 'false' }}"
                                            aria-label="อาคาร 1 ชั้น 1 ห้อง {{ $r }}"
                                        >
                                            <span class="safety-elevation-bay-dot" aria-hidden="true"></span>
                                            <span class="safety-elevation-bay-code font-mono">{{ $code }}</span>
                                            <span class="safety-elevation-bay-label">ห้อง {{ $r }}</span>
                                        </button>
                                    @endfor
                                </div>
                                <div class="safety-elevation-stair safety-elevation-stair--right" aria-hidden="true">
                                    <span class="safety-elevation-stair-lbl">บันไดขวา</span>
                                </div>
                            </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
(function() {
    window.__safetyFloorDataCache = window.__safetyFloorDataCache || {};
    var riskLoaded = false;
    var mapDataBaseUrl = @json(route('api.map-data'));

    function applyRiskToMapRoot(mapRoot) {
        var cache = window.__safetyFloorDataCache;
        var dangerCount = 0, warningCount = 0, offlineCount = 0;

        var data = cache[1];
        if (data) {
            var rooms = data.rooms || [];
            var zones = data.zones || {};
            var roomByCode = {};
            rooms.forEach(function(rm) {
                if (rm && rm.room_code !== undefined) roomByCode[String(rm.room_code)] = rm;
            });
            for (var i = 0; i < 3; i++) {
                var rNum = String(i + 1);
                var rm = roomByCode[rNum] || rooms[i];
                var z = (rm && zones[String(rm.room_id)]) ? zones[String(rm.room_id)] : 'normal';
                var bay = mapRoot.querySelector('[data-lp-code="' + rNum + '"]') || mapRoot.querySelector('[data-lp-floor="1"][data-lp-room="' + rNum + '"]');
                if (bay) {
                    bay.classList.remove('zone-danger', 'zone-warning', 'zone-safe', 'zone-sensor-offline');
                    bay.title = '';
                    if (z === 'danger') {
                        bay.classList.add('zone-danger');
                        bay.title = 'พื้นที่แจ้งเหตุฉุกเฉิน (ALERT)';
                    } else if (z === 'warning') {
                        bay.classList.add('zone-warning');
                    } else if (z === 'sensor_offline') {
                        bay.classList.add('zone-sensor-offline');
                        bay.title = 'เซนเซอร์ออฟไลน์/ขัดข้อง (Blind Spot) — ต้องตรวจสอบพื้นที่ด้วยตนเอง';
                    } else if (z === 'safe') {
                        bay.classList.add('zone-safe');
                    }
                }
            }
            Object.keys(zones).forEach(function(k) {
                if (zones[k] === 'danger') dangerCount++;
                else if (zones[k] === 'warning') warningCount++;
                else if (zones[k] === 'sensor_offline') offlineCount++;
            });
        }

        var pill = mapRoot.querySelector('[data-lp-b1-status]');
        var bldg = mapRoot.querySelector('[data-lp-open-building="1"]');
        if (pill && bldg) {
            bldg.classList.remove('zone-danger', 'zone-warning', 'zone-sensor-offline');
            pill.classList.remove('is-danger', 'is-warning');
            if (dangerCount > 0) {
                bldg.classList.add('zone-danger');
                pill.classList.add('is-danger');
                pill.textContent = 'พื้นที่เสี่ยง (' + dangerCount + ' จุด)';
            } else if (warningCount > 0) {
                bldg.classList.add('zone-warning');
                pill.classList.add('is-warning');
                pill.textContent = 'เฝ้าระวัง (' + warningCount + ' จุด)';
            } else if (offlineCount > 0) {
                bldg.classList.add('zone-sensor-offline');
                pill.textContent = 'เซนเซอร์ออฟไลน์ (' + offlineCount + ' จุด)';
            } else {
                pill.textContent = 'สถานะปกติ';
            }
        }
    }

    function loadFloorRisk(force) {
        if (riskLoaded && !force) return;
        riskLoaded = true;
        fetch(mapDataBaseUrl + '?floor=1', { cache: 'no-store' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.status === 'success') {
                    window.__safetyFloorDataCache[1] = data;
                }
                document.querySelectorAll('[data-safety-map]').forEach(applyRiskToMapRoot);
                document.dispatchEvent(new CustomEvent('safety:map-data-loaded', { detail: { cache: window.__safetyFloorDataCache } }));
            })
            .catch(function() {
                document.dispatchEvent(new CustomEvent('safety:map-data-error'));
            });
    }

    window.refreshSafetyMaps = function() {
        loadFloorRisk(true);
    };

    function initMapRoot(mapRoot) {
        if (!mapRoot || mapRoot.dataset.lpMapBound === '1') return;
        mapRoot.dataset.lpMapBound = '1';

        var picker = mapRoot.closest('[data-location-picker]');
        var input = picker ? picker.querySelector('[data-lp-input]') : null;
        var panel = picker ? picker.querySelector('[data-lp-panel]') : null;
        var toggleBtn = picker ? picker.querySelector('[data-lp-toggle]') : null;
        var topView = mapRoot.querySelector('[data-lp-view="top"]');
        var frontView = mapRoot.querySelector('[data-lp-view="front"]');
        var openBldg = mapRoot.querySelector('[data-lp-open-building]');
        var backBtn = mapRoot.querySelector('[data-lp-back]');
        var bays = mapRoot.querySelectorAll('[data-lp-code]');
        var rows = mapRoot.querySelectorAll('[data-lp-floor-row]');

        function setView(name) {
            if (topView) topView.hidden = (name !== 'top');
            if (frontView) frontView.hidden = (name !== 'front');
        }

        function highlightCode(code, openFrontIfValid) {
            var valid = /^[1-3]$/.test(code);
            bays.forEach(function(b) {
                var match = valid && b.getAttribute('data-lp-code') === code;
                b.classList.toggle('selected', match);
                b.setAttribute('aria-pressed', match ? 'true' : 'false');
            });
            rows.forEach(function(row) {
                row.classList.toggle('is-active-floor', valid && row.getAttribute('data-lp-floor-row') === '1');
            });
            if (valid && openFrontIfValid) setView('front');
        }

        if (toggleBtn && panel) {
            toggleBtn.addEventListener('click', function() {
                var isHidden = panel.hidden;
                panel.hidden = !isHidden;
                toggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                var span = toggleBtn.querySelector('span');
                if (span) span.textContent = isHidden ? 'ซ่อนแผนผัง' : 'เลือกจากแผนผัง';
            });
        }
        if (openBldg) openBldg.addEventListener('click', function() { setView('front'); });
        if (backBtn) backBtn.addEventListener('click', function() { setView('top'); });

        bays.forEach(function(b) {
            b.addEventListener('click', function() {
                var code = b.getAttribute('data-lp-code') || '';
                var fl = parseInt(b.getAttribute('data-lp-floor') || '1', 10);
                var rm = parseInt(b.getAttribute('data-lp-room') || '1', 10);
                if (input) input.value = code;
                highlightCode(code, true);
                mapRoot.dispatchEvent(new CustomEvent('safety:room-picked', {
                    bubbles: true,
                    detail: { building: 1, floor: fl, room: rm, code: code }
                }));
            });
        });

        if (input) {
            input.addEventListener('input', function() {
                var cleaned = input.value.replace(/\D/g, '').slice(0, 1);
                if (input.value !== cleaned) input.value = cleaned;
                highlightCode(cleaned, true);
                if (/^[1-3]$/.test(cleaned)) {
                    mapRoot.dispatchEvent(new CustomEvent('safety:room-picked', {
                        bubbles: true,
                        detail: { building: 1, floor: 1, room: parseInt(cleaned, 10), code: cleaned }
                    }));
                }
            });
            highlightCode(input.value.trim(), false);
        }
    }

    function initAll() {
        document.querySelectorAll('[data-safety-map]').forEach(initMapRoot);
        loadFloorRisk(false);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAll);
    else initAll();
})();
</script>
@endpush
@endonce
