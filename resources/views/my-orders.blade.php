<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Orders — LANY Live in Jakarta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    @include('partials.app-styles')
    @vite(['resources/js/app.js'])
    <style>
        .orders-grid {
            display: grid;
            gap: 16px;
        }

        .order-card {
            background: var(--c-surface);
            border: 1px solid var(--c-border);
            border-radius: var(--radius-md);
            overflow: hidden;
        }

        .order-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 18px 22px;
            background: var(--c-surface-2);
            border-bottom: 1px solid var(--c-border);
            flex-wrap: wrap;
        }

        .order-id {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.4px;
            color: var(--c-accent);
            margin-bottom: 4px;
        }

        .order-title {
            font-size: 17px;
            font-weight: 700;
            color: var(--c-text);
        }

        .order-date {
            font-size: 12px;
            color: var(--c-text-2);
            margin-top: 2px;
        }

        .order-card-body {
            padding: 18px 22px 20px;
        }

        .order-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px 24px;
            margin-bottom: 16px;
        }

        .order-meta-item {
            min-width: 0;
        }

        .order-meta-item dt {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--c-text-3);
            margin-bottom: 2px;
        }

        .order-meta-item dd {
            font-size: 14px;
            font-weight: 600;
            color: var(--c-text);
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .order-status-note {
            font-size: 13px;
            color: var(--c-text-2);
            padding: 10px 14px;
            background: var(--c-surface-2);
            border-radius: var(--radius-sm);
            border: 1px solid var(--c-border);
            margin-bottom: 14px;
        }

        .order-notes-box {
            font-size: 13px;
            color: var(--c-text-2);
            padding: 10px 14px;
            background: var(--c-surface-2);
            border-left: 3px solid var(--c-accent);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            margin-bottom: 14px;
        }

        .order-notes-box strong {
            color: var(--c-text);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            display: block;
            margin-bottom: 3px;
        }

        .order-card-foot {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .empty-state {
            background: var(--c-surface);
            border: 1px dashed var(--c-border-2);
            border-radius: var(--radius-lg);
            padding: 48px 24px;
            text-align: center;
        }

        .empty-state h2 {
            font-family: var(--font-display);
            font-size: 24px;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: var(--c-text-2);
            font-size: 14px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body data-page="my-orders" data-user-id="{{ $supabaseUser['id'] }}">
@include('partials.topbar')

<header class="page-head">
    <div class="wrapper page-head-row">
        <div>
            <p class="eyebrow">Ticket History</p>
            <h1 class="page-title">My Ticket Orders</h1>
            <p class="page-subtitle">Status updates stream live as admins review your orders.</p>
        </div>
        <div class="realtime-pill" id="realtimePill" aria-live="polite">
            <span class="dot"></span>
            <span id="realtimeText">Connecting…</span>
        </div>
    </div>
</header>

<main class="main-section">
    <div class="wrapper">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Orders</div>
                <div class="stat-value" id="statTotal">{{ $counts['total'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending Approval</div>
                <div class="stat-value text-warn" id="statPending">{{ $counts['pending'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Accepted</div>
                <div class="stat-value text-success" id="statAccepted">{{ $counts['accepted'] }}</div>
            </div>
        </div>

        <div id="ordersList" class="orders-grid">
            @foreach ($orders as $order)
                @php
                    $status = $order->status ?? 'pending';
                    $statusLabel = match ($status) {
                        'accepted' => 'Accepted & Confirmed',
                        'rejected' => 'Rejected',
                        default => 'Pending Review',
                    };
                    $statusNote = match ($status) {
                        'accepted' => 'Approved by admin. Your confirmation email has been sent.',
                        'rejected' => 'This order was declined during review. Contact support if needed.',
                        default => 'Waiting for admin approval. Confirmation email will be sent once accepted.',
                    };
                @endphp
                <article class="order-card"
                         id="order-{{ $order->id }}"
                         data-order-card="1"
                         data-order-id="{{ $order->id }}"
                         data-status="{{ $status }}">
                    <div class="order-card-head">
                        <div>
                            <div class="order-id">ORDER #{{ $order->id }}</div>
                            <h2 class="order-title">{{ $order->tierLabel() }}</h2>
                            <div class="order-date">Placed {{ $order->created_at?->format('d M Y, H:i') }}</div>
                        </div>
                        <span class="badge badge-{{ $status }}" data-status-badge="1">{{ $statusLabel }}</span>
                    </div>
                    <div class="order-card-body">
                        <dl class="order-meta-grid">
                            <div class="order-meta-item">
                                <dt>Quantity</dt>
                                <dd>{{ $order->ticket_quantity }} ticket(s)</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>Payment</dt>
                                <dd>{{ $order->paymentLabel() }}</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>Attendee</dt>
                                <dd>{{ $order->buyer_name }}</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>Email</dt>
                                <dd>{{ $order->buyer_email }}</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>Phone / WhatsApp</dt>
                                <dd>{{ $order->buyer_phone }}</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>KTP / Passport</dt>
                                <dd>{{ strlen((string) $order->identity_number) > 4 ? str_repeat('*', strlen((string) $order->identity_number) - 4) . substr((string) $order->identity_number, -4) : $order->identity_number }}</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>City</dt>
                                <dd>{{ $order->buyer_city ?: '—' }}</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>Promo / Referral</dt>
                                <dd class="{{ $order->promo_code ? 'text-accent' : '' }}">{{ $order->promo_code ?: '—' }}</dd>
                            </div>
                            <div class="order-meta-item">
                                <dt>Total Paid</dt>
                                <dd class="text-accent">Rp {{ number_format($order->total, 0, ',', '.') }}</dd>
                            </div>
                        </dl>
                        @if ($order->special_notes)
                            <div class="order-notes-box">
                                <strong>Special Requests</strong>
                                {{ $order->special_notes }}
                            </div>
                        @endif
                        <p class="order-status-note" data-status-note="1">{{ $statusNote }}</p>
                        <div class="order-card-foot">
                            <a href="{{ route('registration.success', $order) }}" class="btn-ghost btn-sm">View Receipt</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div id="ordersEmpty" class="empty-state" @if ($orders->isNotEmpty()) hidden @endif>
            <h2>No ticket orders yet</h2>
            <p>Once you purchase a ticket for LANY Live in Jakarta, your order and live approval status will appear here.</p>
            <a href="{{ route('tickets') }}" class="btn-primary">Buy Tickets Now</a>
        </div>
    </div>
</main>

<div id="toastHost" class="toast-host" aria-live="polite"></div>
</body>
</html>
