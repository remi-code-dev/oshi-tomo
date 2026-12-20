<?php

namespace App\Models;

use App\Enums\ReportCategory;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 通報（Issue #16）。運営者が DB を直接見て確認する
 */
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * だれが・だれを・どのメッセージを、は入れない（フォームから書き換えられないように、コントローラーで決める）
     *
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ReportCategory::class,
        ];
    }

    /**
     * 通報した人（退会したら null）
     *
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * 通報された人（退会したら null）
     *
     * @return BelongsTo<User, $this>
     */
    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id');
    }

    /**
     * 通報されたメッセージ（プロフィールからの通報や、メッセージが消えたときは null）
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
