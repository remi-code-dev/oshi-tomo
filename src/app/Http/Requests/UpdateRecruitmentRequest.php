<?php

namespace App\Http\Requests;

use App\Models\Recruitment;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 募集の更新
 * ルール・項目名・authorize() は作成のときと同じなので、StoreRecruitmentRequest を引き継ぐ
 * （同じルールを2か所に書くと、片方だけ直し忘れることがあるため）
 * 「自分の募集か」は、コントローラーで Policy を使って確かめる
 */
class UpdateRecruitmentRequest extends StoreRecruitmentRequest
{
    /**
     * 日程が決まったあとは、候補の日時を受け取らない（日時は変えられない。Issue #33）
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        /** @var Recruitment $recruitment */
        $recruitment = $this->route('recruitment');
        if ($recruitment->date_decided_at !== null) {
            unset($rules['candidate_dates'], $rules['candidate_dates.*']);
        }

        return $rules;
    }
}
