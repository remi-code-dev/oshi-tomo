<?php

namespace App\Enums;

/**
 * 通報の理由（Issue #16）
 * DB には英語の値（harassment など）で保存し、画面には label() の日本語を出す
 */
enum ReportCategory: string
{
    case Harassment = 'harassment';
    case Persistent = 'persistent';
    case Fake = 'fake';
    case Solicitation = 'solicitation';
    case MeetingTrouble = 'meeting_trouble';
    case Other = 'other';

    /**
     * 画面に出す日本語
     */
    public function label(): string
    {
        return match ($this) {
            self::Harassment => '嫌がらせ・暴言',
            self::Persistent => 'しつこい連絡',
            self::Fake => 'なりすまし・うその情報',
            self::Solicitation => '勧誘・宣伝',
            self::MeetingTrouble => '会ったときのトラブル',
            self::Other => 'その他',
        };
    }
}
