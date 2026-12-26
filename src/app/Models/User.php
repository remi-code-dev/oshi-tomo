<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Gender;
use App\Enums\WantStatus;
use App\Notifications\RecruitmentWanted;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @property Gender $gender
 * @property \Illuminate\Support\Carbon $birthday
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    /**
     * 作った直後（DB から読み直す前）の初期値。DB の初期値（no_answer）と合わせる
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'gender' => 'no_answer',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'birthday',
        'oshi_character',
        'bio',
        'gender',
        'x_username',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        // 生年月日は他のユーザーに表示しない（Issue #3 の受け入れ条件）
        'birthday',
        // X は一緒に行く人に選ばれた人にだけ見せる（Issue #10・#11）。JSON などに勝手に出ないようにする
        'x_username',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birthday' => 'date',
            'gender' => Gender::class, // DB の 'female' などを Gender::Female などに変える
        ];
    }

    /**
     * X のプロフィールの URL（登録していなければ null）
     * 保存するのはユーザー名だけにして、URL はここで組み立てる（ほかのサイトへのリンクを置かれないように）
     */
    public function xUrl(): ?string
    {
        return $this->x_username ? 'https://x.com/'.$this->x_username : null;
    }

    /**
     * 自分の募集
     *
     * @return HasMany<Recruitment, $this>
     */
    public function recruitments(): HasMany
    {
        return $this->hasMany(Recruitment::class);
    }

    /**
     * 「行きたい！」を押した募集（中間テーブル recruitment_user）
     *
     * @return BelongsToMany<Recruitment, $this>
     */
    public function wantedRecruitments(): BelongsToMany
    {
        return $this->belongsToMany(Recruitment::class)->withPivot('status')->withTimestamps();
    }

    /**
     * 「行きたいかも」で保存した募集（Issue #38）。保存した日時で並べられるように、タイムスタンプも持つ
     *
     * @return BelongsToMany<Recruitment, $this>
     */
    public function bookmarkedRecruitments(): BelongsToMany
    {
        return $this->belongsToMany(Recruitment::class, 'bookmarks')->withTimestamps();
    }

    /**
     * プロフィールの推し作品（Issue #12。中間テーブル user_work）
     * pivot の notify は、その作品に新しい募集が来たら知らせるか（Issue #57）
     *
     * @return BelongsToMany<Work, $this>
     */
    public function works(): BelongsToMany
    {
        return $this->belongsToMany(Work::class)->withPivot('notify')->withTimestamps();
    }

    /**
     * 自分の募集で、相手を「一緒に行く人」に承認しているか
     */
    public function hasApproved(User $other): bool
    {
        return $other->wantedRecruitments()
            ->where('recruitments.user_id', $this->id)
            ->wherePivot('status', WantStatus::Approved->value)
            ->exists();
    }

    /**
     * 募集から抜ける。「行きたい！」・承認・〇×・通知をまとめて消す（ブロックと「参加をやめる」で使う。Issue #16）
     *
     * @param array<int, int> $recruitmentIds
     */
    public function leaveRecruitments(array $recruitmentIds): void
    {
        // 「行きたい！」と承認
        $this->wantedRecruitments()->detach($recruitmentIds);

        // 候補の日時への 〇×
        DB::table('candidate_date_user')
            ->where('user_id', $this->id)
            ->whereIn('candidate_date_id', DB::table('candidate_dates')->select('id')->whereIn('recruitment_id', $recruitmentIds))
            ->delete();

        // 自分に届いた、その募集の通知（押すとエラーになるのを防ぐ）
        $this->notifications()->whereIn('data->recruitment_id', $recruitmentIds)->delete();

        // 募集した人に届いた、「〇〇さんが『行きたい！』を押しました」の通知
        DatabaseNotification::where('type', RecruitmentWanted::class)
            ->where('data->user_id', $this->id)
            ->whereIn('data->recruitment_id', $recruitmentIds)
            ->delete();
    }

    /**
     * ほかの人の募集で、2人とも承認されているものがあるか（これからのおでかけだけ。Issue #16）
     */
    public function sharesUpcomingRecruitmentWith(User $other): bool
    {
        return Recruitment::where('event_at', '>=', now())
            ->whereHas('approvedUsers', fn ($query) => $query->whereKey($this->id))
            ->whereHas('approvedUsers', fn ($query) => $query->whereKey($other->id))
            ->exists();
    }

    /**
     * 自分がブロックした人（中間テーブル blocks。Issue #16）
     *
     * @return BelongsToMany<User, $this>
     */
    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    /**
     * 相手をブロックして、お互いの募集でのつながり（「行きたい！」・承認・〇×・通知）も消す
     */
    public function block(User $other): void
    {
        // 全部成功するか、全部やめるか（ブロックしたのに承認が残る、とならないように）
        DB::transaction(function () use ($other) {
            $this->blockedUsers()->syncWithoutDetaching([$other->id]); // もうブロックしていれば何もしない

            // お互いに、相手のすべての募集から抜ける（締め切った募集も）
            $this->leaveRecruitments($other->recruitments()->pluck('id')->all());
            $other->leaveRecruitments($this->recruitments()->pluck('id')->all());

            // お互いのフォローも外す（Issue #15）
            $this->following()->detach($other->id);
            $other->following()->detach($this->id);
        });
    }

    /**
     * 自分がフォローしている人（Issue #15）
     *
     * @return BelongsToMany<User, $this>
     */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id')->withTimestamps();
    }

    /**
     * 自分をフォローしている人（Issue #15）
     *
     * @return BelongsToMany<User, $this>
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')->withTimestamps();
    }

    /**
     * 友達（お互いにフォローしている人）の ID（Issue #15）
     *
     * @return Collection<int, int>
     */
    public function friendIds(): Collection
    {
        return DB::table('follows as mine')
            ->join('follows as theirs', function ($join) {
                $join->on('theirs.follower_id', '=', 'mine.followed_id')
                    ->on('theirs.followed_id', '=', 'mine.follower_id');
            })
            ->where('mine.follower_id', $this->id)
            ->pluck('mine.followed_id')
            ->map(fn ($id) => (int) $id);
    }

    /**
     * 相手との関係（Issue #15）。「友達」は保存せず、2方向のフォローで判定する
     * friend：お互いにフォロー／following：自分だけ／followed：相手だけ／none：関係なし
     */
    public function relationTo(User $other): string
    {
        $iFollow = $this->following()->whereKey($other->id)->exists();
        $theyFollow = $other->following()->whereKey($this->id)->exists();

        return match (true) {
            $iFollow && $theyFollow => 'friend',
            $iFollow => 'following',
            $theyFollow => 'followed',
            default => 'none',
        };
    }

    /**
     * 相手とのブロックがあるか（自分がブロックした・相手にブロックされた、のどちらでも true）
     */
    public function hasBlockWith(User $other): bool
    {
        return $this->blockRelatedUserIds()->contains($other->id);
    }

    /**
     * ブロックでつながらない人の ID（自分がブロックした人と、自分をブロックした人）
     *
     * @return Collection<int, int>
     */
    public function blockRelatedUserIds(): Collection
    {
        $blocked = DB::table('blocks')->where('blocker_id', $this->id)->pluck('blocked_id');
        $blockedBy = DB::table('blocks')->where('blocked_id', $this->id)->pluck('blocker_id');

        return $blocked->merge($blockedBy)->map(fn ($id) => (int) $id)->unique()->values();
    }
}
