<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * トップ（/）は募集一覧へリダイレクトする
     */
    public function test_top_page_redirects_to_recruitments(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/recruitments');
    }
}
