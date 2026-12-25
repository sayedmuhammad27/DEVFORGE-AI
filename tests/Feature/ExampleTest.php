<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_guest_to_setup_when_no_user_exists(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/setup');
    }
}
