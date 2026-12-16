<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * プロフィール画面（/users/{user}、Issue #10）のテスト
 */
class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    public function test_guest_can_view_profile_with_recruitments_including_past(): void
    {
        $user = User::factory()->create([
            'name' => '推し活太郎',
            'oshi_character' => 'ゾロ',
            'bio' => 'コラボカフェによく行きます',
        ]);
        Recruitment::factory()->for($user)->create(['title' => 'これからの募集', 'event_at' => now()->addDay()]);
        Recruitment::factory()->for($user)->create(['title' => '終わった募集', 'event_at' => now()->subDay()]);

        $this->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('推し活太郎')
            ->assertSee('ゾロ')
            ->assertSee('コラボカフェによく行きます')
            ->assertSee('これからの募集')
            ->assertSee('終わった募集') // 過去の募集もプロフィールには出る
            ->assertSee('終了');
    }

    public function test_gender_is_hidden_when_no_answer(): void
    {
        $answered = User::factory()->create(['gender' => 'female']);
        $noAnswer = User::factory()->create(['gender' => 'no_answer']);

        $this->get(route('users.show', $answered))->assertSee('女性');
        $this->get(route('users.show', $noAnswer))->assertDontSee('答えない');
    }

    public function test_x_and_edit_button_are_shown_only_to_the_user(): void
    {
        $user = User::factory()->create(['x_username' => 'oshi_tomo']);

        // 本人には X のリンクと編集ボタンが出る
        $this->actingAs($user)
            ->get(route('users.show', $user))
            ->assertSee('https://x.com/oshi_tomo')
            ->assertSee('プロフィールを編集');

        // ほかの人・ログインしていない人には出ない
        $this->actingAs(User::factory()->create())
            ->get(route('users.show', $user))
            ->assertDontSee('oshi_tomo')
            ->assertDontSee('プロフィールを編集');
    }

    public function test_email_and_birthday_are_not_shown(): void
    {
        $user = User::factory()->create(['email' => 'secret@example.com', 'birthday' => '2000-04-01']);

        $this->get(route('users.show', $user))
            ->assertDontSee('secret@example.com')
            ->assertDontSee('2000-04-01');
    }

    public function test_recruitment_page_links_to_owner_profile(): void
    {
        $recruitment = Recruitment::factory()->create();

        $this->get(route('recruitments.show', $recruitment))
            ->assertSee(route('users.show', $recruitment->user));
    }

    public function test_x_is_shown_to_each_other_only_while_approved(): void
    {
        $owner = User::factory()->create(['x_username' => 'owner_x']);
        [$member, $member2] = User::factory()->count(2)->sequence(
            ['x_username' => 'member_x'],
            ['x_username' => 'member2_x'],
        )->create()->all();
        $recruitment = Recruitment::factory()->for($owner)->create();
        $recruitment->wantedUsers()->attach([$member->id, $member2->id]);

        // 返事待ちのあいだは、お互いに見えない
        $this->actingAs($owner)->get(route('users.show', $member))->assertDontSee('member_x');
        $this->actingAs($member)->get(route('users.show', $owner))->assertDontSee('owner_x');

        // 承認すると、お互いに見える
        $recruitment->wantedUsers()->updateExistingPivot($member->id, ['status' => 'approved']);
        $recruitment->wantedUsers()->updateExistingPivot($member2->id, ['status' => 'approved']);
        $this->actingAs($owner)->get(route('users.show', $member))->assertSee('https://x.com/member_x');
        $this->actingAs($member)->get(route('users.show', $owner))->assertSee('https://x.com/owner_x');

        // 同じ募集で承認された人どうしには見えない
        $this->actingAs($member)->get(route('users.show', $member2))->assertDontSee('member2_x');

        // 見送りに変えると、また見えなくなる
        $recruitment->wantedUsers()->updateExistingPivot($member->id, ['status' => 'declined']);
        $this->actingAs($owner)->get(route('users.show', $member))->assertDontSee('member_x');
        $this->actingAs($member)->get(route('users.show', $owner))->assertDontSee('owner_x');
    }
}
