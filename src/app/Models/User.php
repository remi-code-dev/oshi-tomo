<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Gender;
use App\Enums\WantStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
     * 自分の募集で、相手を「一緒に行く人」に承認しているか
     */
    public function hasApproved(User $other): bool
    {
        return $other->wantedRecruitments()
            ->where('recruitments.user_id', $this->id)
            ->wherePivot('status', WantStatus::Approved->value)
            ->exists();
    }
}
