<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * 通知の一覧（Issue #32）。自分あての通知だけを、新しい順に出す
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // 先に一覧を取り出してから「見た」にする（まだ見ていなかった通知に、画面で色を付けるため）
        $notifications = $user->notifications()->paginate(20);
        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications.index', compact('notifications'));
    }
}
