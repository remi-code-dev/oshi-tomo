<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\WantStatus;
use Database\Factories\RecruitmentFactory;
use Illuminate\Database\Eloquent\Builder;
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
 * @property Gender|null $target_gender
 * @property int|null $min_age
 * @property int|null $max_age
 * @property bool $friends_only
 * @property \Illuminate\Support\Carbon|null $meeting_at
 * @property string|null $meeting_place
 * @property string|null $meeting_note
 * @property \Illuminate\Support\Carbon|null $meeting_note_updated_at
 */
class Recruitment extends Model
{
    /** @use HasFactory<RecruitmentFactory> */
    use HasFactory;

    /** 待ち合わせメモの欄（Issue #58）。部屋のメンバーが書くので、募集の作成・編集のフォームからは入れない */
    public const MEETING_NOTE_FIELDS = ['meeting_at', 'meeting_place', 'meeting_note'];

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
        'target_gender',
        'min_age',
        'max_age',
        'friends_only',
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
            'target_gender' => Gender::class, // 募集の条件（Issue #37）
            'friends_only' => 'boolean', // 公開範囲（Issue #15）
            'meeting_at' => 'datetime', // 待ち合わせメモ（Issue #58）
            'meeting_note_updated_at' => 'datetime',
        ];
    }

    /**
     * その人が、この募集を見られるか（公開範囲。Issue #15）
     * 「友達だけ」の募集は、募集した本人・今の友達・すでに「行きたい！」を押した人だけ見られる
     * （押したあとに友達でなくなっても、承認やメッセージが使えなくならないように）
     */
    public function isVisibleTo(?User $user): bool
    {
        if (! $this->friends_only) {
            return true;
        }

        return $user !== null
            && ($user->id === $this->user_id
                || $user->relationTo($this->user) === 'friend'
                || $this->wantedUsers()->whereKey($user->id)->exists());
    }

    /**
     * 見られる募集だけにする（一覧・プロフィール・行きたいかもで使う。Issue #15）
     * isVisibleTo() と同じ判定を SQL で書く。ほかのテーブルと JOIN しても困らないように、列名に recruitments. を付ける
     *
     * @param  Builder<Recruitment>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        $query->where(function (Builder $q) use ($user) {
            $q->where('recruitments.friends_only', false);

            if ($user !== null) {
                $q->orWhere('recruitments.user_id', $user->id)
                    ->orWhereIn('recruitments.user_id', $user->friendIds())
                    ->orWhereHas('wantedUsers', fn ($w) => $w->whereKey($user->id));
            }
        });
    }

    /**
     * その人が、募集の条件（性別・年齢）に合うか（Issue #37）
     * 条件がない項目は、誰でも合う。年齢は今日の時点で計算する
     * 性別の条件があるときは、「その他」「答えない」の人は合わない
     */
    public function matchesConditions(User $user): bool
    {
        if ($this->target_gender !== null && $user->gender !== $this->target_gender) {
            return false;
        }

        $age = $user->birthday->age;

        return ($this->min_age === null || $age >= $this->min_age)
            && ($this->max_age === null || $age <= $this->max_age);
    }

    /**
     * 画面に出す条件のラベル（Issue #37）。条件がなければ空の配列
     * 例：['女性のみ', '20〜29歳']
     *
     * @return list<string>
     */
    public function conditionLabels(): array
    {
        $labels = [];

        if ($this->target_gender !== null) {
            $labels[] = $this->target_gender->label().'のみ';
        }

        if ($this->min_age !== null && $this->max_age !== null) {
            $labels[] = $this->min_age.'〜'.$this->max_age.'歳';
        } elseif ($this->min_age !== null) {
            $labels[] = $this->min_age.'歳以上';
        } elseif ($this->max_age !== null) {
            $labels[] = $this->max_age.'歳以下';
        }

        return $labels;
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
     * 待ち合わせメモを最後に直した人（Issue #58）。退会したら null
     *
     * @return BelongsTo<User, $this>
     */
    public function meetingNoteEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'meeting_note_updated_by');
    }

    /**
     * 待ち合わせメモが1つでも書かれているか（Issue #58）
     */
    public function hasMeetingNote(): bool
    {
        return $this->meeting_at !== null
            || filled($this->meeting_place)
            || filled($this->meeting_note);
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
