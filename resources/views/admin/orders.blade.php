<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Orders — LANY Live in Jakarta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    @include('partials.app-styles')
    @vite(['resources/js/app.js'])
    <style>
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .filter-pills {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .filter-pill {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid var(--c-border-2);
            background: var(--c-surface);
            color: var(--c-text-2);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: border-color 0.15s, color 0.15s;
        }

        .filter-pill:hover { border-color: var(--c-accent); color: var(--c-text); }

        .filter-pill.active {
            background: var(--c-accent-dim);
            border-color: var(--c-accent);
            color: var(--c-accent);
        }

        .search-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .table-card {
            background: var(--c-surface);
            border: 1px solid var(--c-border);
            border-radius: var(--radius-md);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 780px;
        }

        th {
            text-align: left;
            padding: 13px 16px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--c-text-3);
            background: var(--c-surface-2);
            border-bottom: 1px solid var(--c-border);
        }

        td {
            padding: 15px 16px;
            font-size: 13px;
            border-bottom: 1px solid var(--c-border);
            vertical-align: top;
        }

        tr:last-child td { border-bottom: none; }

        .mono { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .buyer-name { font-weight: 600; color: var(--c-text); overflow-wrap: anywhere; }
        .sub-cell { font-size: 12px; color: var(--c-text-2); margin-top: 2px; overflow-wrap: anywhere; word-break: break-word; }
        .promo-tag {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 7px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            color: var(--c-accent);
            background: var(--c-accent-dim);
            border: 1px solid rgba(232, 196, 106, 0.3);
            border-radius: 4px;
        }
        .notes-cell {
            margin-top: 5px;
            padding: 5px 8px;
            font-size: 11px;
            color: var(--c-text-2);
            background: var(--c-surface-2);
            border-left: 2px solid var(--c-accent);
            max-width: 260px;
            white-space: normal;
        }

        .action-pair {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .inline-form { display: inline-block; }

        .btn-accept, .btn-reject {
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            transition: opacity 0.15s;
        }

        .btn-accept {
            background: var(--c-success);
            color: #0b1611;
        }

        .btn-reject {
            background: rgba(224, 82, 82, 0.14);
            border-color: rgba(224, 82, 82, 0.45);
            color: #f49c9c;
        }

        .btn-accept:hover, .btn-reject:hover { opacity: 0.88; }
        .btn-accept:disabled, .btn-reject:disabled { opacity: 0.5; cursor: not-allowed; }

        .reviewed-meta {
            font-size: 12px;
            color: var(--c-text-2);
        }
    </style>
</head>
<body data-page="admin-orders" data-status-filter="{{ $statusFilter }}">
@include('partials.topbar')

<header class="page-head">
    <div class="wrapper page-head-row">
        <div>
            <p class="eyebrow">Admin Console</p>
            <h1 class="page-title">Ticket Order Approvals</h1>
            <p class="page-subtitle">Accepting an order immediately updates status in Realtime and sends a confirmation email.</p>
        </div>
        <div class="realtime-pill" id="realtimePill" aria-live="polite">
            <span class="dot"></span>
            <span id="realtimeText">Connecting…</span>
        </div>
    </div>
</header>

<main class="main-section">
    <div class="wrapper">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
        @endif

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Orders</div>
                <div class="stat-value" id="adminStatTotal">{{ $stats['total'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending Review</div>
                <div class="stat-value text-warn" id="adminStatPending">{{ $stats['pending'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Accepted</div>
                <div class="stat-value text-success" id="adminStatAccepted">{{ $stats['accepted'] }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Confirmed Revenue</div>
                <div class="stat-value text-accent" id="adminStatRevenue">Rp {{ number_format($stats['confirmed_revenue'], 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="toolbar">
            <div class="filter-pills" role="navigation" aria-label="Filter orders by status">
                @foreach (['all' => 'All', 'pending' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Rejected'] as $key => $label)
                    <a href="{{ route('admin.orders.index', array_filter(['status' => $key, 'q' => $searchQuery])) }}"
                       class="filter-pill {{ $statusFilter === $key ? 'active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.orders.index') }}" class="search-form">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input type="search"
                       name="q"
                       value="{{ $searchQuery }}"
                       placeholder="Search name, email, or #ID"
                       class="field-input"
                       style="width: 240px; padding: 8px 12px;">
                <button type="submit" class="btn-ghost btn-sm">Search</button>
            </form>
        </div>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Buyer</th>
                        <th>Tickets &amp; Payment</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminOrdersBody">
                    @foreach ($orders as $order)
                        @php
                            $status = $order->status ?? 'pending';
                            $statusLabel = match ($status) {
                                'accepted' => 'Accepted & Confirmed',
                                'rejected' => 'Rejected',
                                default => 'Pending Review',
                            };
                        @endphp
                        <tr id="admin-order-{{ $order->id }}"
                            data-order-row="1"
                            data-order-id="{{ $order->id }}"
                            data-status="{{ $status }}"
                            data-total="{{ $order->total }}">
                            <td class="mono">
                                <strong>#{{ $order->id }}</strong>
                                <div class="sub-cell">{{ $order->created_at?->format('d M Y, H:i') }}</div>
                            </td>
                            <td>
                                <div class="buyer-name">{{ $order->buyer_name }}</div>
                                <div class="sub-cell">{{ $order->buyer_email }}</div>
                                <div class="sub-cell">{{ $order->buyer_phone }}</div>
                                <div class="sub-cell">ID: {{ $order->identity_number }}@if ($order->buyer_city) &bull; {{ $order->buyer_city }}@endif</div>
                            </td>
                            <td>
                                <div>{{ $order->tierLabel() }}</div>
                                <div class="sub-cell">{{ $order->ticket_quantity }} &times; &bull; {{ $order->paymentLabel() }}</div>
                                @if ($order->promo_code)
                                    <span class="promo-tag">Code: {{ $order->promo_code }}</span>
                                @endif
                                @if ($order->special_notes)
                                    <div class="notes-cell">Note: {{ $order->special_notes }}</div>
                                @endif
                            </td>
                            <td class="mono text-accent">
                                Rp {{ number_format($order->total, 0, ',', '.') }}
                                <div class="sub-cell" style="color: var(--c-text-3);">Sub Rp {{ number_format($order->subtotal, 0, ',', '.') }}</div>
                            </td>
                            <td>
                                <span class="badge badge-{{ $status }}" data-status-badge="1">{{ $statusLabel }}</span>
                            </td>
                            <td data-action-cell="1">
                                @if ($order->isPending())
                                    <div class="action-pair">
                                        <form method="POST" action="{{ route('admin.orders.accept', $order) }}" class="inline-form" data-admin-action-form="accept">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-accept">Accept</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="inline-form" data-admin-action-form="reject">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-reject">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <div class="reviewed-meta">
                                        @if ($order->reviewed_by)
                                            By {{ $order->reviewed_by }}
                                        @else
                                            Marked {{ $status }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr id="adminEmptyRow" @if ($orders->isNotEmpty()) hidden @endif>
                        <td colspan="6" style="text-align: center; padding: 36px 16px; color: var(--c-text-2);">
                            No orders match this filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div id="toastHost" class="toast-host" aria-live="polite"></div>
</body>
</html>
