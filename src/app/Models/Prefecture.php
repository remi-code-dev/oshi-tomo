<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prefecture extends Model
{
    /**
     * id には JIS の都道府県コードを入れるため、自動採番にしない
     */
    public $incrementing = false;

    /**
     * prefectures テーブルには created_at・updated_at がない
     */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'name',
    ];

    /**
     * この都道府県の募集
     *
     * @return HasMany<Recruitment, $this>
     */
    public function recruitments(): HasMany
    {
        return $this->hasMany(Recruitment::class);
    }
}
