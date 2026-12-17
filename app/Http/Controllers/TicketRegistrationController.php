<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationEmail;
use App\Models\TicketRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketRegistrationController extends Controller
{
    private const TAX_RATE = 0.10;

    private const CONVENIENCE_FEE = 25000;

    private const TICKET_PRICES = [
        'vip' => 2850000,
        'ga' => 1650000,
        'cat1' => 1250000,
        'cat2' => 850000,
    ];

    public function store(Request $request): RedirectResponse
    {
        $supabaseUser = $request->attributes->get('supabase_user');

        if (! empty($supabaseUser['is_admin'])) {
            abort(403, 'Admins cannot purchase tickets.');
        }

        $validated = $request->validate([
            'ticket_tier' => ['required', 'string', Rule::in(array_keys(self::TICKET_PRICES))],
            'ticket_quantity' => ['required', 'integer', 'between:1,5'],
            'payment_method' => ['required', 'string', Rule::in([
                'bca_va',
                'mandiri_va',
                'qris',
                'credit_card',
            ])],
            'buyer_name' => ['required', 'string', 'min:2', 'max:120', 'regex:/^[\pL\pM\s\.\-\']+$/u'],
            'buyer_email' => ['required', 'string', 'email:rfc', 'max:255'],
            'buyer_phone' => ['required', 'string', 'min:8', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'identity_number' => ['required', 'string', 'min:5', 'max:50', 'regex:/^[A-Za-z0-9\-]+$/'],
            'buyer_city' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pM\s\.\-\']+$/u'],
            'promo_code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'special_notes' => ['nullable', 'string', 'max:1000'],
            'agree_terms' => ['accepted'],
        ]);

        $ticketPrice = self::TICKET_PRICES[$validated['ticket_tier']];
        $quantity = (int) $validated['ticket_quantity'];
        $subtotal = $ticketPrice * $quantity;
        $tax = (int) round($subtotal * self::TAX_RATE);

        $registration = TicketRegistration::create([
            'user_id' => $supabaseUser['id'],
            'status' => TicketRegistration::STATUS_PENDING,
            'ticket_tier' => $validated['ticket_tier'],
            'ticket_quantity' => $quantity,
            'ticket_price' => $ticketPrice,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'convenience_fee' => self::CONVENIENCE_FEE,
            'total' => $subtotal + $tax + self::CONVENIENCE_FEE,
            'payment_method' => $validated['payment_method'],
            'buyer_name' => trim($validated['buyer_name']),
            'buyer_email' => strtolower(trim($validated['buyer_email'])),
            'buyer_phone' => trim($validated['buyer_phone']),
            'identity_number' => strtoupper(trim($validated['identity_number'])),
            'buyer_city' => isset($validated['buyer_city']) && trim($validated['buyer_city']) !== ''
                ? trim($validated['buyer_city'])
                : null,
            'promo_code' => isset($validated['promo_code']) && trim($validated['promo_code']) !== ''
                ? strtoupper(trim($validated['promo_code']))
                : null,
            'special_notes' => isset($validated['special_notes']) && trim($validated['special_notes']) !== ''
                ? trim($validated['special_notes'])
                : null,
        ]);

        try {
            Mail::to($registration->buyer_email)->send(
                new RegistrationEmail($registration)
            );
        } catch (\Throwable $e) {
            Log::warning('RegistrationEmail skipped due to mail transport error.', [
                'order_id' => $registration->id,
                'error' => $e->getMessage(),
            ]);
        }

        return to_route('registration.success', $registration);
    }

    public function success(Request $request, TicketRegistration $registration): View
    {
        $supabaseUser = $request->attributes->get('supabase_user');

        if ($registration->user_id !== $supabaseUser['id'] && empty($supabaseUser['is_admin'])) {
            abort(403, 'You do not have permission to view this order.');
        }

        return view('registration-successful', compact('registration'));
    }

    public function myOrders(Request $request): View|RedirectResponse
    {
        $supabaseUser = $request->attributes->get('supabase_user');

        if (! empty($supabaseUser['is_admin'])) {
            return redirect()->route('admin.orders.index');
        }

        $orders = TicketRegistration::query()
            ->where('user_id', $supabaseUser['id'])
            ->latest()
            ->get();

        $counts = [
            'total' => $orders->count(),
            'pending' => $orders->where('status', TicketRegistration::STATUS_PENDING)->count(),
            'accepted' => $orders->where('status', TicketRegistration::STATUS_ACCEPTED)->count(),
            'rejected' => $orders->where('status', TicketRegistration::STATUS_REJECTED)->count(),
        ];

        return view('my-orders', compact('orders', 'counts', 'supabaseUser'));
    }
}
