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
     */
    public function want(User $user, Recruitment $recruitment): bool
    {
        return $user->id !== $recruitment->user_id;
    }

    /**
     * 候補の日時に 〇× を付けられるのは、「行きたい！」を押していて、見送りになっていない人だけ（Issue #33）
     * 日程が決まったあとは付けられない
     */
    public function answerDates(User $user, Recruitment $recruitment): bool
    {
        if ($recruitment->date_decided_at !== null) {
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
}
