<?php

namespace App\Http\Controllers;

use App\Models\Recruitment;
use App\Notifications\MemberLeft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecruitmentLeaveController extends Controller
{
    /**
     * 承認された人が、参加をやめる（Issue #16）。締め切ったあとでもやめられる
     */
    public function store(Request $request, Recruitment $recruitment): RedirectResponse
    {
        $this->authorize('leave', $recruitment); // 承認された人でなければ 403

        $user = $request->user();

        DB::transaction(function () use ($recruitment, $user) {
            // 募集の行をロックする（承認・日程を決める処理と同時に動いても、人数がずれないように）
            $locked = Recruitment::whereKey($recruitment->id)->lockForUpdate()->firstOrFail();

            // 2回押されても、通知を2回送らない
            if (! $locked->approvedUsers()->whereKey($user->id)->exists()) {
                return;
            }

            $user->leaveRecruitments([$locked->id]); // 送ったメッセージは残す
            $locked->user->notify(new MemberLeft($locked, $user, $locked->approvedUsers()->count()));
        });

        return redirect()->route('recruitments.show', $recruitment)->with('success', '参加をやめました。');
    }
}
