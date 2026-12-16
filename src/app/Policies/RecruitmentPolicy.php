<?php

namespace App\Policies;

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
     * 一緒に行く人を選べるのは、募集した本人だけ
     */
    public function selectMember(User $user, Recruitment $recruitment): bool
    {
        return $user->id === $recruitment->user_id;
    }
}
