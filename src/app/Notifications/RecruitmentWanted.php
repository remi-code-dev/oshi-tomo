<?php

namespace App\Notifications;

use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * 「行きたい！」が押されたことを、募集した人に知らせる（Issue #32）
 */
class RecruitmentWanted extends Notification
{
    /**
     * @param User $wantedUser 「行きたい！」を押した人
     */
    public function __construct(
        private readonly Recruitment $recruitment,
        private readonly User $wantedUser,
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
            'user_id' => $this->wantedUser->id,
            'user_name' => $this->wantedUser->name,
        ];
    }
}
