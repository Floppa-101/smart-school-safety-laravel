<?php

namespace App\Http\Controllers;

use App\Services\NotificationDataflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationDataflowService $notifications
    ) {}

    public function index(Request $request): View
    {
        $items = $this->notifications->getUserNotifications((int) $request->user()->user_id, 50);
        $unreadCount = count(array_filter($items, fn ($n) => ($n['status'] ?? '') !== 'read'));

        return view('notifications', [
            'notifications' => $items,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markRead(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->user_id;
        $action = (string) $request->input('action', '');

        if ($action === 'mark_all_read') {
            $this->notifications->markAllAsRead($userId);

            return back()->with('flash_success', 'ทำเครื่องหมายว่าอ่านทั้งหมดแล้วเรียบร้อย');
        }

        $notifId = (int) $request->input('notification_id', 0);
        if ($notifId > 0) {
            $this->notifications->markAsRead($notifId, $userId);

            return back()->with('flash_success', 'ทำเครื่องหมายว่าอ่านแล้วเรียบร้อย');
        }

        return back();
    }
}
