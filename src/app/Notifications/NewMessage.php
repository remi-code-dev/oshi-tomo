<?php

namespace App\Notifications;

use App\Models\Recruitment;
use Illuminate\Notifications\Notification;

/**
 * 募集の部屋に新しいメッセージが来たことを知らせる（Issue #35）
 * 同じ部屋の、まだ読んでいない通知があるときは送らない（コントローラーで確かめる）
 */
class NewMessage extends Notification
{
    public function __construct(
        private readonly Recruitment $recruitment,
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
            'recruitment_id' => $this->recruitment->id,
            'recruitment_title' => $this->recruitment->title,
        ];
    }
}
