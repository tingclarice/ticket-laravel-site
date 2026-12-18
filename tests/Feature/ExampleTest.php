<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_interest_registration_page_shows_the_required_fields(): void
    {
        config([
            'services.supabase.url' => 'https://example.supabase.co',
            'services.supabase.anon_key' => 'test-anon-key',
        ]);

        $response = $this->get('/');

        $response
            ->assertSee('Laufey')
            ->assertSee('Register your interest')
            ->assertSee('name="supabase-url" content="https://example.supabase.co"', false)
            ->assertSee('name="supabase-anon-key" content="test-anon-key"', false)
            ->assertSee('id="ticket-account-dialog"', false)
            ->assertSee('account-authenticated" content="false"', false)
            ->assertSee('class="nav-register" href="'.route('register').'"', false)
            ->assertSee('id="full-name" name="fullName" type="text"', false)
            ->assertSee('id="email" name="email" type="email"', false)
            ->assertSee('value="Regular"', false)
            ->assertSee('value="VIP"', false)
            ->assertSee('value="Meet &amp; Greet"', false)
            ->assertSee('min="1" max="6"', false)
            ->assertSee('This is a fan-made registration page, not an official ticketing site.');
    }

    public function test_authenticated_users_get_an_authenticated_landing_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertSee('account-authenticated" content="true"', false)
            ->assertSee('My tickets');
    }
}
