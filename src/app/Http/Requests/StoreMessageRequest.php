<?php

namespace App\Http\Requests;

use App\Models\Recruitment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * メッセージを送る（Issue #35）
 */
class StoreMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 募集した本人か、承認された人だけ（RecruitmentPolicy の message）。それ以外は 403
        /** @var Recruitment $recruitment */
        $recruitment = $this->route('recruitment');

        return $this->user()->can('message', $recruitment);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 前後の空白は自動で消えるので、空白だけのメッセージも「必須」で止まる
            'body' => ['required', 'string', 'max:1000'],
        ];
    }
}
