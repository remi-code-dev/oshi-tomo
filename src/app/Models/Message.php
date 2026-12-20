<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 募集ごとのメッセージ（Issue #35）
 */
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    /** 自分がブロックした人のメッセージの、本文の代わりに出す文（Issue #16） */
    public const HIDDEN_BODY = 'ブロックした人のメッセージです';

    /**
     * recruitment_id と user_id は入れない（フォームから書き換えられないように、コントローラーで決める）
     *
     * @var list<string>
     */
    protected $fillable = [
        'body',
    ];

    /**
     * どの募集の部屋のメッセージか
     *
     * @return BelongsTo<Recruitment, $this>
     */
    public function recruitment(): BelongsTo
    {
        return $this->belongsTo(Recruitment::class);
    }

    /**
     * 送った人
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
