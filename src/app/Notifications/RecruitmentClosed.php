<?php

namespace App\Notifications;

use App\Models\Recruitment;
use Illuminate\Notifications\Notification;

/**
 * 募集が締め切られたことを、「行きたい！」を押していた人に知らせる（Issue #34）
 */
class RecruitmentClosed extends Notification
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
