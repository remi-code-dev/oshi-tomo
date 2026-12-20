<?php

namespace App\Http\Requests;

use App\Enums\ReportCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 通報を送る（Issue #16）
 */
class StoreReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 自分自身でないかは、コントローラーの authorize()（UserPolicy）で確認する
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
            'category' => ['required', Rule::enum(ReportCategory::class)],
            // 「その他」だけでは何があったか分からないので、くわしい内容を必須にする
            'reason' => ['nullable', 'required_if:category,'.ReportCategory::Other->value, 'string', 'max:1000'],
            // だれのどのメッセージか（見てよいものか）は、コントローラーで確かめる
            'message_id' => ['nullable', 'integer'],
            'block' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => '理由を選んでください。',
            'reason.required_if' => '「その他」のときは、くわしい内容を書いてください。',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category' => '理由',
            'reason' => 'くわしい内容',
        ];
    }
}
