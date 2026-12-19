<?php

namespace App\Http\Controllers;

use App\Enums\WantStatus;
use App\Models\Recruitment;
use App\Notifications\RecruitmentClosed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class RecruitmentCloseController extends Controller
{
    /**
     * 募集した人が、手動で募集を締め切る（Issue #34）。締め切ったら再開はできない
     */
    public function store(Recruitment $recruitment): RedirectResponse
    {
        $this->authorize('close', $recruitment); // 募集した本人で、まだ締め切っていない募集だけ（それ以外は 403）

        DB::transaction(function () use ($recruitment) {
            // 募集の行をロックする（承認・日程を決める処理と同時に動いても、状態がずれないように）
            $locked = Recruitment::whereKey($recruitment->id)->lockForUpdate()->firstOrFail();
            if ($locked->closed_at !== null) {
                return; // もう締め切られていれば何もしない（通知を2回送らない）
            }

            $locked->forceFill(['closed_at' => now()])->save();

            // 返事待ちの人と、承認された人に知らせる（見送りの人には、もう結果を伝えてあるので送らない）
            $users = $locked->wantedUsers()
                ->wherePivotIn('status', [WantStatus::Pending->value, WantStatus::Approved->value])
                ->get();
            Notification::send($users, new RecruitmentClosed($locked));
        });

        return redirect()->route('recruitments.show', $recruitment)->with('success', '募集を締め切りました。');
    }
}
