import './bootstrap';
import {
    attachSessionAutoRefresh,
    getCsrfToken,
    isSupabaseConfigured,
    refreshCsrfToken,
    signOutAll,
    subscribeToOrderChanges,
    supabase,
    syncLaravelSession,
} from './supabase';

const TIER_NAMES = {
    vip: 'VIP — Blur Lounge Package',
    ga: 'Festival Ground — Free Standing',
    cat1: 'Tribune CAT 1 — Lower Bowl Seated',
    cat2: 'Tribune CAT 2 — Upper Bowl Seated',
};

const PAYMENT_NAMES = {
    bca_va: 'BCA Virtual Account',
    mandiri_va: 'Mandiri Virtual Account',
    qris: 'QRIS / E-Wallet',
    credit_card: 'Credit / Debit Card',
};

const STATUS_META = {
    pending: { label: 'Pending Review', className: 'badge badge-pending', note: 'Waiting for admin approval. Confirmation email will be sent once accepted.' },
    accepted: { label: 'Accepted & Confirmed', className: 'badge badge-accepted', note: 'Approved by admin. Your confirmation email has been sent.' },
    rejected: { label: 'Rejected', className: 'badge badge-rejected', note: 'This order was declined during review. Contact support if needed.' },
};

function formatIdr(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

function formatDate(isoString) {
    if (!isoString) return 'Just now';
    const d = new Date(isoString);
    if (Number.isNaN(d.getTime())) return 'Just now';
    return d.toLocaleString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function showToast(message, type = 'info') {
    const host = document.getElementById('toastHost');
    if (!host) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    host.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 250);
    }, 4500);
}

function updateRealtimePill(status) {
    const pill = document.getElementById('realtimePill');
    const text = document.getElementById('realtimeText');
    if (!pill || !text) return;

    pill.classList.remove('live', 'error');
    if (status === 'SUBSCRIBED') {
        pill.classList.add('live');
        text.textContent = 'Live';
    } else if (status === 'CHANNEL_ERROR' || status === 'TIMED_OUT' || status === 'UNCONFIGURED') {
        pill.classList.add('error');
        text.textContent = status === 'UNCONFIGURED' ? 'Offline' : 'Reconnecting';
    } else {
        text.textContent = 'Connecting…';
    }
}

function el(tag, className = '', text = null) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== null) node.textContent = text;
    return node;
}

