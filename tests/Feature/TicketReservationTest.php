<?php

namespace Tests\Feature;

use App\Models\TicketOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TicketReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_reserve_tickets(): void
    {
        $this->get('/tickets')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_reserve_tickets(): void
    {
        $user = User::factory()->create([
            'name' => 'Alex Example',
            'email' => 'alex@example.com',
        ]);

        $response = $this->actingAs($user)->post('/tickets', [
            'ticket_type' => 'VIP',
            'ticket_count' => 2,
        ]);

        $response
            ->assertRedirect('/tickets')
            ->assertSessionHas('status', 'Your tickets have been reserved.');

        $this->assertDatabaseHas('ticket_orders', [
            'user_id' => $user->id,
            'full_name' => 'Alex Example',
            'email' => 'alex@example.com',
            'ticket_type' => 'VIP',
            'ticket_count' => 2,
            'status' => 'reserved',
        ]);
    }

    public function test_a_user_can_register_and_is_sent_to_tickets(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alex Example',
            'email' => 'alex@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response
            ->assertRedirect('/tickets');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'name' => 'Alex Example',
            'email' => 'alex@example.com',
        ]);
    }

    public function test_a_registered_user_can_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'alex@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'alex@example.com',
            'password' => 'password123',
        ]);

        $response
            ->assertRedirect('/tickets');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_shows_account_prompt_when_email_has_not_signed_up(): void
    {
        $response = $this->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'password123',
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHas('account_prompt', 'You haven’t signed up yet. Please create an account first.');
        $this->assertGuest();
    }

    public function test_google_callback_creates_a_local_user_and_authenticates_it(): void
    {
        config([
            'services.supabase.url' => 'https://example.supabase.co',
            'services.supabase.anon_key' => 'test-anon-key',
        ]);

        Http::fake([
            '*/auth/v1/user' => Http::response([
                'email' => 'google@example.com',
                'user_metadata' => ['full_name' => 'Google Example'],
            ], 200),
        ]);

        $response = $this->post('/auth/google/session', [
            'access_token' => 'valid-provider-token',
        ]);

        $response
            ->assertRedirect('/tickets');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'Google Example',
            'email' => 'google@example.com',
        ]);
    }

    public function test_google_auth_urls_use_https_behind_trusted_proxies(): void
    {
        $headers = [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'ticket.clarice.my.id',
        ];

        $this->withHeaders($headers)
            ->get('/login')
            ->assertOk()
            ->assertSee('<meta name="google-callback-url" content="https://ticket.clarice.my.id/auth/google/callback">', false);

        $this->withHeaders($headers)
            ->get('/auth/google/callback?code=sample-code')
            ->assertOk()
            ->assertSee('action="https://ticket.clarice.my.id/auth/google/session"', false);
    }

    public function test_admin_registrations_table_marks_realtime_broadcast_when_status_is_flashed(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->withSession(['broadcast_registration_change' => true])
            ->get('/admin')
            ->assertOk()
            ->assertSee('id="admin-registration-table" data-broadcast-change="true"', false);
    }

    public function test_tickets_page_renders_realtime_sync_attributes_after_reservation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->post('/tickets', [
                'ticket_type' => 'Regular',
                'ticket_count' => 1,
            ])
            ->assertOk()
            ->assertSee('id="ticket-reservations"', false)
            ->assertSee('data-user-id="'.$user->id.'"', false)
            ->assertSee('data-broadcast-change="true"', false)
            ->assertSee('id="ticket-reservations-list"', false)
            ->assertSee('data-edit-reservation', false)
            ->assertSee('data-cancel-reservation', false)
            ->assertSee('id="edit-reservation-dialog"', false)
            ->assertSee('id="cancel-reservation-dialog"', false)
            ->assertSee('Are you sure?');
    }

    public function test_authenticated_users_can_update_and_delete_their_own_reservations(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $order = TicketOrder::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
            'ticket_type' => 'Regular',
            'ticket_count' => 1,
            'status' => 'reserved',
        ]);

        $this->actingAs($otherUser)
            ->put("/tickets/{$order->id}", [
                'ticket_type' => 'VIP',
                'ticket_count' => 3,
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete("/tickets/{$order->id}")
            ->assertForbidden();

        $this->actingAs($user)
            ->put("/tickets/{$order->id}", [
                'ticket_type' => 'Meet & Greet',
                'ticket_count' => 4,
            ])
            ->assertRedirect('/tickets')
            ->assertSessionHas('status', 'Your reservation has been updated.');

        $this->assertDatabaseHas('ticket_orders', [
            'id' => $order->id,
            'ticket_type' => 'Meet & Greet',
            'ticket_count' => 4,
        ]);

        $this->actingAs($user)
            ->delete("/tickets/{$order->id}")
            ->assertRedirect('/tickets')
            ->assertSessionHas('status', 'Your reservation has been deleted.');

        $this->assertDatabaseMissing('ticket_orders', ['id' => $order->id]);
    }

    public function test_admin_can_view_update_and_delete_ticket_reservations(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();

        $order = TicketOrder::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
            'ticket_type' => 'Regular',
            'ticket_count' => 2,
            'status' => 'reserved',
        ]);

        $this->actingAs($user)
            ->get("/admin/ticket-orders/{$order->id}/edit")
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Ticket reservations')
            ->assertSee($user->email);

        $this->actingAs($admin)
            ->followingRedirects()
            ->put("/admin/ticket-orders/{$order->id}", [
                'ticket_type' => 'VIP',
                'ticket_count' => 5,
                'status' => 'confirmed',
            ])
            ->assertOk()
            ->assertSee('id="admin-reservation-table"', false)
            ->assertSee('data-broadcast-change="true"', false)
            ->assertSee('data-broadcast-user-id="'.$user->id.'"', false);

        $this->assertDatabaseHas('ticket_orders', [
            'id' => $order->id,
            'ticket_type' => 'VIP',
            'ticket_count' => 5,
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/ticket-orders/{$order->id}")
            ->assertRedirect('/admin')
            ->assertSessionHas('broadcast_ticket_order_change', true)
            ->assertSessionHas('broadcast_ticket_order_user_id', $user->id);

        $this->assertDatabaseMissing('ticket_orders', ['id' => $order->id]);
    }
}
