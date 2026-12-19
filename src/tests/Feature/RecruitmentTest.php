<?php

namespace Tests\Feature;

use App\Models\CandidateDate;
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
            'candidate_dates' => [now()->addDays(3)->format('Y-m-d\TH:i')],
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

    // ---------- 候補の日時（Issue #33） ----------

    public function test_user_can_create_recruitment_with_candidate_dates(): void
    {
        $user = User::factory()->create();
        $dates = [now()->addDays(5), now()->addDays(3), now()->addDays(4)];

        $this->actingAs($user)->post(route('recruitments.store'), $this->validData([
            'candidate_dates' => array_map(fn ($date) => $date->format('Y-m-d\TH:i'), $dates),
        ]))->assertSessionHasNoErrors();

        $recruitment = Recruitment::first();
        $this->assertSame(3, $recruitment->candidateDates()->count());
        // event_at は一番遅い候補
        $this->assertSame($dates[0]->format('Y-m-d H:i'), $recruitment->event_at->format('Y-m-d H:i'));

        // 詳細には、候補が早い順に並ぶ
        $this->get(route('recruitments.show', $recruitment))->assertSeeInOrder([
            $dates[1]->isoFormat('M/D(ddd) HH:mm'),
            $dates[2]->isoFormat('M/D(ddd) HH:mm'),
            $dates[0]->isoFormat('M/D(ddd) HH:mm'),
        ]);
    }

    public function test_candidate_dates_are_validated(): void
    {
        $user = User::factory()->create();
        $future = now()->addDays(3)->format('Y-m-d\TH:i');
        $invalid = [
            'なし' => [],
            '6個' => array_map(fn ($day) => now()->addDays($day)->format('Y-m-d\TH:i'), range(1, 6)),
            '過去' => [now()->subDay()->format('Y-m-d\TH:i')],
            '同じ日時' => [$future, $future],
        ];

        foreach ($invalid as $case => $dates) {
            $this->actingAs($user)
                ->post(route('recruitments.store'), $this->validData(['candidate_dates' => $dates]))
                ->assertSessionHasErrors(); // $case のときはエラーになる
        }

        $this->assertDatabaseCount('recruitments', 0);
        $this->assertDatabaseCount('candidate_dates', 0);
    }

    public function test_update_keeps_answers_of_kept_dates_only(): void
    {
        $recruitment = Recruitment::factory()->create();
        $kept = $recruitment->candidateDates()->sole();
        $removed = $recruitment->candidateDates()->create(['starts_at' => now()->addDays(10)]);
        $user = User::factory()->create();
        $kept->answeredUsers()->attach($user, ['is_available' => true]);
        $removed->answeredUsers()->attach($user, ['is_available' => true]);
        $added = now()->addMonths(3)->startOfMinute(); // 候補の中で一番遅い日時にする（Factory の候補は2か月後まで）

        // $kept を残し、$removed を消して、$added を足す
        $this->actingAs($recruitment->user)->put(route('recruitments.update', $recruitment), $this->validData([
            'candidate_dates' => [$kept->starts_at->format('Y-m-d\TH:i'), $added->format('Y-m-d\TH:i')],
        ]))->assertSessionHasNoErrors();

        $this->assertModelExists($kept);
        $this->assertModelMissing($removed);
        $this->assertSame(2, $recruitment->candidateDates()->count());
        $this->assertSame($added->format('Y-m-d H:i'), $recruitment->fresh()->event_at->format('Y-m-d H:i'));

        // 残した候補の〇×は残り、消した候補の〇×は消える
        $this->assertDatabaseHas('candidate_date_user', ['candidate_date_id' => $kept->id, 'user_id' => $user->id]);
        $this->assertDatabaseMissing('candidate_date_user', ['candidate_date_id' => $removed->id]);
        $this->assertSame(2, CandidateDate::count());
    }

    public function test_card_shows_earliest_date_and_number_of_other_dates(): void
    {
        $first = now()->addDays(2);
        $recruitment = Recruitment::factory()->create(['title' => '候補が3つの募集', 'event_at' => now()->addDays(4)]);
        $recruitment->candidateDates()->create(['starts_at' => $first]);
        $recruitment->candidateDates()->create(['starts_at' => now()->addDays(3)]);

        $this->get(route('recruitments.index'))
            ->assertSee($first->isoFormat('M/D(ddd) HH:mm').' ほか2件');
    }
}
