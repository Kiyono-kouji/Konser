<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TicketRegistration extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
    ];

    public const TIER_NAMES = [
        'vip' => 'VIP — Blur Lounge Package',
        'ga' => 'Festival Ground — Free Standing',
        'cat1' => 'Tribune CAT 1 — Lower Bowl Seated',
        'cat2' => 'Tribune CAT 2 — Upper Bowl Seated',
    ];

    public const PAYMENT_NAMES = [
        'bca_va' => 'BCA Virtual Account',
        'mandiri_va' => 'Mandiri Virtual Account',
        'qris' => 'QRIS / E-Wallet',
        'credit_card' => 'Credit / Debit Card',
    ];

    protected $fillable = [
        'public_id',
        'user_id',
        'status',
        'reviewed_by',
        'reviewed_at',
        'ticket_tier',
        'ticket_quantity',
        'ticket_price',
        'subtotal',
        'tax',
        'convenience_fee',
        'total',
        'payment_method',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'identity_number',
        'buyer_city',
        'promo_code',
        'special_notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $registration): void {
            if (empty($registration->public_id)) {
                $registration->public_id = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'ticket_price' => 'integer',
            'ticket_quantity' => 'integer',
            'subtotal' => 'integer',
            'tax' => 'integer',
            'convenience_fee' => 'integer',
            'total' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function tierLabel(): string
    {
        return self::TIER_NAMES[$this->ticket_tier] ?? strtoupper((string) $this->ticket_tier);
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_NAMES[$this->payment_method] ?? strtoupper((string) $this->payment_method);
    }

    public function isPending(): bool
    {
        return ($this->status ?? self::STATUS_PENDING) === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
}
