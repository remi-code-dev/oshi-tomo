<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 利用規約・プライバシーポリシーのテスト（Issue #16）
 */
class LegalPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_read_terms_and_privacy_policy(): void
    {
        $this->get(route('terms'))->assertOk()->assertSee('18歳以上の方だけが登録できます');

        // 退会しても通報の記録を残すことを、書いておく
        $this->get(route('privacy'))->assertOk()->assertSee('ただし、通報の記録')->assertSee('通報された人のメールアドレス');
    }

    public function test_links_are_shown_before_registration_and_on_every_page(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('に同意したことになります');

        foreach (['register', 'recruitments.index'] as $name) {
            $this->get(route($name))->assertSee(route('terms'))->assertSee(route('privacy'));
        }
    }
}
