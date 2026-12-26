<?php

namespace App\Http\Requests;

use App\Models\Recruitment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 待ち合わせメモを書く・直す（Issue #58）
 */
class UpdateMeetingNoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // メッセージの部屋に入れる人（募集した本人か、承認された人）なら誰でも書ける。それ以外は 403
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
        // どれも任意。全部空にして保存すると、メモを消す
        return [
            'meeting_at' => ['nullable', 'date'],
            'meeting_place' => ['nullable', 'string', 'max:100'],
            'meeting_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * エラーメッセージに出す項目名
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'meeting_at' => '待ち合わせの日時',
            'meeting_place' => '待ち合わせの場所',
            'meeting_note' => 'メモ',
        ];
    }
}