/* ── Global Logout & Refresh ───────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    attachSessionAutoRefresh();

    document.querySelectorAll('[data-logout-btn]').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            btn.disabled = true;
            await signOutAll();
        });
    });

    const page = document.body.dataset.page;
    if (page === 'login') initLoginPage();
    if (page === 'callback') initCallbackPage();
    if (page === 'my-orders') initMyOrdersPage();
    if (page === 'admin-orders') initAdminOrdersPage();
});

/* ── Login & Signup Page ───────────────────────────────────────────── */
function initLoginPage() {
    const tabSignIn = document.getElementById('tabSignIn');
    const tabSignUp = document.getElementById('tabSignUp');
    const paneSignIn = document.getElementById('paneSignIn');
    const paneSignUp = document.getElementById('paneSignUp');
    const alertBox = document.getElementById('authAlert');
    const resendBox = document.getElementById('resendBox');
    const resendBtn = document.getElementById('resendBtn');
    const redirectInput = document.getElementById('redirectTarget');
    const redirectTarget = redirectInput ? redirectInput.value : '';
    let lastUnverifiedEmail = '';

    const setAlert = (message, kind = 'error') => {
        if (!alertBox) return;
        alertBox.textContent = message;
        alertBox.className = `alert alert-${kind}`;
        alertBox.hidden = !message;
    };

    const switchTab = (mode) => {
        const isIn = mode === 'signin';
        tabSignIn?.classList.toggle('active', isIn);
        tabSignUp?.classList.toggle('active', !isIn);
        tabSignIn?.setAttribute('aria-selected', String(isIn));
        tabSignUp?.setAttribute('aria-selected', String(!isIn));
        if (paneSignIn) paneSignIn.hidden = !isIn;
        if (paneSignUp) paneSignUp.hidden = isIn;
        setAlert('');
        if (resendBox) resendBox.hidden = true;
    };

    tabSignIn?.addEventListener('click', () => switchTab('signin'));
    tabSignUp?.addEventListener('click', () => switchTab('signup'));

    if (new URLSearchParams(window.location.search).get('mode') === 'login') {
        switchTab('signin');
    }

    document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-pw');
            const input = document.getElementById(targetId);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            const eye = btn.querySelector('.icon-eye');
            const eyeOff = btn.querySelector('.icon-eye-off');
            if (eye) {
                if (show) eye.setAttribute('hidden', '');
                else eye.removeAttribute('hidden');
            }
            if (eyeOff) {
                if (show) eyeOff.removeAttribute('hidden');
                else eyeOff.setAttribute('hidden', '');
            }
        });
    });

    if (!isSupabaseConfigured || !supabase) {
        setAlert('Supabase environment keys are missing. Check VITE_SUPABASE_URL and VITE_SUPABASE_ANON_KEY.', 'error');
        return;
    }

    const signInForm = document.getElementById('signInForm');
    signInForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        setAlert('');
        if (resendBox) resendBox.hidden = true;

        const email = document.getElementById('signinEmail')?.value.trim() || '';
        const password = document.getElementById('signinPassword')?.value || '';
        const submitBtn = document.getElementById('signInSubmit');

        if (!email || !password) {
            setAlert('Please enter your email and password.');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Signing in…';
        }

        try {
            const { data, error } = await supabase.auth.signInWithPassword({ email, password });
            if (error) {
                const lower = (error.message || '').toLowerCase();
                if (lower.includes('email not confirmed') || lower.includes('not verified')) {
                    lastUnverifiedEmail = email;
                    if (resendBox) resendBox.hidden = false;
                }
                throw error;
            }

            const accessToken = data?.session?.access_token;
            if (!accessToken) {
                throw new Error('No session token returned. Please verify your email first.');
            }

            const synced = await syncLaravelSession(accessToken, redirectTarget);
            window.location.href = synced.redirect || '/';
        } catch (err) {
            setAlert(err.message || 'Sign in failed.', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Sign In';
            }
        }
    });

    const signUpForm = document.getElementById('signUpForm');
    signUpForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        setAlert('');
        if (resendBox) resendBox.hidden = true;

        const fullName = document.getElementById('signupName')?.value.trim() || '';
        const email = document.getElementById('signupEmail')?.value.trim() || '';
        const password = document.getElementById('signupPassword')?.value || '';
        const confirm = document.getElementById('signupPasswordConfirm')?.value || '';
        const submitBtn = document.getElementById('signUpSubmit');

        if (fullName.length < 2) {
            setAlert('Full name must be at least 2 characters.');
            return;
        }
        if (password.length < 8) {
            setAlert('Password must be at least 8 characters.');
            return;
        }
        if (password !== confirm) {
            setAlert('Passwords do not match.');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating account…';
        }

        try {
            const callbackUrl = new URL('/auth/callback', window.location.origin);
            if (redirectTarget) callbackUrl.searchParams.set('redirect', redirectTarget);

            const { data, error } = await supabase.auth.signUp({
                email,
                password,
                options: {
                    emailRedirectTo: callbackUrl.toString(),
                    data: { full_name: fullName },
                },
            });

            if (error) throw error;

            if (data?.session?.access_token && data?.user?.email_confirmed_at) {
                const synced = await syncLaravelSession(data.session.access_token, redirectTarget);
                window.location.href = synced.redirect || '/';
                return;
            }

            lastUnverifiedEmail = email;
            setAlert(
                `Account created! We sent a verification link to ${email}. Click the link in your inbox, then sign in.`,
                'success'
            );
            if (resendBox) resendBox.hidden = false;
            signUpForm.reset();
        } catch (err) {
            setAlert(err.message || 'Could not create account.', 'error');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Create Account';
            }
        }
    });

    resendBtn?.addEventListener('click', async () => {
        const email = lastUnverifiedEmail || document.getElementById('signinEmail')?.value.trim() || '';
        if (!email) {
            setAlert('Enter your email above first so we know where to resend.');
            return;
        }

        resendBtn.disabled = true;
        try {
            const callbackUrl = new URL('/auth/callback', window.location.origin);
            const { error } = await supabase.auth.resend({
                type: 'signup',
                email,
                options: { emailRedirectTo: callbackUrl.toString() },
            });
            if (error) throw error;
            setAlert(`Verification email re-sent to ${email}.`, 'success');
        } catch (err) {
            setAlert(err.message || 'Could not resend verification email.', 'error');
        } finally {
            resendBtn.disabled = false;
        }
    });
}

