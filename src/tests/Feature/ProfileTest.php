<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Models\Recruitment;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'oshi_character' => 'ゾロ',
                'bio' => 'コラボカフェによく行きます',
                'gender' => 'female',
                'x_username' => '@oshi_tomo', // 先頭の @ は取り除いて保存される
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('ゾロ', $user->oshi_character);
        $this->assertSame('コラボカフェによく行きます', $user->bio);
        $this->assertSame(Gender::Female, $user->gender);
        $this->assertSame('oshi_tomo', $user->x_username);
    }

    public function test_profile_rejects_invalid_gender_and_x_username(): void
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'gender' => 'unknown',                 // 4つ以外
                'x_username' => 'https://evil.example', // URL は入れられない
            ])
            ->assertSessionHasErrors(['gender', 'x_username']);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'gender' => 'no_answer',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_recruitment_photos_are_deleted_with_the_account(): void
    {
        Storage::fake('public');
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        $user = User::factory()->create();
        Storage::disk('public')->put('recruitments/mine.jpg', 'photo');
        Storage::disk('public')->put('recruitments/other.jpg', 'photo');
        Recruitment::factory()->for($user)->create(['image_path' => 'recruitments/mine.jpg']);
        Recruitment::factory()->for($user)->create(['image_path' => null]);
        Recruitment::factory()->create(['image_path' => 'recruitments/other.jpg']);

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        Storage::disk('public')->assertMissing('recruitments/mine.jpg');
        Storage::disk('public')->assertExists('recruitments/other.jpg'); // ほかの人の写真は残る
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
