<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /** 推しの作品を登録できる数（Issue #12） */
    public const MAX_WORKS = 5;

    /**
     * バリデーションの前に、入力を整える
     */
    protected function prepareForValidation(): void
    {
        // X のユーザー名は、先頭に @ を付けて入れても大丈夫なように取り除く
        $x = trim((string) $this->input('x_username'));
        $this->merge([
            'x_username' => $x === '' ? null : ltrim($x, '@'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // プロフィール（Issue #10）
            'oshi_character' => ['nullable', 'string', 'max:50'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'gender' => ['required', Rule::enum(Gender::class)], // 4つ（女性・男性・その他・答えない）のどれか
            // X の決まり：半角英数字と _ で15文字まで
            'x_username' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z0-9_]+$/'],
            // 推しの作品（Issue #12）。一覧から5つまで。全部選ぶと「推し」の意味が薄れるため
            'works' => ['nullable', 'array', 'max:'.self::MAX_WORKS],
            'works.*' => ['integer', 'distinct', 'exists:works,id'],
            // 新しい募集を知らせる作品（Issue #57）。選んだ推しの作品に入っていないものは、コントローラーで無視する
            'notify_works' => ['nullable', 'array'],
            'notify_works.*' => ['integer', 'distinct'],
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
            'oshi_character' => '推しキャラ',
            'bio' => '自己紹介',
            'gender' => '性別',
            'x_username' => 'X のユーザー名',
            'works' => '推しの作品',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'x_username.regex' => 'X のユーザー名は、半角英数字と _（アンダーバー）で入力してください。',
            'works.max' => '推しの作品は、:max つまで選べます。',
        ];
    }
}
