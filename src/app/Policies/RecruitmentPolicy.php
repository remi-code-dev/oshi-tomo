<?php

namespace App\Policies;

use App\Enums\WantStatus;
use App\Models\Recruitment;
use App\Models\User;

/**
 * 募集の権限（使わないメソッドは false のまま残さず、必要なものだけ書く）
 */
class RecruitmentPolicy
{
    /**
     * 編集できるのは、自分の募集だけ
     */
    public function update(User $user, Recruitment $recruitment): bool
    {
        return $user->id === $recruitment->user_id;
    }

    /**
     * 削除できるのは、自分の募集だけ
     */
    public function delete(User $user, Recruitment $recruitment): bool
    {
        return $user->id === $recruitment->user_id;
    }

    /**
     * 「行きたい！」を押せるのは、自分以外の募集だけ
     * 募集の条件（性別・年齢）に合わない人は押せない。ただし、すでに押している人は取り消せるように通す（Issue #37）
     */
    public function want(User $user, Recruitment $recruitment): bool
    {
        // 締め切った募集は、押すことも取り消すこともできない（Issue #34）
        // ブロックした人・された人の募集には押せない（Issue #16）
        return $user->id !== $recruitment->user_id
            && ! $recruitment->isClosed()
            && ! $user->hasBlockWith($recruitment->user)
            && ($recruitment->matchesConditions($user) || $recruitment->wantedUsers()->whereKey($user->id)->exists())
            && $recruitment->isVisibleTo($user); // 見られない「友達だけ」の募集には押せない（Issue #15）
    }

    /**
     * 「行きたいかも」で保存できるのは、自分以外の募集だけ（Issue #38）
     * 締め切った募集でも保存・取り消しできる。ブロック関係の人の募集はそもそも開けない（404）が、念のため弾く
     */
    public function bookmark(User $user, Recruitment $recruitment): bool
    {
        return $user->id !== $recruitment->user_id
            && ! $user->hasBlockWith($recruitment->user)
            && $recruitment->isVisibleTo($user); // 見られない「友達だけ」の募集は保存できない（Issue #15）
    }

    /**
     * 候補の日時に 〇× を付けられるのは、「行きたい！」を押していて、見送りになっていない人だけ（Issue #33）
     * 日程が決まったあとは付けられない
     */
    public function answerDates(User $user, Recruitment $recruitment): bool
    {
        // 日程が決まった・締め切った募集には付けられない（Issue #34）
        if ($recruitment->date_decided_at !== null || $recruitment->isClosed()) {
            return false;
        }

        return $recruitment->wantedUsers()
            ->whereKey($user->id)
            ->wherePivot('status', '!=', WantStatus::Declined->value)
            ->exists();
    }

    /**
     * 一緒に行く人を選べるのは、募集した本人だけ
     */
    public function selectMember(User $user, Recruitment $recruitment): bool
    {
        return $user->id === $recruitment->user_id;
    }

    /**
     * 承認・見送りを変えられるのは、募集した本人で、締め切っていない募集だけ（Issue #34）
     * 日程を決めたあとに人が変わると、「承認した人全員が〇」が崩れるため
     */
    public function changeMember(User $user, Recruitment $recruitment): bool
    {
        return $user->id === $recruitment->user_id && ! $recruitment->isClosed();
    }

    /**
     * 手動で締め切れるのは、募集した本人で、まだ締め切っていない募集だけ（Issue #34）
     */
    public function close(User $user, Recruitment $recruitment): bool
    {
        return $user->id === $recruitment->user_id && ! $recruitment->isClosed();
    }

    /**
     * もう一度募集できるのは、募集した本人で、締め切っていて、日時が過ぎていなくて、
     * 承認した人が募集人数より少ない（空きがある）募集だけ（Issue #46）
     */
    public function reopen(User $user, Recruitment $recruitment): bool
    {
        return $user->id === $recruitment->user_id
            && $recruitment->closed_at !== null
            && ! $recruitment->event_at->isPast()
            && $recruitment->approvedUsers()->count() < $recruitment->capacity;
    }

    /**
     * メッセージの部屋を見る・送ることができるのは、募集した本人と、承認された人だけ（Issue #35）
     * 締め切ったあとや日時が過ぎたあとも使える（待ち合わせの連絡やお礼のため）
     */
    public function message(User $user, Recruitment $recruitment): bool
    {
        if ($user->id === $recruitment->user_id) {
            return true;
        }

        return $recruitment->approvedUsers()->whereKey($user->id)->exists();
    }

    /**
     * 参加をやめられるのは、承認された人だけ（Issue #16）。急に行けなくなることもあるので、締め切ったあとでもやめられる
     */
    public function leave(User $user, Recruitment $recruitment): bool
    {
        return $recruitment->approvedUsers()->whereKey($user->id)->exists();
    }
}
