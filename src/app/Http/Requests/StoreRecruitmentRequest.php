<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:5120'], // 5MB まで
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
            'description' => '説明',
            'image' => '写真',
        ];
    }
}
