<?php

namespace App\Notifications;

use App\Models\Work;
use Illuminate\Notifications\Notification;

/**
 * 推しの作品に新しい募集が来たことを知らせる（Issue #57）
 * 🔔 を付けた作品だけ。押すと、その作品で絞り込んだ募集の一覧を開く
 * 募集ではなく作品の通知なので、募集が消えても通知は残る
 */
class NewWorkRecruitment extends Notification
{
    public function __construct(
        private readonly Work $work,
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
            'work_id' => $this->work->id,
            'work_name' => $this->work->name,
        ];
    }
}
