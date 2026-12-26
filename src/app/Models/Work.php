<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Work extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * この作品の募集
     *
     * @return HasMany<Recruitment, $this>
     */
    public function recruitments(): HasMany
    {
        return $this->hasMany(Recruitment::class);
    }

    /**
     * この作品を推しに登録した人（Issue #12）
     * pivot の notify は、この作品に新しい募集が来たら知らせるか（Issue #57）
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('notify')->withTimestamps();
    }

    /**
     * 選ぶときの並び順。「その他」は一番下、ほかは登録順
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Work>
     */
    public static function forSelect(): \Illuminate\Database\Eloquent\Collection
    {
        return self::orderByRaw("name = 'その他'")->orderBy('id')->get();
    }
}
