<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 日程を決める（Issue #33）
 */
class DecideDateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 募集した本人かどうかは、コントローラーの authorize()（RecruitmentPolicy）で確認する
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
            // この募集の候補かどうかは、コントローラーで確かめる（ほかの募集の候補なら 404）
            'candidate_date_id' => ['required', 'integer'],
        ];
    }
}