/* ── Email Verification Callback Page ──────────────────────────────── */
async function initCallbackPage() {
    const statusTitle = document.getElementById('callbackTitle');
    const statusDesc = document.getElementById('callbackDesc');
    const fallbackActions = document.getElementById('callbackActions');
    const redirectTarget = document.body.dataset.redirect || '/tickets';

    if (!isSupabaseConfigured || !supabase) {
        if (statusTitle) statusTitle.textContent = 'Configuration Missing';
        if (statusDesc) statusDesc.textContent = 'Supabase client keys are missing in .env.';
        if (fallbackActions) fallbackActions.hidden = false;
        return;
    }

    try {
        const params = new URLSearchParams(window.location.search);
        const errorDesc = params.get('error_description');
        if (errorDesc) {
            throw new Error(errorDesc);
        }

        const code = params.get('code');
        if (code) {
            const { error } = await supabase.auth.exchangeCodeForSession(code);
            if (error) throw error;
        }

        const { data, error } = await supabase.auth.getSession();
        if (error) throw error;

        const accessToken = data?.session?.access_token;
        if (!accessToken) {
            if (statusTitle) statusTitle.textContent = 'Email Verified';
            if (statusDesc) statusDesc.textContent = 'Your email is confirmed. Please sign in to continue.';
            if (fallbackActions) fallbackActions.hidden = false;
            return;
        }

        if (statusTitle) statusTitle.textContent = 'Email Verified!';
        if (statusDesc) statusDesc.textContent = 'Signing you in and loading your tickets…';

        const synced = await syncLaravelSession(accessToken, redirectTarget);
        window.location.href = synced.redirect || redirectTarget;
    } catch (err) {
        if (statusTitle) statusTitle.textContent = 'Verification Issue';
        if (statusDesc) statusDesc.textContent = err.message || 'The verification link may have expired. Please sign in or request a new link.';
        if (fallbackActions) fallbackActions.hidden = false;
    }
}

