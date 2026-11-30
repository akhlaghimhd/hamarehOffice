<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_from_the_homepage_to_login(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_login_page_returns_a_successful_response(): void
    {
        $this->get(route('login'))
            ->assertOk();
    }
}
