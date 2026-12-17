<?php

namespace App\Notifications;

use App\Enums\WantStatus;
use App\Models\Recruitment;
use Illuminate\Notifications\Notification;

/**
 * 「行きたい！」への返事（承認・見送り）を、押した人に知らせる（Issue #32）
 */
class WantReplied extends Notification
{
    public function __construct(
        private readonly Recruitment $recruitment,
        private readonly WantStatus $status,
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
            'status' => $this->status->value,
        ];
    }
}