/* ── User "My Orders" Realtime Page ────────────────────────────────── */
function initMyOrdersPage() {
    const userId = document.body.dataset.userId || '';
    const listEl = document.getElementById('ordersList');
    const emptyEl = document.getElementById('ordersEmpty');

    const updateMyStats = () => {
        const cards = listEl ? Array.from(listEl.querySelectorAll('[data-order-card]')) : [];
        let pending = 0;
        let accepted = 0;
        cards.forEach((c) => {
            const st = c.dataset.status;
            if (st === 'pending') pending += 1;
            if (st === 'accepted') accepted += 1;
        });
        const totalEl = document.getElementById('statTotal');
        const pendingEl = document.getElementById('statPending');
        const acceptedEl = document.getElementById('statAccepted');
        if (totalEl) totalEl.textContent = String(cards.length);
        if (pendingEl) pendingEl.textContent = String(pending);
        if (acceptedEl) acceptedEl.textContent = String(accepted);
        if (emptyEl) emptyEl.hidden = cards.length > 0;
    };

    const buildUserOrderCard = (order) => {
        const statusKey = STATUS_META[order.status] ? order.status : 'pending';
        const meta = STATUS_META[statusKey];

        const card = el('article', 'order-card pulse-new');
        card.id = `order-${order.id}`;
        card.dataset.orderCard = '1';
        card.dataset.orderId = String(order.id);
        card.dataset.status = statusKey;

        const head = el('div', 'order-card-head');
        const left = el('div');
        left.appendChild(el('div', 'order-id', `ORDER #${order.id}`));
        left.appendChild(el('h2', 'order-title', TIER_NAMES[order.ticket_tier] || String(order.ticket_tier || '').toUpperCase()));
        left.appendChild(el('div', 'order-date', `Placed ${formatDate(order.created_at)}`));

        const badge = el('span', meta.className, meta.label);
        badge.dataset.statusBadge = '1';

        head.append(left, badge);

        const body = el('div', 'order-card-body');
        const grid = el('dl', 'order-meta-grid');

        const addMeta = (label, value, strong = false) => {
            const wrap = el('div', 'order-meta-item');
            wrap.appendChild(el('dt', '', label));
            wrap.appendChild(el('dd', strong ? 'text-accent' : '', value));
            grid.appendChild(wrap);
        };

        addMeta('Quantity', `${order.ticket_quantity} ticket(s)`);
        addMeta('Payment', PAYMENT_NAMES[order.payment_method] || String(order.payment_method || ''));
        addMeta('Attendee', String(order.buyer_name || ''));
        addMeta('Email', String(order.buyer_email || ''));
        addMeta('Phone / WhatsApp', String(order.buyer_phone || ''));
        const idNum = String(order.identity_number || '');
        const maskedId = idNum.length > 4 ? '*'.repeat(idNum.length - 4) + idNum.slice(-4) : idNum;
        addMeta('KTP / Passport', maskedId);
        addMeta('City', order.buyer_city ? String(order.buyer_city) : '—');
        addMeta('Promo / Referral', order.promo_code ? String(order.promo_code) : '—', Boolean(order.promo_code));
        addMeta('Total Paid', formatIdr(order.total), true);

        const note = el('p', 'order-status-note', meta.note);
        note.dataset.statusNote = '1';

        const foot = el('div', 'order-card-foot');
        const link = el('a', 'btn-ghost btn-sm', 'View Receipt');
        link.href = `/registration/success/${order.public_id || order.id}`;
        foot.appendChild(link);

        body.append(grid);
        if (order.special_notes) {
            const notesBox = el('div', 'order-notes-box');
            notesBox.appendChild(el('strong', '', 'Special Requests'));
            notesBox.appendChild(document.createTextNode(String(order.special_notes)));
            body.appendChild(notesBox);
        }
        body.append(note, foot);
        card.append(head, body);
        return card;
    };

    subscribeToOrderChanges({
        userId,
        onStatus: updateRealtimePill,
        onInsert: (order) => {
            if (!order?.id || !listEl || document.getElementById(`order-${order.id}`)) return;
            listEl.prepend(buildUserOrderCard(order));
            updateMyStats();
            showToast(`Order #${order.id} created.`, 'success');
        },
        onUpdate: (order) => {
            const card = document.getElementById(`order-${order.id}`);
            if (!card) return;
            const statusKey = STATUS_META[order.status] ? order.status : 'pending';
            const meta = STATUS_META[statusKey];

            card.dataset.status = statusKey;
            const badge = card.querySelector('[data-status-badge]');
            if (badge) {
                badge.className = meta.className;
                badge.textContent = meta.label;
            }
            const note = card.querySelector('[data-status-note]');
            if (note) note.textContent = meta.note;

            card.classList.remove('pulse-new');
            void card.offsetWidth;
            card.classList.add('pulse-new');

            updateMyStats();
            showToast(
                `Order #${order.id} updated to ${meta.label}.`,
                statusKey === 'accepted' ? 'success' : statusKey === 'rejected' ? 'error' : 'info'
            );
        },
    });
}

