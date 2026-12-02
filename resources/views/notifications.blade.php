@extends('layouts.app', ['title' => 'การแจ้งเตือน'])

@section('content')
<div class="safety-card" id="notifications-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <h2 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a;">การแจ้งเตือนเหตุฉุกเฉิน</h2>
        <p style="margin: 0.2rem 0 0; color: #64748b; font-size: 0.85rem;">Emergency Broadcast & Notifications</p>
    </div>
    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        <span style="font-size: 0.82rem; color: #64748b;">{{ count($notifications) > 0 ? count($notifications) . ' ข้อความ' : 'ไม่มีข้อความ' }}</span>
        @if ($unreadCount > 0)
            <form action="{{ route('notifications.post') }}" method="POST" style="margin: 0;">
                @csrf
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-outline" style="min-height: 36px; padding: 0.35rem 0.85rem; font-size: 0.82rem;">
                    <i class="pi pi-check-square"></i><span>อ่านทั้งหมด ({{ $unreadCount }})</span>
                </button>
            </form>
        @endif
    </div>
</div>

@if (empty($notifications))
    <div class="safety-card" id="notifications-empty" style="text-align: center; padding: 3.5rem 1.5rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
        <h3 style="margin: 0 0 0.35rem; font-size: 1.15rem; font-weight: 600; color: #1e293b;">ไม่มีการแจ้งเตือน</h3>
        <p style="margin: 0 auto; color: #64748b; font-size: 0.9rem; max-width: 440px;">ยังไม่มีประวัติการแจ้งเตือนเหตุฉุกเฉินสำหรับบัญชีของท่าน ทุกพื้นที่อยู่ในสภาวะปกติ</p>
    </div>
@else
    <section id="notifications-list">
        <div class="safety-notif-grid" style="margin-bottom: 1.25rem;">
            @foreach ($notifications as $n)
                @php
                    $isUnread = ($n['status'] ?? '') !== 'read';
                    $channelLabel = match (strtolower((string) ($n['channel'] ?? 'web'))) {
                        'push' => 'IoT / Push Alert',
                        'line' => 'LINE Notify',
                        'maintenance' => 'Maintenance / Sensor',
                        default => 'Web / Sensor Broadcast',
                    };
                @endphp
                <article class="safety-notif-card {{ $isUnread ? 'unread' : '' }}">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            {{ $n['title'] }}
                        </h3>
                        <span class="p-tag {{ $isUnread ? 'p-tag-success' : 'p-tag-secondary' }}">{{ $isUnread ? 'ใหม่' : 'อ่านแล้ว' }}</span>
                    </div>
                    <p style="margin: 0.45rem 0; font-size: 0.88rem; color: #334155;">{{ $n['message'] }}</p>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: #64748b;">
                        <span>{{ $channelLabel }} • {{ $n['sent_at'] }}</span>
                        @if ($isUnread)
                            <form action="{{ route('notifications.post') }}" method="POST" style="margin: 0;">
                                @csrf
                                <input type="hidden" name="notification_id" value="{{ (int) $n['notification_id'] }}">
                                <button type="submit" class="btn btn-outline" style="padding: 2px 8px; font-size: 0.75rem; min-height: 26px;">ทำเครื่องหมายอ่านแล้ว</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection
