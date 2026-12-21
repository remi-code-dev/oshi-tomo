<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * フォローされたことを知らせる（Issue #15）。フォローを返すと「友達」になれる
 * フォローするたびに送る。外しても消さない（何度も送ってくる人は、ブロックで止められる）
 */
class UserFollowed extends Notification
{
    public function __construct(
        private readonly User $follower, // フォローした人
    ) {
    }

    /**
     * 送り方。メールは送らず、notifications テーブルに保存するだけ
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * data カラムに保存する中身
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'user_id' => $this->follower->id,
            'user_name' => $this->follower->name,
        ];
    }
}
