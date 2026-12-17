<nav class="topbar"
     aria-label="Primary navigation"
     data-supabase-url="{{ config('services.supabase.url') }}"
     data-supabase-anon-key="{{ config('services.supabase.anon_key') }}">
    <div class="wrapper topbar-inner">
        <a href="{{ ! empty($supabaseUser['is_admin']) ? route('admin.orders.index') : route('tickets') }}" class="topbar-brand">
            <span class="brand-wordmark">LANY</span>
            <span class="brand-sep"></span>
            <span class="brand-context">Jakarta 2026</span>
        </a>

        <div class="topbar-right">
            <div class="topbar-links">
                @if (empty($supabaseUser['is_admin']))
                    <a href="{{ route('tickets') }}"
                       class="topbar-link {{ request()->routeIs('home', 'tickets') ? 'active' : '' }}">
                        Buy Tickets
                    </a>

                    @if (! empty($supabaseUser['is_verified']))
                        <a href="{{ route('orders.index') }}"
                           class="topbar-link {{ request()->routeIs('orders.index') ? 'active' : '' }}">
                            My Orders
                        </a>
                    @endif
                @endif

                @if (! empty($supabaseUser['is_admin']))
                    <a href="{{ route('admin.orders.index') }}"
                       class="topbar-link topbar-link-admin {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                        Admin
                    </a>
                @endif
            </div>

            @if (! empty($supabaseUser['is_verified']))
                <div class="topbar-user">
                    <span class="topbar-email" title="{{ $supabaseUser['email'] }}">{{ $supabaseUser['email'] }}</span>
                    <button type="button" class="topbar-btn" data-logout-btn>Sign Out</button>
                </div>
            @else
                <a href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}" class="topbar-btn topbar-btn-accent">
                    Sign In
                </a>
            @endif
        </div>
    </div>
</nav>

<style>
    .topbar {
        min-height: 56px;
        display: flex;
        align-items: center;
        border-bottom: 1px solid var(--c-border);
        background: rgba(17, 17, 20, 0.94);
        backdrop-filter: blur(8px);
        position: sticky;
        top: 0;
        z-index: 40;
    }

    .topbar-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        width: 100%;
        padding-block: 8px;
        flex-wrap: wrap;
    }

    .topbar-right {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }

    .topbar-links {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .topbar-link {
        font-size: 13px;
        font-weight: 500;
        color: var(--c-text-2);
        text-decoration: none;
        padding: 6px 11px;
        border-radius: var(--radius-sm);
        transition: color 0.15s, background 0.15s;
    }

    .topbar-link:hover {
        color: var(--c-text);
        background: var(--c-surface-2);
    }

    .topbar-link.active {
        color: var(--c-accent);
        background: var(--c-accent-muted);
    }

    .topbar-link-admin.active {
        border: 1px solid rgba(232, 196, 106, 0.25);
    }

    .topbar-user {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .topbar-email {
        max-width: 190px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 12px;
        color: var(--c-text-2);
        padding: 4px 10px;
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: 999px;
    }

    .topbar-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 13px;
        border-radius: var(--radius-sm);
        border: 1px solid var(--c-border-2);
        background: var(--c-surface-2);
        color: var(--c-text);
        text-decoration: none;
        cursor: pointer;
        transition: border-color 0.15s, background 0.15s, opacity 0.15s;
    }

    .topbar-btn:hover {
        border-color: var(--c-accent);
    }

    .topbar-btn-accent {
        background: var(--c-accent);
        border-color: var(--c-accent);
        color: var(--c-bg);
    }

    .topbar-btn-accent:hover {
        opacity: 0.9;
    }

    .topbar-link:focus-visible,
    .topbar-btn:focus-visible {
        outline: 2px solid var(--c-accent);
        outline-offset: 2px;
    }

    @media (max-width: 640px) {
        .brand-sep, .brand-context, .topbar-email { display: none; }
    }
</style>
