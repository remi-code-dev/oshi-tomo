<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 推しの作品の登録・表示・絞り込みのテスト（Issue #12）
 */
class OshiWorkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    /**
     * プロフィールの更新で送る値（推しの作品以外は、今の値のまま）
     *
     * @param  list<int>|null  $works
     * @return array<string, mixed>
     */
    private function profileData(User $user, ?array $works): array
    {
        return array_filter([
            'name' => $user->name,
            'email' => $user->email,
            'gender' => $user->gender->value,
            'works' => $works,
        ], fn ($value) => $value !== null);
    }

    public function test_user_can_register_and_unregister_works(): void
    {
        $user = User::factory()->create();
        $works = Work::orderBy('id')->take(3)->pluck('id')->all();

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profileData($user, $works))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));
        $this->assertEqualsCanonicalizing($works, $user->works()->pluck('works.id')->all());

        // 送らなかった作品は外れる
        $this->actingAs($user)->patch(route('profile.update'), $this->profileData($user, [$works[0]]));
        $this->assertSame([$works[0]], $user->works()->pluck('works.id')->all());

        // 何も選ばなければ、全部外れる
        $this->actingAs($user)->patch(route('profile.update'), $this->profileData($user, null));
        $this->assertSame(0, $user->works()->count());
    }

    public function test_works_are_limited_to_five_and_must_exist(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profileData($user, Work::orderBy('id')->take(6)->pluck('id')->all()))
            ->assertSessionHasErrors('works');

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profileData($user, [999999]))
            ->assertSessionHasErrors('works.0');

        $this->assertSame(0, $user->works()->count());
    }

    public function test_profile_shows_works_and_highlights_shared_ones(): void
    {
        [$shared, $other] = Work::orderBy('id')->take(2)->get()->all();
        $owner = User::factory()->create();
        $owner->works()->attach([$shared->id, $other->id]);
        $viewer = User::factory()->create();
        $viewer->works()->attach($shared->id);

        // ログインしていなくても作品は見える。同じ推しの印は出ない
        $this->get(route('users.show', $owner))
            ->assertOk()
            ->assertSee($shared->name)
            ->assertSee($other->name)
            ->assertDontSee('♡ '.$shared->name)
            ->assertDontSee('あなたと同じ推しの作品です');

        // 同じ作品を推している人には、その作品に ♡ を付ける
        $this->actingAs($viewer)
            ->get(route('users.show', $owner))
            ->assertSee('♡ '.$shared->name)
            ->assertDontSee('♡ '.$other->name)
            ->assertSee('あなたと同じ推しの作品です');
    }

    public function test_my_works_filter_shows_only_recruitments_of_registered_works(): void
    {
        [$mine, $notMine] = Work::orderBy('id')->take(2)->get()->all();
        Recruitment::factory()->create(['work_id' => $mine->id, 'title' => '推し作品のコラボカフェ']);
        Recruitment::factory()->create(['work_id' => $notMine->id, 'title' => '別作品のコラボカフェ']);

        // ログインしていない人には、絞り込みが効かない（全部出る）
        $this->get(route('recruitments.index', ['my_works' => 1]))
            ->assertSee('推し作品のコラボカフェ')
            ->assertSee('別作品のコラボカフェ');

        // 作品を登録していない人には、登録する場所を案内する
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('recruitments.index'))
            ->assertSee('で推しの作品を登録すると使えます');

        $user->works()->attach($mine->id);
        $this->actingAs($user)
            ->get(route('recruitments.index', ['my_works' => 1]))
            ->assertSee('推し作品のコラボカフェ')
            ->assertDontSee('別作品のコラボカフェ')
            ->assertDontSee('で推しの作品を登録すると使えます');
    }
}
