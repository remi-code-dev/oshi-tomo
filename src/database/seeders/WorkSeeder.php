<?php

namespace Database\Seeders;

use App\Models\Work;
use Illuminate\Database\Seeder;

class WorkSeeder extends Seeder
{
    /**
     * 作品の初期データ（Week 21 で決定）。本番でも実行する
     * 作品を追加するときは、「その他」の前に書き足して実行する
     */
    public function run(): void
    {
        $names = [
            // アニメ・漫画
            '呪術廻戦',
            '鬼滅の刃',
            'ONE PIECE',
            '名探偵コナン',
            'ハイキュー!!',
            'ブルーロック',
            '【推しの子】',
            'SPY×FAMILY',
            '葬送のフリーレン',
            '文豪ストレイドッグス',
            // ゲーム
            'あんさんぶるスターズ！！',
            'ツイステッドワンダーランド',
            'プロジェクトセカイ',
            '刀剣乱舞',
            'ヒプノシスマイク',
            // キャラクター
            'ちいかわ',
            'サンリオキャラクターズ',
            'すみっコぐらし',
            // VTuber
            'にじさんじ',
            'ホロライブ',
            // 一覧にない作品が推しの人用（選択肢では最後に表示する）
            'その他',
        ];

        foreach ($names as $name) {
            Work::updateOrCreate(['name' => $name]);
        }
    }
}