/* ── Admin Orders Console Realtime Page ────────────────────────────── */
function initAdminOrdersPage() {
    const tbody = document.getElementById('adminOrdersBody');
    const emptyRow = document.getElementById('adminEmptyRow');
    const filterStatus = document.body.dataset.statusFilter || 'all';

    const updateAdminStats = () => {
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('[data-order-row]'));
        let pending = 0;
        let accepted = 0;
        let rejected = 0;
        let revenue = 0;

        rows.forEach((row) => {
            const st = row.dataset.status;
            const total = Number(row.dataset.total || 0);
            if (st === 'pending') pending += 1;
            if (st === 'accepted') {
                accepted += 1;
                revenue += total;
            }
            if (st === 'rejected') rejected += 1;
        });

        // Only update visible table counters accurately when viewing 'all'
        if (filterStatus === 'all') {
            const setTxt = (id, v) => {
                const node = document.getElementById(id);
                if (node) node.textContent = v;
            };
            setTxt('adminStatTotal', String(rows.length));
            setTxt('adminStatPending', String(pending));
            setTxt('adminStatAccepted', String(accepted));
            setTxt('adminStatRevenue', formatIdr(revenue));
        }

        if (emptyRow) emptyRow.hidden = rows.length > 0;
    };

    const createActionForm = (orderId, action, label, btnClass) => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/admin/orders/${orderId}/${action}`;
        form.className = 'inline-form';
        form.dataset.adminActionForm = action;

        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = getCsrfToken();

        const method = document.createElement('input');
        method.type = 'hidden';
        method.name = '_method';
        method.value = 'PATCH';

        const btn = el('button', btnClass, label);
        btn.type = 'submit';

        form.append(csrf, method, btn);
        return form;
    };

    const renderActionCell = (cell, order) => {
        cell.replaceChildren();
        if (order.status === 'pending') {
            const wrap = el('div', 'action-pair');
            wrap.appendChild(createActionForm(order.id, 'accept', 'Accept', 'btn-accept'));
            wrap.appendChild(createActionForm(order.id, 'reject', 'Reject', 'btn-reject'));
            cell.appendChild(wrap);
            bindActionForms(cell);
        } else {
            const meta = el('div', 'reviewed-meta');
            meta.textContent = order.reviewed_by
                ? `By ${order.reviewed_by}`
                : `Marked ${order.status}`;
            cell.appendChild(meta);
        }
    };

    const buildAdminRow = (order) => {
        const statusKey = STATUS_META[order.status] ? order.status : 'pending';
        const meta = STATUS_META[statusKey];

        const tr = document.createElement('tr');
        tr.id = `admin-order-${order.id}`;
        tr.className = 'pulse-new';
        tr.dataset.orderRow = '1';
        tr.dataset.orderId = String(order.id);
        tr.dataset.status = statusKey;
        tr.dataset.total = String(order.total || 0);

        const tdId = el('td', 'mono');
        tdId.appendChild(el('strong', '', `#${order.id}`));
        tdId.appendChild(el('div', 'sub-cell', formatDate(order.created_at)));

        const tdBuyer = el('td');
        tdBuyer.appendChild(el('div', 'buyer-name', String(order.buyer_name || '')));
        tdBuyer.appendChild(el('div', 'sub-cell', String(order.buyer_email || '')));
        tdBuyer.appendChild(el('div', 'sub-cell', String(order.buyer_phone || '')));
        const idCity = `ID: ${order.identity_number || ''}${order.buyer_city ? ` • ${order.buyer_city}` : ''}`;
        tdBuyer.appendChild(el('div', 'sub-cell', idCity));

        const tdTicket = el('td');
        tdTicket.appendChild(el('div', '', TIER_NAMES[order.ticket_tier] || String(order.ticket_tier || '')));
        tdTicket.appendChild(el('div', 'sub-cell', `${order.ticket_quantity} × • ${PAYMENT_NAMES[order.payment_method] || order.payment_method}`));
        if (order.promo_code) {
            tdTicket.appendChild(el('span', 'promo-tag', `Code: ${order.promo_code}`));
        }
        if (order.special_notes) {
            tdTicket.appendChild(el('div', 'notes-cell', `Note: ${order.special_notes}`));
        }

        const tdTotal = el('td', 'mono text-accent');
        tdTotal.appendChild(document.createTextNode(formatIdr(order.total)));
        const subEl = el('div', 'sub-cell', `Sub ${formatIdr(order.subtotal)}`);
        subEl.style.color = 'var(--c-text-3)';
        tdTotal.appendChild(subEl);

        const tdStatus = el('td');
        const badge = el('span', meta.className, meta.label);
        badge.dataset.statusBadge = '1';
        tdStatus.appendChild(badge);

        const tdAction = el('td');
        tdAction.dataset.actionCell = '1';
        renderActionCell(tdAction, order);

        tr.append(tdId, tdBuyer, tdTicket, tdTotal, tdStatus, tdAction);
        return tr;
    };

    const bindActionForms = (scope = document) => {
        scope.querySelectorAll('[data-admin-action-form]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const action = form.dataset.adminActionForm;
                const btn = form.querySelector('button[type="submit"]');
                const row = form.closest('[data-order-row]');
                const allBtns = row ? row.querySelectorAll('button') : [];

                if (action === 'reject' && !window.confirm('Reject this ticket order?')) {
                    return;
                }

                allBtns.forEach((b) => {
                    b.disabled = true;
                });
                if (btn) btn.textContent = action === 'accept' ? 'Accepting…' : 'Rejecting…';

                try {
                    const sendPatch = (csrfToken) =>
                        fetch(form.action, {
                            method: 'PATCH',
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });

                    let res = await sendPatch(getCsrfToken());
                    if (res.status === 419) {
                        const freshToken = await refreshCsrfToken();
                        res = await sendPatch(freshToken);
                    }
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        throw new Error(data.message || 'Action failed.');
                    }

                    if (data.order && row) {
                        const statusKey = data.order.status;
                        const meta = STATUS_META[statusKey] || STATUS_META.pending;
                        row.dataset.status = statusKey;
                        const badge = row.querySelector('[data-status-badge]');
                        if (badge) {
                            badge.className = meta.className;
                            badge.textContent = meta.label;
                        }
                        const actionCell = row.querySelector('[data-action-cell]');
                        if (actionCell) renderActionCell(actionCell, data.order);
                        updateAdminStats();
                    }

                    showToast(data.message || 'Order updated.', 'success');
                } catch (err) {
                    showToast(err.message || 'Could not update order.', 'error');
                    allBtns.forEach((b) => {
                        b.disabled = false;
                    });
                    if (btn) btn.textContent = action === 'accept' ? 'Accept' : 'Reject';
                }
            });
        });
    };

    bindActionForms(document);

    subscribeToOrderChanges({
        onStatus: updateRealtimePill,
        onInsert: (order) => {
            if (!order?.id || !tbody || document.getElementById(`admin-order-${order.id}`)) return;
            if (filterStatus !== 'all' && filterStatus !== order.status) {
                showToast(`New order #${order.id} received (${order.buyer_name}).`, 'info');
                return;
            }
            tbody.prepend(buildAdminRow(order));
            updateAdminStats();
            showToast(`New order #${order.id} from ${order.buyer_name}`, 'info');
        },
        onUpdate: (order) => {
            const row = document.getElementById(`admin-order-${order.id}`);
            if (!row) return;
            const statusKey = STATUS_META[order.status] ? order.status : 'pending';
            const meta = STATUS_META[statusKey];
            row.dataset.status = statusKey;

            const badge = row.querySelector('[data-status-badge]');
            if (badge) {
                badge.className = meta.className;
                badge.textContent = meta.label;
            }
            const actionCell = row.querySelector('[data-action-cell]');
            if (actionCell) renderActionCell(actionCell, order);

            row.classList.remove('pulse-new');
            void row.offsetWidth;
            row.classList.add('pulse-new');
            updateAdminStats();
        },
    });
}
