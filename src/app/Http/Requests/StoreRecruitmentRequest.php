<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Support\PhotoStorage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecruitmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 生成直後は false（false のままだと送信時に必ず 403 になる）
        // ログインしているかどうかは、ルートの auth ミドルウェアで確認する
        return true;
    }

    /**
     * 公開範囲（Issue #15）は、送られてこなければ「全員」（false）にする
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['friends_only' => $this->boolean('friends_only')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:50'],
            // 選択肢を書き換えて、ない ID を送られても弾けるように exists で確かめる
            'work_id' => ['required', 'exists:works,id'],
            'oshi_character' => ['nullable', 'string', 'max:50'],
            'allow_same_oshi' => ['required', 'boolean'],
            'category_id' => ['required', 'exists:categories,id'],
            // 候補の日時は 1〜5個（Issue #33）。どれも今より後で、同じ日時は2回入れられない
            // 今日の過ぎた時刻も弾くため、today ではなく now を使う
            'candidate_dates' => ['required', 'array', 'min:1', 'max:5'],
            'candidate_dates.*' => ['required', 'date', 'after:now', 'distinct'],
            'prefecture_id' => ['required', 'exists:prefectures,id'],
            'capacity' => ['required', 'integer', 'between:1,10'],
            // 募集の条件（Issue #37）。空なら「指定なし」
            // 性別は女性か男性だけ（「その他」「答えない」を条件にはできない）
            'target_gender' => ['nullable', Rule::enum(Gender::class)->only([Gender::Female, Gender::Male])],
            // 年齢は登録できる18歳から。上限は、下限があるときだけ下限以上か確かめる
            'min_age' => ['nullable', 'integer', 'between:18,99'],
            'max_age' => ['nullable', 'integer', 'between:18,99', Rule::when($this->filled('min_age'), 'gte:min_age')],
            // 公開範囲（Issue #15）。true なら「友達だけ」
            'friends_only' => ['boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
            // 5MB まで。描き直せる JPEG・PNG・WebP だけ（Issue #59）
            'image' => ['nullable', 'image', 'mimes:'.implode(',', PhotoStorage::MIMES), 'max:5120'],
        ];
    }

    /**
     * エラーメッセージに表示する項目名
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'タイトル',
            'work_id' => '作品',
            'oshi_character' => '推しキャラ',
            'allow_same_oshi' => '同担',
            'category_id' => 'カテゴリ',
            'candidate_dates' => '候補の日時',
            'candidate_dates.*' => '候補の日時',
            'prefecture_id' => 'エリア',
            'capacity' => '募集人数',
            'target_gender' => '性別の条件',
            'min_age' => '年齢の下限',
            'max_age' => '年齢の上限',
            'friends_only' => '公開範囲',
            'description' => '説明',
            'image' => '写真',
        ];
    }
}
