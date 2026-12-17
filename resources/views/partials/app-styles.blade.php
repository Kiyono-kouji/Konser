<style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        --c-bg:          #111114;
        --c-surface:     #18181c;
        --c-surface-2:   #1e1e23;
        --c-border:      #2a2a30;
        --c-border-2:    #35353d;
        --c-text:        #f0f0f2;
        --c-text-2:      #9494a0;
        --c-text-3:      #6c6c7a;
        --c-accent:      #e8c46a;
        --c-accent-dim:  rgba(232, 196, 106, 0.12);
        --c-accent-muted:rgba(232, 196, 106, 0.06);
        --c-error:       #e05252;
        --c-warn:        #e8a84a;
        --c-success:     #4caf88;

        --radius-sm: 6px;
        --radius-md: 10px;
        --radius-lg: 14px;

        --font-sans:    'Inter', system-ui, sans-serif;
        --font-display: 'Playfair Display', Georgia, serif;
    }

    html { font-size: 16px; -webkit-font-smoothing: antialiased; }

    body {
        font-family: var(--font-sans);
        background: var(--c-bg);
        color: var(--c-text);
        line-height: 1.6;
        min-height: 100vh;
    }

    .wrapper {
        max-width: 1160px;
        margin-inline: auto;
        padding-inline: 24px;
    }

    .topbar-brand {
        display: flex;
        align-items: center;
        gap: 14px;
        text-decoration: none;
    }

    .brand-wordmark {
        font-family: var(--font-sans);
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 4px;
        color: var(--c-text);
    }

    .brand-sep {
        width: 1px;
        height: 16px;
        background: var(--c-border-2);
    }

    .brand-context {
        font-size: 12px;
        color: var(--c-text-2);
    }

    .page-head {
        background: var(--c-surface);
        border-bottom: 1px solid var(--c-border);
        padding: 32px 0;
    }

    .page-head-row {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .eyebrow {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: var(--c-accent);
        margin-bottom: 8px;
    }

    .page-title {
        font-family: var(--font-display);
        font-size: clamp(28px, 4vw, 40px);
        font-weight: 700;
        line-height: 1.1;
    }

    .page-subtitle {
        color: var(--c-text-2);
        font-size: 14px;
        margin-top: 6px;
    }

    .realtime-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 600;
        color: var(--c-text-2);
        background: var(--c-surface-2);
        border: 1px solid var(--c-border-2);
        padding: 6px 13px;
        border-radius: 999px;
    }

    .realtime-pill .dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--c-warn);
    }

    .realtime-pill.live {
        color: var(--c-success);
        border-color: rgba(76, 175, 136, 0.35);
        background: rgba(76, 175, 136, 0.08);
    }

    .realtime-pill.live .dot {
        background: var(--c-success);
        box-shadow: 0 0 0 3px rgba(76, 175, 136, 0.2);
    }

    .realtime-pill.error {
        color: var(--c-error);
        border-color: rgba(224, 82, 82, 0.35);
    }

    .realtime-pill.error .dot {
        background: var(--c-error);
    }

    .main-section {
        padding: 32px 0 64px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .stat-card {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: var(--radius-md);
        padding: 18px 20px;
    }

    .stat-label {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 1.4px;
        text-transform: uppercase;
        color: var(--c-text-3);
    }

    .stat-value {
        margin-top: 6px;
        font-size: 26px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: var(--c-text);
    }

    .text-accent { color: var(--c-accent); }
    .text-success { color: var(--c-success); }
    .text-warn { color: var(--c-warn); }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .badge-pending {
        color: var(--c-accent);
        background: rgba(232, 196, 106, 0.12);
        border: 1px solid rgba(232, 196, 106, 0.32);
    }

    .badge-accepted {
        color: var(--c-success);
        background: rgba(76, 175, 136, 0.12);
        border: 1px solid rgba(76, 175, 136, 0.32);
    }

    .badge-rejected {
        color: var(--c-error);
        background: rgba(224, 82, 82, 0.12);
        border: 1px solid rgba(224, 82, 82, 0.32);
    }

    .alert {
        padding: 13px 16px;
        border-radius: var(--radius-md);
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 18px;
        border: 1px solid var(--c-border-2);
        background: var(--c-surface-2);
    }

    .alert-error {
        border-color: rgba(224, 82, 82, 0.45);
        background: rgba(224, 82, 82, 0.1);
        color: #f6b0b0;
    }

    .alert-success {
        border-color: rgba(76, 175, 136, 0.45);
        background: rgba(76, 175, 136, 0.1);
        color: #9de2c5;
    }

    .btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 18px;
        background: var(--c-accent);
        color: var(--c-bg);
        border: none;
        border-radius: var(--radius-sm);
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: opacity 0.15s;
    }

    .btn-primary:hover { opacity: 0.9; }
    .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }

    .btn-ghost {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 15px;
        background: var(--c-surface-2);
        color: var(--c-text);
        border: 1px solid var(--c-border-2);
        border-radius: var(--radius-sm);
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: border-color 0.15s;
    }

    .btn-ghost:hover { border-color: var(--c-accent); }
    .btn-sm { padding: 6px 12px; font-size: 12px; }

    .field-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--c-text-2);
        margin-bottom: 6px;
    }

    .field-input {
        width: 100%;
        padding: 10px 13px;
        background: var(--c-surface-2);
        border: 1px solid var(--c-border-2);
        border-radius: var(--radius-sm);
        color: var(--c-text);
        font-family: inherit;
        font-size: 14px;
        transition: border-color 0.15s;
    }

    .field-input:focus {
        outline: none;
        border-color: var(--c-accent);
    }

    .pulse-new {
        animation: pulseHighlight 1.6s ease-out;
    }

    @keyframes pulseHighlight {
        0% { box-shadow: 0 0 0 2px rgba(232, 196, 106, 0.7); }
        100% { box-shadow: 0 0 0 0 rgba(232, 196, 106, 0); }
    }

    .toast-host {
        position: fixed;
        right: 20px;
        bottom: 20px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        z-index: 60;
        pointer-events: none;
    }

    .toast {
        padding: 11px 16px;
        background: var(--c-surface-2);
        border: 1px solid var(--c-border-2);
        border-left: 3px solid var(--c-accent);
        border-radius: var(--radius-sm);
        color: var(--c-text);
        font-size: 13px;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
        opacity: 0;
        transform: translateY(8px);
        transition: opacity 0.2s, transform 0.2s;
    }

    .toast.show { opacity: 1; transform: translateY(0); }
    .toast-success { border-left-color: var(--c-success); }
    .toast-error { border-left-color: var(--c-error); }

    @media (max-width: 640px) {
        .wrapper { padding-inline: 16px; }
    }
</style>
