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

        // 募集している日のカレンダー（Issue #43）
        $calendarDates = $this->calendarDates($me, $user);

        // 推しの作品（Issue #12）。相手のプロフィールでは、自分と同じ作品を目立たせるために、自分の作品も渡す
        $user->load(['works' => fn ($query) => $query->orderByRaw("name = 'その他'")->orderBy('works.id')]);
        $myWorkIds = $me && $me->id !== $user->id ? $me->works()->pluck('works.id')->all() : [];

        return view('users.show', compact('user', 'recruitments', 'isBlocking', 'sharesRecruitment', 'relation', 'calendarDates', 'myWorkIds'));
    }

    /**
     * カレンダーに出す日（Issue #43）。日付ごとに、その日の募集をまとめる
     * 出すのは募集中（締め切っていない・日時が過ぎていない）の募集だけ
     * 日程が決まっていれば決まった日、決まる前は過ぎていない候補の日時
     * 見られる募集のルールは、プロフィールの募集一覧と同じ（ブロック・友達だけ）
     *
     * @return array<string, list<array{time: string, title: string, url: string}>>
     */
    private function calendarDates(?User $me, User $user): array
    {
        if ($me?->hasBlockWith($user)) {
            return [];
        }

        $recruitments = $user->recruitments()
            ->with('candidateDates')
            ->visibleTo($me)
            ->whereNull('closed_at')
            ->where('event_at', '>=', now()) // event_at は一番遅い候補（決まったあとは決まった日時）
            ->get();

        $dates = [];
        foreach ($recruitments as $recruitment) {
            $times = $recruitment->date_decided_at !== null
                ? collect([$recruitment->event_at])
                : $recruitment->candidateDates->pluck('starts_at')->filter(fn ($time) => $time->isFuture());

            foreach ($times as $time) {
                $dates[$time->toDateString()][] = [
                    'time' => $time->format('H:i'),
                    'title' => $recruitment->title,
                    'url' => route('recruitments.show', $recruitment),
                ];
            }
        }

        // 日付の順、同じ日の中は時刻の順にする
        ksort($dates);
        foreach ($dates as &$items) {
            usort($items, fn ($a, $b) => strcmp($a['time'], $b['time']));
        }
        unset($items);

        return $dates;
    }
}
