<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMeetingNoteRequest;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\MeetingNoteUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

/**
 * 待ち合わせメモ（Issue #58）。メッセージの部屋の一番上に出す
 * 部屋のメンバーなら誰でも書けるので、最後に直した人と日時を残す
 */
class MeetingNoteController extends Controller
{
    /**
     * 書く・直す。全部空にして保存すると、メモを消す
     * 締め切ったあとでも直せる（当日までに場所が変わることもあるため）
     */
    public function update(UpdateMeetingNoteRequest $request, Recruitment $recruitment): RedirectResponse
    {
        // 待ち合わせメモの欄は $fillable に入れていない（募集の作成・編集では変えられないように）ので、forceFill で入れる
        $recruitment->forceFill($request->validated());

        // 何も変えずに保存したときは、更新した人・日時を変えない
        if (! $recruitment->isDirty(Recruitment::MEETING_NOTE_FIELDS)) {
            return redirect()->route('recruitments.messages.show', $recruitment);
        }

        $isCleared = ! $recruitment->hasMeetingNote();
        $recruitment->forceFill([
            'meeting_note_updated_at' => $isCleared ? null : now(),
            'meeting_note_updated_by' => $isCleared ? null : $request->user()->id,
        ])->save();

        if (! $isCleared) {
            $this->notifyMembers($recruitment, $request->user());
        }

        return redirect()->route('recruitments.messages.show', $recruitment)
            ->with('success', $isCleared ? '待ち合わせメモを消しました' : '待ち合わせメモを保存しました');
    }

    /**
     * 直した人以外のメンバー（募集した人と、承認された人）に知らせる。消したときは送らない
     * この部屋のメモの通知をまだ見ていない人には送らない（通知が何件もたまらないように）
     * 直した人をブロックしている人にも送る（集合場所の変更に気づけないと危ないため。メッセージの通知と同じ）
     */
    private function notifyMembers(Recruitment $recruitment, User $editor): void
    {
        $receivers = $recruitment->approvedUsers()->get()
            ->prepend($recruitment->user)
            ->reject(fn (User $user) => $user->id === $editor->id)
            ->reject(function (User $user) use ($recruitment) {
                return $user->unreadNotifications()
                    ->where('type', MeetingNoteUpdated::class)
                    ->where('data->recruitment_id', $recruitment->id)
                    ->exists();
            });

        Notification::send($receivers, new MeetingNoteUpdated($recruitment, $editor));
    }
}
