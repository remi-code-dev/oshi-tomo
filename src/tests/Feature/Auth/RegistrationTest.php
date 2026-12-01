<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'birthday' => '2000-01-01',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('recruitments.index', absolute: false));
    }

    public function test_users_who_turn_18_today_can_register(): void
    {
        // ちょうど今日18歳になった人は登録できる（境界値）
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'birthday' => now()->subYears(18)->toDateString(),
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
    }

    public function test_users_under_18_cannot_register(): void
    {
        // 明日18歳になる人（今日はまだ17歳）は登録できない（境界値）
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'birthday' => now()->subYears(18)->addDay()->toDateString(),
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['birthday' => '18歳未満の方は登録できません。']);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
