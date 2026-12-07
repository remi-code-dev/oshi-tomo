<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\Work;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 募集一覧のキーワード検索（タイトル・推しキャラ・作品名）のテスト
 */
class RecruitmentSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        // 検索で見つかってほしい募集
        Recruitment::factory()->create([
            'title' => 'コラボカフェに行きたい',
            'oshi_character' => '五条悟',
            'work_id' => Work::where('name', '呪術廻戦')->value('id'),
            'event_at' => now()->addDays(3),
        ]);

        // どのキーワードにも一致しない募集（出てはいけない）
        Recruitment::factory()->create([
            'title' => 'ライブ後にお茶しませんか',
            'oshi_character' => '炭治郎',
            'work_id' => Work::where('name', '鬼滅の刃')->value('id'),
            'event_at' => now()->addDays(3),
        ]);
    }

    public function test_search_by_title(): void
    {
        $this->get(route('recruitments.index', ['keyword' => 'カフェ']))
            ->assertSee('コラボカフェに行きたい')
            ->assertDontSee('ライブ後にお茶しませんか');
    }

    public function test_search_by_oshi_character(): void
    {
        $this->get(route('recruitments.index', ['keyword' => '五条']))
            ->assertSee('コラボカフェに行きたい')
            ->assertDontSee('ライブ後にお茶しませんか');
    }

    public function test_search_by_work_name(): void
    {
        $this->get(route('recruitments.index', ['keyword' => '呪術']))
            ->assertSee('コラボカフェに行きたい')
            ->assertDontSee('ライブ後にお茶しませんか');
    }

    public function test_keyword_stays_in_search_box(): void
    {
        // 第2引数 false：HTML をエスケープせずに、そのままの文字列で探す
        $this->get(route('recruitments.index', ['keyword' => '五条']))
            ->assertSee('value="五条"', false);
    }

    public function test_message_is_shown_when_nothing_matches(): void
    {
        $this->get(route('recruitments.index', ['keyword' => 'あいうえお']))
            ->assertSee('「あいうえお」に一致する募集はありません。')
            ->assertSee('検索をクリア')
            ->assertDontSee('コラボカフェに行きたい');
    }

    public function test_past_recruitments_are_not_found_by_keyword(): void
    {
        // where(function) で囲んでいないと「過ぎた募集 OR 推しキャラ一致」になり、出てしまう
        Recruitment::factory()->create([
            'title' => '終わったイベント',
            'oshi_character' => '五条悟',
            'event_at' => now()->subDay(),
        ]);

        $this->get(route('recruitments.index', ['keyword' => '五条']))
            ->assertSee('コラボカフェに行きたい')
            ->assertDontSee('終わったイベント');
    }

    public function test_keyword_is_escaped(): void
    {
        // XSS 対策：入力した <script> がそのまま HTML に出ない
        $this->get(route('recruitments.index', ['keyword' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
