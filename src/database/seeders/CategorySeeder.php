<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * カテゴリ（募集・投稿で共通）。本番でも実行する
     */
    public function run(): void
    {
        $names = [
            'コラボカフェ',
            '写真撮影',
            'ライブ・イベント',
            'グッズ',
            'その他',
        ];

        foreach ($names as $name) {
            // 何回実行しても同じデータが2つ入らないように updateOrCreate を使う
            Category::updateOrCreate(['name' => $name]);
        }
    }
}
