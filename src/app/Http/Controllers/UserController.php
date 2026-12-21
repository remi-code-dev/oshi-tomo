<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * プロフィール（ログイン不要。Issue #10）
     */
    public function show(Request $request, User $user): View
    {
        // その人の募集（過去の募集も含む。設計書のとおり）。日時が新しい順
        // N+1 対策：カードに表示するリレーションと「行きたい！」の数をまとめて読み込む
        $recruitments = $user->recruitments()
            ->with(['work', 'category', 'prefecture', 'candidateDates'])
            ->withCount('wantedUsers')
            // ブロックした人・された人の募集は出さない（Issue #16）
            ->when($request->user()?->hasBlockWith($user), fn ($query) => $query->whereRaw('1 = 0'))
            // 見られない「友達だけ」の募集は出さない（Issue #15）
            ->visibleTo($request->user())
            ->orderByDesc('event_at')
            ->paginate(10);

        // ブロックのボタンの表示に使う（Issue #16）。自分がブロックしているかだけを渡し、相手にブロックされていることは画面に出さない
        $me = $request->user();
        $isBlocking = (bool) $me?->blockedUsers()->whereKey($user->id)->exists();
        $sharesRecruitment = (bool) $me?->sharesUpcomingRecruitmentWith($user);

        // 相手との関係（Issue #15）。ログインしていて、自分以外のときだけ
        $relation = $me && $me->id !== $user->id ? $me->relationTo($user) : null;

        return view('users.show', compact('user', 'recruitments', 'isBlocking', 'sharesRecruitment', 'relation'));
    }
}
