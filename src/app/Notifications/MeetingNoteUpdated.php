<?php

namespace App\Notifications;

use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * 待ち合わせメモが書かれた・直されたことを、直した人以外のメンバーに知らせる（Issue #58）
 * 誰でも直せるので、誰が直したかも出す。押すとメッセージの部屋を開く
 */
class MeetingNoteUpdated extends Notification
{
    public function __construct(
        private readonly Recruitment $recruitment,
        private readonly User $editor, // 直した人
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
            'user_id' => $this->editor->id,
            'user_name' => $this->editor->name,
        ];
    }
}
