<?php

namespace App\Enums;

/**
 * 「行きたい！」への返事（一緒に行く人を選ぶ・Issue #11）
 * DB（recruitment_user.status）には英語の値で保存し、画面には label() の日本語を出す
 */
enum WantStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';

    /**
     * 画面に出す日本語
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => '返事待ち',
            self::Approved => '承認',
            self::Declined => '見送り',
        };
    }
}
