<?php

namespace App\Notifications;

use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * 承認された人が参加をやめたことを、募集した人に知らせる（Issue #16）。理由は伝えない
 */
class MemberLeft extends Notification
{
    public function __construct(
        private readonly Recruitment $recruitment,
        private readonly User $user, // 参加をやめた人
        private readonly int $approvedCount, // やめたあとに残った、承認された人の数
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
            'user_id' => $this->user->id,
            'user_name' => $this->user->name,
            'approved_count' => $this->approvedCount,
            'capacity' => $this->recruitment->capacity,
        ];
    }
}
