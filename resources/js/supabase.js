import { createClient } from '@supabase/supabase-js';

const runtimeEl = typeof document !== 'undefined' ? document.querySelector('[data-supabase-url]') : null;
const supabaseUrl = import.meta.env.VITE_SUPABASE_URL || runtimeEl?.dataset?.supabaseUrl || '';
const supabaseAnonKey = import.meta.env.VITE_SUPABASE_ANON_KEY || runtimeEl?.dataset?.supabaseAnonKey || '';

export const isSupabaseConfigured = Boolean(supabaseUrl && supabaseAnonKey);

export const supabase = isSupabaseConfigured
    ? createClient(supabaseUrl, supabaseAnonKey, {
          auth: {
              persistSession: true,
              autoRefreshToken: true,
              detectSessionInUrl: true,
          },
      })
    : null;

export function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

export async function refreshCsrfToken() {
    const res = await fetch('/auth/csrf', {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            Accept: 'application/json',
        },
    });

    const data = await res.json().catch(() => ({}));
    const token = typeof data.csrf_token === 'string' ? data.csrf_token : '';
    if (!res.ok || !token) {
        throw new Error('Could not refresh CSRF token.');
    }

    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
        meta.setAttribute('content', token);
    }

    document.querySelectorAll('input[name="_token"]').forEach((input) => {
        input.value = token;
    });

    return token;
}

export async function syncLaravelSession(accessToken, redirect = '') {
    const postSession = (csrfToken) =>
        fetch('/auth/session', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                access_token: accessToken,
                redirect: redirect || null,
            }),
        });

    let res = await postSession(getCsrfToken());
    if (res.status === 419) {
        const freshToken = await refreshCsrfToken();
        res = await postSession(freshToken);
    }

    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const err = new Error(data.message || 'Unable to verify session with server.');
        err.status = res.status;
        throw err;
    }

    return data;
}

export async function signOutAll() {
    if (supabase) {
        await supabase.auth.signOut().catch(() => {});
    }

    const postLogout = (csrfToken) =>
        fetch('/auth/logout', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

    let res = await postLogout(getCsrfToken());
    if (res.status === 419) {
        const freshToken = await refreshCsrfToken().catch(() => '');
        if (freshToken) {
            res = await postLogout(freshToken);
        }
    }

    const data = await res.json().catch(() => ({}));
    window.location.href = data.redirect || '/login';
}

export function attachSessionAutoRefresh() {
    if (!supabase) return;

    supabase.auth.onAuthStateChange(async (event, session) => {
        if (event === 'TOKEN_REFRESHED' && session?.access_token) {
            try {
                await syncLaravelSession(session.access_token);
            } catch {
                // Non-fatal; middleware handles expired tokens on next navigation.
            }
        }
    });
}

export async function subscribeToOrderChanges({ userId = null, onInsert, onUpdate, onDelete, onStatus }) {
    if (!supabase) {
        onStatus?.('UNCONFIGURED');
        return () => {};
    }

    onStatus?.('CONNECTING');

    // Ensure session JWT is hydrated before opening Realtime WebSocket so RLS passes.
    const { data: sessionData } = await supabase.auth.getSession().catch(() => ({ data: null }));
    if (sessionData?.session?.access_token) {
        supabase.realtime.setAuth(sessionData.session.access_token);
    }

    const filterConfig = {
        event: '*',
        schema: 'public',
        table: 'ticket_registrations',
    };

    if (userId) {
        filterConfig.filter = `user_id=eq.${userId}`;
    }

    const channelName = userId ? `orders-user-${userId}` : 'orders-admin-all';
    const channel = supabase
        .channel(channelName)
        .on('postgres_changes', filterConfig, (payload) => {
            if (payload.errors && payload.errors.length > 0) {
                console.warn('Supabase Realtime payload error:', payload.errors);
                return;
            }
            if (payload.eventType === 'INSERT' && payload.new?.id) {
                onInsert?.(payload.new);
            } else if (payload.eventType === 'UPDATE' && payload.new?.id) {
                onUpdate?.(payload.new, payload.old);
            } else if (payload.eventType === 'DELETE' && payload.old?.id) {
                onDelete?.(payload.old);
            }
        })
        .subscribe((status) => {
            onStatus?.(status);
        });

    return () => {
        supabase.removeChannel(channel);
    };
}
