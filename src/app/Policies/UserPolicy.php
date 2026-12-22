<?php

namespace App\Policies;

use App\Models\User;

/**
 * プロフィールの権限
 */
class UserPolicy
{
    /**
     * X を見られるのは、本人と、一緒に行く人（承認した人・承認された人）だけ（Issue #11）
     * ログインしていない人は、Laravel が自動で false にする
     */
    public function viewX(User $viewer, User $user): bool
    {
        return $viewer->id === $user->id
            || $viewer->hasApproved($user)
            || $user->hasApproved($viewer);
    }

    /**
     * ブロックできるのは、自分以外の人だけ（Issue #16）
     */
    public function block(User $blocker, User $user): bool
    {
        return $blocker->id !== $user->id;
    }

    /**
     * フォローできるのは、自分以外で、ブロック関係のない人だけ（Issue #15）
     * すでにフォローしている人を外すときも、ここを通る
     */
    public function follow(User $follower, User $user): bool
    {
        return $follower->id !== $user->id
            && ! $follower->hasBlockWith($user);
    }

    /**
     * 通報できるのは、自分以外の人だけ（Issue #16）
     */
    public function report(User $reporter, User $user): bool
    {
        return $reporter->id !== $user->id;
    }
}
