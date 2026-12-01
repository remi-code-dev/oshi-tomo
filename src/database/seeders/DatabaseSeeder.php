<?php

namespace Database\Seeders;

use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * 開発環境用（php artisan migrate:fresh --seed）
     * 本番では、マスタの Seeder だけを --class を付けて実行する
     */
    public function run(): void
    {
        // マスタ（募集より先に入れる）
        $this->call([
            CategorySeeder::class,
            PrefectureSeeder::class,
            WorkSeeder::class,
        ]);

        // ログイン確認用のテストユーザー（パスワードは password）
        User::factory()->create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
        ]);

        // ほかのユーザー5人に、募集を6件ずつ（一覧のページネーションを確認するため）
        User::factory(5)
            ->has(Recruitment::factory()->count(6))
            ->create();
    }
}
