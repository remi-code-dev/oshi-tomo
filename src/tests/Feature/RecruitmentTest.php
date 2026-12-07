<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 募集の CRUD と Policy（自分の募集だけ編集・削除できる）のテスト
 */
class RecruitmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory は作品・カテゴリ・エリアのマスタから選ぶので、マスタだけを入れる
        // （DatabaseSeeder だとダミーの募集30件も入り、件数がずれるため使わない）
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    /**
     * 作成・更新で送る正しい入力（テストごとに一部だけ上書きして使う）
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'コラボカフェに一緒に行きませんか',
            'work_id' => Work::first()->id,
            'oshi_character' => 'ゾロ',
            'allow_same_oshi' => '1',
            'category_id' => Category::first()->id,
            'event_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'prefecture_id' => Prefecture::first()->id,
            'capacity' => 2,
            'description' => '一緒に楽しめる方を探しています',
        ], $overrides);
    }

    // ---------- 一覧・詳細（ログイン不要） ----------

    public function test_guest_can_view_index_and_show(): void
    {
        $recruitment = Recruitment::factory()->create(['title' => 'ライブ後にお茶しませんか']);

        $this->get(route('recruitments.index'))
            ->assertOk()
            ->assertSee('ライブ後にお茶しませんか');

        $this->get(route('recruitments.show', $recruitment))
            ->assertOk()
            ->assertSee('ライブ後にお茶しませんか');
    }

    public function test_past_recruitments_are_not_listed(): void
    {
        Recruitment::factory()->create(['title' => 'これからの募集', 'event_at' => now()->addDay()]);
        Recruitment::factory()->create(['title' => '終わった募集', 'event_at' => now()->subDay()]);

        $this->get(route('recruitments.index'))
            ->assertSee('これからの募集')
            ->assertDontSee('終わった募集');
    }

    // ---------- 作成 ----------

    public function test_guest_is_redirected_to_login_from_create(): void
    {
        $this->get(route('recruitments.create'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_create_recruitment_with_image(): void
    {
        Storage::fake('public'); // 本物の storage には保存しない
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('recruitments.store'), $this->validData([
            'image' => UploadedFile::fake()->image('photo.jpg'),
        ]));

        $recruitment = Recruitment::first();
        $response->assertRedirect(route('recruitments.show', $recruitment));

        // ログインしている人の募集として保存される
        $this->assertSame($user->id, $recruitment->user_id);
        $this->assertSame('コラボカフェに一緒に行きませんか', $recruitment->title);

        // 写真が保存され、そのパスが image_path に入る
        $this->assertNotNull($recruitment->image_path);
        Storage::disk('public')->assertExists($recruitment->image_path);
    }

    public function test_title_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('recruitments.store'), $this->validData(['title' => '']))
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('recruitments', 0);
    }

    // ---------- 更新・削除（自分の募集） ----------

    public function test_owner_can_update_recruitment(): void
    {
        $recruitment = Recruitment::factory()->create();

        $this->actingAs($recruitment->user)
            ->put(route('recruitments.update', $recruitment), $this->validData(['title' => '更新したタイトル']))
            ->assertRedirect(route('recruitments.show', $recruitment));

        $this->assertSame('更新したタイトル', $recruitment->fresh()->title);
    }

    public function test_owner_can_delete_recruitment_and_its_image(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('photo.jpg')->store('recruitments', 'public');
        $recruitment = Recruitment::factory()->create(['image_path' => $path]);

        $this->actingAs($recruitment->user)
            ->delete(route('recruitments.destroy', $recruitment))
            ->assertRedirect(route('recruitments.index'));

        $this->assertModelMissing($recruitment);
        Storage::disk('public')->assertMissing($path); // 写真のファイルも消える
    }

    // ---------- Policy：他の人の募集は 403 ----------

    public function test_other_user_cannot_edit_update_or_delete(): void
    {
        $recruitment = Recruitment::factory()->create(['title' => '元のタイトル']);
        $other = User::factory()->create();

        $this->actingAs($other)
            ->get(route('recruitments.edit', $recruitment))
            ->assertForbidden();

        $this->actingAs($other)
            ->put(route('recruitments.update', $recruitment), $this->validData(['title' => '書き換え']))
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('recruitments.destroy', $recruitment))
            ->assertForbidden();

        // 変わっていない・消えていない
        $this->assertSame('元のタイトル', $recruitment->fresh()->title);
        $this->assertModelExists($recruitment);
    }

    public function test_edit_buttons_are_shown_only_to_owner(): void
    {
        $recruitment = Recruitment::factory()->create();

        $this->actingAs($recruitment->user)
            ->get(route('recruitments.show', $recruitment))
            ->assertSee('編集する');

        $this->actingAs(User::factory()->create())
            ->get(route('recruitments.show', $recruitment))
            ->assertDontSee('編集する');
    }
}
