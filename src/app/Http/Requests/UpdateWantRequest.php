<?php

namespace App\Http\Requests;

use App\Enums\WantStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWantRequest extends FormRequest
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
            // 承認・見送り・返事待ち（取り消し）の3つだけ
            'status' => ['required', Rule::enum(WantStatus::class)],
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
            'status' => '返事',
        ];
    }
}
