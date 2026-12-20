<?php

namespace App\Models;

use App\Enums\WantStatus;
use Database\Factories\RecruitmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property \Illuminate\Support\Carbon $event_at
 * @property \Illuminate\Support\Carbon|null $date_decided_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 */
class Recruitment extends Model
{
    /** @use HasFactory<RecruitmentFactory> */
    use HasFactory;

    /**
     * user_id は入れない（auth()->user()->recruitments()->create() で作り、フォームから書き換えられないようにする）
     *
     * @var list<string>
     */
    protected $fillable = [
        'work_id',
        'category_id',
        'prefecture_id',
        'title',
        'oshi_character',
        'allow_same_oshi',
        'event_at',
        'capacity',
        'description',
        'image_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_at' => 'datetime',
            'date_decided_at' => 'datetime',
            'closed_at' => 'datetime',
            'allow_same_oshi' => 'boolean',
        ];
    }

    /**
     * 締め切りかどうか（Issue #34）
     * 締め切った（日程が決まった・手動で締め切った）募集と、日時が過ぎた募集は、締め切りとして扱う
     */
    public function isClosed(): bool
    {
        return $this->closed_at !== null || $this->event_at->isPast();
    }

    /**
     * 募集した人
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Prefecture, $this>
     */
    public function prefecture(): BelongsTo
    {
        return $this->belongsTo(Prefecture::class);
    }

    /**
     * 候補の日時（Issue #33）。早い順
     *
     * @return HasMany<CandidateDate, $this>
     */
    public function candidateDates(): HasMany
    {
        return $this->hasMany(CandidateDate::class)->orderBy('starts_at');
    }

    /**
     * この募集の部屋のメッセージ（Issue #35）。古い順
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * 最後のメッセージ（Issue #35）。メッセージの一覧に出す
     *
     * @return HasOne<Message, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * 「行きたい！」を押した人（中間テーブル recruitment_user）
     *
     * @return BelongsToMany<User, $this>
     */
    public function wantedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('status')->withTimestamps();
    }

    /**
     * 日程が決まっていて、まだその日時が過ぎていないか（会う前の注意を出す間。Issue #36）
     */
    public function isDateFixedAndUpcoming(): bool
    {
        return $this->date_decided_at !== null && $this->event_at->isFuture();
    }

    /**
     * 承認された人（一緒に行く人）
     *
     * @return BelongsToMany<User, $this>
     */
    public function approvedUsers(): BelongsToMany
    {
        return $this->wantedUsers()->wherePivot('status', WantStatus::Approved->value);
    }

    /**
     * $user がブロックした人が、一緒に行く人の中にいるか（Issue #16）
     */
    public function hasMemberBlockedBy(User $user): bool
    {
        return $this->approvedUsers()->whereIn('users.id', $user->blockedUsers()->pluck('users.id'))->exists();
    }
}
