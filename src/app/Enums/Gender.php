<?php

namespace App\Enums;

/**
 * 性別（プロフィール・Issue #10）
 * DB には英語の値（female など）で保存し、画面には label() の日本語を出す
 */
enum Gender: string
{
    case Female = 'female';
    case Male = 'male';
    case Other = 'other';
    case NoAnswer = 'no_answer';

    /**
     * 画面に出す日本語
     */
    public function label(): string
    {
        return match ($this) {
            self::Female => '女性',
            self::Male => '男性',
            self::Other => 'その他',
            self::NoAnswer => '答えない',
        };
    }
}
