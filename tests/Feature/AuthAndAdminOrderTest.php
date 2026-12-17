<?php

namespace Tests\Feature;

use App\Mail\OrderAcceptedEmail;
use App\Models\TicketRegistration;
use App\Services\SupabaseAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthAndAdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(array $overrides = []): TicketRegistration
    {
        return TicketRegistration::create([
            'user_id' => '11111111-1111-4111-8111-111111111111',
            'status' => TicketRegistration::STATUS_PENDING,
            'ticket_tier' => 'vip',
            'ticket_quantity' => 1,
            'ticket_price' => 2850000,
            'subtotal' => 2850000,
            'tax' => 285000,
            'convenience_fee' => 25000,
            'total' => 3160000,
            'payment_method' => 'bca_va',
            'buyer_name' => 'Kenjo Jonathan',
            'buyer_email' => 'kenjo@example.com',
            'buyer_phone' => '+628123456789',
            'identity_number' => '3171000000000001',
            ...$overrides,
        ]);
    }

    private function mockSupabaseReturn(?array $user): void
    {
        $this->mock(SupabaseAuthService::class, function ($mock) use ($user): void {
            $mock->shouldReceive('getUserFromToken')->andReturn($user);
            $mock->shouldReceive('forgetToken')->andReturnNull();
        });
    }

    public function test_unverified_user_cannot_sync_session(): void
    {
        $this->mockSupabaseReturn([
            'id' => '11111111-1111-4111-8111-111111111111',
            'email' => 'unverified@example.com',
            'email_confirmed_at' => null,
            'is_verified' => false,
            'otp_verified' => false,
            'role' => 'user',
            'is_admin' => false,
            'full_name' => 'Unverified',
        ]);

        $response = $this->postJson(route('auth.session'), [
            'access_token' => str_repeat('t', 32),
        ]);

        $response->assertStatus(403);
        $this->assertNull(session('sb_access_token'));
    }

    public function test_session_sync_blocks_open_redirect_urls(): void
    {
        $this->mockSupabaseReturn([
            'id' => '11111111-1111-4111-8111-111111111111',
            'email' => 'buyer@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'otp_verified' => true,
            'role' => 'user',
            'is_admin' => false,
            'full_name' => 'Buyer',
        ]);

        $response = $this->postJson(route('auth.session'), [
            'access_token' => str_repeat('t', 32),
            'redirect' => 'https://evil.example/phish',
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'redirect' => '/tickets',
            ]);
    }

    public function test_user_can_only_view_own_orders_and_receipt(): void
    {
        $ownOrder = $this->createOrder(['user_id' => '11111111-1111-4111-8111-111111111111']);
        $otherOrder = $this->createOrder([
            'user_id' => '22222222-2222-4222-8222-222222222222',
            'buyer_name' => 'Other User',
            'buyer_email' => 'other@example.com',
        ]);

        $this->mockSupabaseReturn([
            'id' => '11111111-1111-4111-8111-111111111111',
            'email' => 'kenjo@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'otp_verified' => true,
            'role' => 'user',
            'is_admin' => false,
            'full_name' => 'Kenjo',
        ]);

        $myOrdersResponse = $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->get(route('orders.index'));

        $myOrdersResponse->assertOk()
            ->assertSee('ORDER #' . $ownOrder->id)
            ->assertDontSee('Other User');

        $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->get(route('registration.success', $otherOrder))
            ->assertForbidden();
    }

    public function test_non_admin_user_receives_403_on_admin_routes(): void
    {
        $order = $this->createOrder();

        $this->mockSupabaseReturn([
            'id' => '11111111-1111-4111-8111-111111111111',
            'email' => 'buyer@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'otp_verified' => true,
            'role' => 'user',
            'is_admin' => false,
            'full_name' => 'Buyer',
        ]);

        $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->get(route('admin.orders.index'))
            ->assertForbidden();

        $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->patch(route('admin.orders.accept', $order))
            ->assertForbidden();
    }

    public function test_admin_accepts_order_updates_status_and_sends_confirmation_email(): void
    {
        Mail::fake();
        $order = $this->createOrder();

        $this->mockSupabaseReturn([
            'id' => '99999999-9999-4999-8999-999999999999',
            'email' => 'admin@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'otp_verified' => true,
            'role' => 'admin',
            'is_admin' => true,
            'full_name' => 'Admin',
        ]);

        $response = $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->patchJson(route('admin.orders.accept', $order));

        $response->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('ticket_registrations', [
            'id' => $order->id,
            'status' => TicketRegistration::STATUS_ACCEPTED,
            'reviewed_by' => 'admin@example.com',
        ]);

        Mail::assertSent(OrderAcceptedEmail::class, function (OrderAcceptedEmail $mail) use ($order): bool {
            return $mail->user_email === $order->buyer_email
                && $mail->registration->id === $order->id;
        });

        // Second accept on already-accepted order must not re-send email.
        $second = $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->patchJson(route('admin.orders.accept', $order));

        $second->assertStatus(422);
        Mail::assertSentCount(1);
    }

    public function test_admin_rejects_pending_order_without_sending_accepted_email(): void
    {
        Mail::fake();
        $order = $this->createOrder();

        $this->mockSupabaseReturn([
            'id' => '99999999-9999-4999-8999-999999999999',
            'email' => 'admin@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'otp_verified' => true,
            'role' => 'admin',
            'is_admin' => true,
            'full_name' => 'Admin',
        ]);

        $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->patchJson(route('admin.orders.reject', $order))
            ->assertOk();

        $this->assertDatabaseHas('ticket_registrations', [
            'id' => $order->id,
            'status' => TicketRegistration::STATUS_REJECTED,
            'reviewed_by' => 'admin@example.com',
        ]);

        Mail::assertNothingSent();
    }

    public function test_logout_clears_session(): void
    {
        $this->mockSupabaseReturn([
            'id' => '11111111-1111-4111-8111-111111111111',
            'email' => 'buyer@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'otp_verified' => true,
            'role' => 'user',
            'is_admin' => false,
            'full_name' => 'Buyer',
        ]);

        $response = $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->postJson(route('auth.logout'));

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertNull(session('sb_access_token'));
    }

    public function test_admin_cannot_buy_tickets_and_is_redirected_from_buyer_pages(): void
    {
        $this->mockSupabaseReturn([
            'id' => '99999999-9999-4999-8999-999999999999',
            'email' => 'admin@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'role' => 'admin',
            'is_admin' => true,
            'full_name' => 'Admin',
        ]);

        $session = ['sb_access_token' => str_repeat('t', 32)];

        $this->withSession($session)->get(route('home'))->assertRedirect(route('admin.orders.index'));
        $this->withSession($session)->get(route('tickets'))->assertRedirect(route('admin.orders.index'));
        $this->withSession($session)->get(route('orders.index'))->assertRedirect(route('admin.orders.index'));

        $this->withSession($session)
            ->post(route('ticket.send'), [
                'ticket_tier' => 'vip',
                'ticket_quantity' => 1,
                'payment_method' => 'bca_va',
                'buyer_name' => 'Admin',
                'buyer_email' => 'admin@example.com',
                'buyer_phone' => '08123456789',
                'identity_number' => '3171000000000001',
                'agree_terms' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('ticket_registrations', 0);
    }

    public function test_csrf_refresh_endpoint_returns_fresh_token(): void
    {
        $response = $this->getJson(route('auth.csrf'));

        $response->assertOk()
            ->assertJsonStructure(['csrf_token']);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_admin_accept_still_succeeds_when_smtp_throws_error(): void
    {
        $order = $this->createOrder();

        $this->mockSupabaseReturn([
            'id' => '99999999-9999-4999-8999-999999999999',
            'email' => 'admin@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'role' => 'admin',
            'is_admin' => true,
            'full_name' => 'Admin',
        ]);

        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP disabled'));

        $response = $this->withSession(['sb_access_token' => str_repeat('t', 32)])
            ->patchJson(route('admin.orders.accept', $order));

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'email_sent' => false,
            ]);

        $this->assertDatabaseHas('ticket_registrations', [
            'id' => $order->id,
            'status' => TicketRegistration::STATUS_ACCEPTED,
            'reviewed_by' => 'admin@example.com',
        ]);
    }
}
