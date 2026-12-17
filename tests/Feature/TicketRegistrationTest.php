<?php

namespace Tests\Feature;

use App\Mail\RegistrationEmail;
use App\Models\TicketRegistration;
use App\Services\SupabaseAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TicketRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function mockSupabaseUser(array $overrides = []): array
    {
        $user = [
            'id' => '11111111-1111-4111-8111-111111111111',
            'email' => 'kenjo@example.com',
            'email_confirmed_at' => '2026-12-16T00:00:00Z',
            'is_verified' => true,
            'otp_verified' => true,
            'role' => 'user',
            'is_admin' => false,
            'full_name' => 'Kenjo',
            ...$overrides,
        ];

        $this->mock(SupabaseAuthService::class, function ($mock) use ($user): void {
            $mock->shouldReceive('getUserFromToken')
                ->andReturn($user);
            $mock->shouldReceive('forgetToken')
                ->andReturnNull();
        });

        return $user;
    }

    public function test_guest_cannot_submit_ticket_order(): void
    {
        $response = $this->post(route('ticket.send'), [
            'ticket_tier' => 'vip',
            'ticket_quantity' => 1,
            'payment_method' => 'bca_va',
            'buyer_name' => 'Life',
            'buyer_email' => 'kenjo@example.com',
            'buyer_phone' => '08123456789',
            'identity_number' => '3171000000000001',
            'agree_terms' => '1',
        ]);

        $response->assertRedirect(route('login', ['redirect' => '/tickets']));
        $this->assertDatabaseCount('ticket_registrations', 0);
    }

    public function test_verified_user_order_is_saved_as_pending_with_server_pricing_and_email_is_sent(): void
    {
        Mail::fake();
        $user = $this->mockSupabaseUser();

        $response = $this->withSession(['sb_access_token' => str_repeat('a', 32)])
            ->post(route('ticket.send'), [
                'ticket_tier' => 'vip',
                'ticket_quantity' => 1,
                'ticket_price' => 1, // Attempted client-side price tampering must be ignored
                'status' => 'accepted', // Attempted mass-assignment must be ignored
                'payment_method' => 'bca_va',
                'buyer_name' => 'Life',
                'buyer_email' => 'kenjo@example.com',
                'buyer_phone' => '08123456789',
                'identity_number' => '3171000000000001',
                'buyer_city' => 'Surabaya',
                'agree_terms' => '1',
            ]);

        $registration = TicketRegistration::firstOrFail();
        $response->assertRedirect(route('registration.success', $registration));

        $this->assertDatabaseHas('ticket_registrations', [
            'user_id' => $user['id'],
            'status' => TicketRegistration::STATUS_PENDING,
            'buyer_email' => 'kenjo@example.com',
            'ticket_tier' => 'vip',
            'ticket_quantity' => 1,
            'ticket_price' => 2850000,
            'total' => 3160000,
        ]);

        Mail::assertSent(RegistrationEmail::class, function (RegistrationEmail $mail): bool {
            return $mail->user_email === 'kenjo@example.com'
                && $mail->user_name === 'Life'
                && $mail->registration->ticket_tier === 'vip'
                && $mail->registration->ticket_quantity === 1;
        });
    }

    public function test_invalid_inputs_are_rejected_by_strict_validation(): void
    {
        $this->mockSupabaseUser();

        $response = $this->withSession(['sb_access_token' => str_repeat('a', 32)])
            ->post(route('ticket.send'), [
                'ticket_tier' => 'invalid_tier',
                'ticket_quantity' => 99,
                'payment_method' => 'crypto',
                'buyer_name' => '<script>alert(1)</script>',
                'buyer_email' => 'not-an-email',
                'buyer_phone' => 'DROP TABLE;',
                'identity_number' => '3171; SELECT *',
                'promo_code' => 'BAD CODE!',
                'agree_terms' => '1',
            ]);

        $response->assertSessionHasErrors([
            'ticket_tier',
            'ticket_quantity',
            'payment_method',
            'buyer_name',
            'buyer_email',
            'buyer_phone',
            'identity_number',
            'promo_code',
        ]);

        $this->assertDatabaseCount('ticket_registrations', 0);
    }
}
