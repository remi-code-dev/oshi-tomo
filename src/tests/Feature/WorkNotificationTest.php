<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Models\Category;
use App\Models\Prefecture;
use App\Models\User;
use App\Models\Work;
use App\Notifications\NewWorkRecruitment;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 推しの作品に新しい募集が来たら知らせるテスト（Issue #57）
 */
class WorkNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Work $work;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
        $this->work = Work::orderBy('id')->first();
    }

    /**
     * $this->work を推しに登録した人を作る（$notify で 🔔 を付けるか決める）
     *
     * @param  array<string, mixed>  $attributes
     */
    private function fan(bool $notify = true, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->works()->attach($this->work->id, ['notify' => $notify]);

        return $user;
    }

    /**
     * $owner が $this->work の募集を作る
     *
     * @param  array<string, mixed>  $overrides
     */
    private function postRecruitment(User $owner, array $overrides = []): void
    {
        $this->actingAs($owner)
            ->post(route('recruitments.store'), array_merge([
                'title' => 'コラボカフェに一緒に行きませんか',
                'work_id' => $this->work->id,
                'allow_same_oshi' => '1',
                'category_id' => Category::first()->id,
                'candidate_dates' => [now()->addDays(3)->format('Y-m-d\TH:i')],
                'prefecture_id' => Prefecture::first()->id,
                'capacity' => 2,
            ], $overrides))
            ->assertSessionHasNoErrors();
    }

    /**
     * その人に届いた、推しの作品の通知の数
     */
    private function workNotices(User $user): int
    {
        return $user->notifications()->where('type', NewWorkRecruitment::class)->count();
    }

    public function test_only_fans_with_bell_are_notified(): void
    {
        $withBell = $this->fan();
        $withoutBell = $this->fan(notify: false);
        $owner = $this->fan(); // 募集した本人も 🔔 を付けている

        $this->postRecruitment($owner);

        $this->assertSame(1, $this->workNotices($withBell));
        $this->assertSame(0, $this->workNotices($withoutBell));
        $this->assertSame(0, $this->workNotices($owner)); // 自分の募集は知らせない

        // 通知の一覧に出て、押すとその作品で絞り込んだ募集の一覧を開く
        $this->actingAs($withBell)
            ->get(route('notifications.index'))
            ->assertSee('「'.$this->work->name.'」に新しい募集があります')
            ->assertSee(route('recruitments.index', ['work' => $this->work->id]), false);
    }

    public function test_blocked_users_are_not_notified(): void
    {
        $owner = User::factory()->create();
        $blocker = $this->fan();   // 募集した人をブロックした人
        $blocked = $this->fan();   // 募集した人にブロックされた人
        $blocker->block($owner);
        $owner->block($blocked);

        $this->postRecruitment($owner);

        $this->assertSame(0, $this->workNotices($blocker));
        $this->assertSame(0, $this->workNotices($blocked));
    }

    public function test_friends_only_recruitment_is_notified_only_to_friends(): void
    {
        $owner = User::factory()->create();
        $friend = $this->fan();
        $follower = $this->fan(); // 片方だけのフォローは、友達ではない
        $owner->following()->attach($friend);
        $friend->following()->attach($owner);
        $follower->following()->attach($owner);

        $this->postRecruitment($owner, ['friends_only' => '1']);

        $this->assertSame(1, $this->workNotices($friend));
        $this->assertSame(0, $this->workNotices($follower));
    }

    public function test_users_not_matching_conditions_are_not_notified(): void
    {
        $female = $this->fan(attributes: ['gender' => Gender::Female]);
        $male = $this->fan(attributes: ['gender' => Gender::Male]);

        $this->postRecruitment(User::factory()->create(), ['target_gender' => Gender::Female->value]);

        $this->assertSame(1, $this->workNotices($female));
        $this->assertSame(0, $this->workNotices($male)); // 押せない募集は知らせない
    }

    public function test_no_new_notice_while_unread_one_exists(): void
    {
        $fan = $this->fan();
        $owner = User::factory()->create();

        // まだ見ていない通知があるあいだは、募集が増えても通知は1件のまま
        $this->postRecruitment($owner);
        $this->postRecruitment($owner);
        $this->assertSame(1, $this->workNotices($fan));

        // 通知を見たあとの新しい募集は、また知らせる
        $fan->unreadNotifications->markAsRead();
        $this->postRecruitment($owner);
        $this->assertSame(2, $this->workNotices($fan));
    }

    public function test_user_can_choose_bell_per_work(): void
    {
        $user = User::factory()->create();
        [$first, $second, $notSelected] = Work::orderBy('id')->take(3)->pluck('id')->all();
        $profile = ['name' => $user->name, 'email' => $user->email, 'gender' => $user->gender->value];

        // 選んでいない作品に 🔔 を送っても、無視される
        $this->actingAs($user)
            ->patch(route('profile.update'), $profile + ['works' => [$first, $second], 'notify_works' => [$first, $notSelected]])
            ->assertSessionHasNoErrors();

        $notify = $user->works()->get()->mapWithKeys(fn (Work $work) => [$work->id => (bool) $work->pivot->notify]);
        $this->assertSame([$first => true, $second => false], $notify->sortKeys()->all());

        // 🔔 を全部外すと、作品は残ったまま知らせなくなる
        $this->actingAs($user)->patch(route('profile.update'), $profile + ['works' => [$first, $second]]);
        $this->assertSame(0, $user->works()->wherePivot('notify', true)->count());
        $this->assertSame(2, $user->works()->count());
    }
}
