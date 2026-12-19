<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 候補の日時への 〇×（Issue #33）
 * 送られてくる形：answers[候補の ID] = 1（〇）または 0（×）。答えていない候補は送られてこない
 */
class UpdateCandidateDateAnswersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 答えてよい人かどうかは、コントローラーの authorize()（RecruitmentPolicy）で確認する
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
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'boolean'],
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
            'answers' => '〇×',
            'answers.*' => '〇×',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answers.required' => '〇か×を、1つ以上選んでください。',
        ];
    }
}
