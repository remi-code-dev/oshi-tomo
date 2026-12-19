<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * プロフィール（ログイン不要。Issue #10）
     */
    public function show(User $user): View
    {
        // その人の募集（過去の募集も含む。設計書のとおり）。日時が新しい順
        // N+1 対策：カードに表示するリレーションと「行きたい！」の数をまとめて読み込む
        $recruitments = $user->recruitments()
            ->with(['work', 'category', 'prefecture', 'candidateDates'])
            ->withCount('wantedUsers')
            ->orderByDesc('event_at')
            ->paginate(10);

        return view('users.show', compact('user', 'recruitments'));
    }
}
