<?php

namespace App\Models;

use Database\Factories\CandidateDateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 募集の候補の日時（Issue #33）
 *
 * @property \Illuminate\Support\Carbon $starts_at
 */
class CandidateDate extends Model
{
    /** @use HasFactory<CandidateDateFactory> */
    use HasFactory;

    /**
     * recruitment_id は入れない（$recruitment->candidateDates()->create() で作る）
     *
     * @var list<string>
     */
    protected $fillable = [
        'starts_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
        ];
    }

    /**
     * どの募集の候補か
     *
     * @return BelongsTo<Recruitment, $this>
     */
    public function recruitment(): BelongsTo
    {
        return $this->belongsTo(Recruitment::class);
    }

    /**
     * 〇×を付けた人（中間テーブル candidate_date_user。pivot の is_available が true なら〇）
     *
     * @return BelongsToMany<User, $this>
     */
    public function answeredUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_available')->withTimestamps();
    }
}
