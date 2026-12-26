<?php

namespace App\Http\Controllers;

use App\Enums\WantStatus;
use App\Http\Requests\UpdateWantRequest;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\MeetingNoteUpdated;
use App\Notifications\MemberLeft;
use App\Notifications\NewMessage;
use App\Notifications\RecruitmentClosed;
use App\Notifications\RecruitmentWanted;
use App\Notifications\WantReplied;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class WantController extends Controller
{
    /**
     * 「行きたい！」を押す・取り消す（Ajax。画面ではなく JSON を返す）
     */
    public function toggle(Request $request, Recruitment $recruitment): JsonResponse
    {
        $this->authorize('want', $recruitment); // 自分の募集なら 403

        $user = $request->user();

        $wanted = DB::transaction(function () use ($recruitment, $user) {
            // 募集の行をロックする（承認と同時に動いても、人数と通知がずれないように）
            Recruitment::whereKey($recruitment->id)->lockForUpdate()->firstOrFail();
            $wasApproved = $recruitment->approvedUsers()->whereKey($user->id)->exists();

            // 押していなければ追加、押していれば取り消す（attach と detach を1回で切り替える）
            $result = $recruitment->wantedUsers()->toggle($user->id);
            $wanted = count($result['attached']) > 0; // 今回「追加」されたら true

            if ($wanted) {
                $recruitment->user->notify(new RecruitmentWanted($recruitment, $user));
            } else {
                // 取り消したら、募集した人への通知と、自分に届いた返事の通知も消す
                $recruitment->user->notifications()
                    ->where('type', RecruitmentWanted::class)
                    ->where('data->recruitment_id', $recruitment->id)
                    ->where('data->user_id', $user->id)
                    ->delete();
                $this->deleteReplyNotification($recruitment, $user);
                $this->deleteMessageNotification($recruitment, $user);

                // 承認されていた人が取り消したら、「参加をやめる」と同じように、募集した人に知らせる（Issue #16）
                if ($wasApproved) {
                    $recruitment->user->notify(new MemberLeft($recruitment, $user, $recruitment->approvedUsers()->count()));
                }

                // 取り消したら、候補の日時への 〇× も消す（Issue #33）
                DB::table('candidate_date_user')
                    ->where('user_id', $user->id)
                    ->whereIn('candidate_date_id', $recruitment->candidateDates()->pluck('id'))
                    ->delete();
            }

            return $wanted;
        });

        return response()->json([
            'wanted' => $wanted,
            'count' => $recruitment->wantedUsers()->count(),
        ]);
    }

    /**
     * 一緒に行く人を選ぶ（承認・見送り・返事待ちに戻す。Issue #11）
     */
    public function update(UpdateWantRequest $request, Recruitment $recruitment, User $user): RedirectResponse
    {
        $this->authorize('changeMember', $recruitment); // 募集した本人でない・締め切った募集なら 403

        $status = WantStatus::from($request->validated('status'));

        DB::transaction(function () use ($recruitment, $user, $status) {
            // 募集の行をロックする（この処理が終わるまで、同じ募集のほかの承認は待つ）
            // ロックしないと、同時に2回承認したときに、どちらも「まだ空きがある」と判断して人数を超えてしまう
            $locked = Recruitment::whereKey($recruitment->id)->lockForUpdate()->firstOrFail();

            // 「行きたい！」を押していない人は選べない（404）
            $wantedUser = $locked->wantedUsers()->findOrFail($user->id);

            // もう同じ返事になっていれば何もしない（同じ通知を2回送らない）
            if ($wantedUser->pivot->getAttribute('status') === $status->value) {
                return;
            }

            if ($status === WantStatus::Approved) {
                // ほかに承認した人の数（募集人数は、自分のほかに何人か）
                $approvedCount = $locked->wantedUsers()
                    ->wherePivot('status', WantStatus::Approved->value)
                    ->whereKeyNot($user->id)
                    ->count();

                if ($approvedCount >= $locked->capacity) {
                    throw ValidationException::withMessages([
                        'status' => '募集人数に達しています。承認するには、ほかの人の承認を取り消してください。',
                    ]);
                }
            }

            $locked->wantedUsers()->updateExistingPivot($user->id, ['status' => $status->value]);

            // 前の返事の通知を消してから、新しい返事を知らせる（返事待ちに戻したときは消すだけ）
            $this->deleteReplyNotification($locked, $user);
            if ($status !== WantStatus::Pending) {
                $user->notify(new WantReplied($locked, $status));
            }

            // 承認が外れたら部屋に入れなくなるので、メッセージの通知も消す（押すと 403 になるのを防ぐ。Issue #35）
            if ($status !== WantStatus::Approved) {
                $this->deleteMessageNotification($locked, $user);
            }

            // もう一度募集した（日程が決まっている）募集で、承認が募集人数までそろったら、また締め切る（Issue #46）
            // 返事待ちの人には「締め切られた」と知らせる（日程を決めて締め切ったときと同じ）
            if ($status === WantStatus::Approved
                && $locked->date_decided_at !== null
                && $locked->approvedUsers()->count() >= $locked->capacity) {
                $locked->forceFill(['closed_at' => now()])->save();
                Notification::send(
                    $locked->wantedUsers()->wherePivot('status', WantStatus::Pending->value)->get(),
                    new RecruitmentClosed($locked),
                );
            }
        });

        $message = match ($status) {
            WantStatus::Approved => $user->name.' さんを承認しました。',
            WantStatus::Declined => $user->name.' さんを見送りにしました。',
            WantStatus::Pending => $user->name.' さんを返事待ちに戻しました。',
        };

        return redirect()->route('recruitments.show', $recruitment)->with('success', $message);
    }

    /**
     * 返事（承認・見送り）の通知を消す
     */
    private function deleteReplyNotification(Recruitment $recruitment, User $user): void
    {
        $user->notifications()
            ->where('type', WantReplied::class)
            ->where('data->recruitment_id', $recruitment->id)
            ->delete();
    }

    /**
     * この募集の、新しいメッセージ・待ち合わせメモの通知を消す（Issue #35・#58）。部屋に入れなくなるため
     */
    private function deleteMessageNotification(Recruitment $recruitment, User $user): void
    {
        $user->notifications()
            ->whereIn('type', [NewMessage::class, MeetingNoteUpdated::class])
            ->where('data->recruitment_id', $recruitment->id)
            ->delete();
    }
}
