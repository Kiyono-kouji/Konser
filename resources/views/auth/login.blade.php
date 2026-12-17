<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign In — LANY Live in Jakarta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,400&display=swap" rel="stylesheet">
    @include('partials.app-styles')
    @vite(['resources/js/app.js'])
    <style>
        .auth-shell {
            min-height: calc(100vh - 56px);
            display: grid;
            place-items: center;
            padding: 40px 16px 64px;
        }

        .auth-card {
            width: min(100%, 440px);
            background: var(--c-surface);
            border: 1px solid var(--c-border);
            border-radius: var(--radius-lg);
            overflow: hidden;
        }

        .auth-accent {
            height: 4px;
            background: var(--c-accent);
        }

        .auth-header {
            padding: 28px 28px 22px;
            border-bottom: 1px solid var(--c-border);
        }

        .auth-title {
            font-family: var(--font-display);
            font-size: 28px;
            line-height: 1.15;
            margin-bottom: 6px;
        }

        .auth-desc {
            font-size: 13px;
            color: var(--c-text-2);
        }

        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-bottom: 1px solid var(--c-border);
            background: var(--c-surface-2);
        }

        .auth-tab {
            padding: 13px 16px;
            border: none;
            background: transparent;
            color: var(--c-text-2);
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: color 0.15s, border-color 0.15s;
        }

        .auth-tab.active {
            color: var(--c-accent);
            border-bottom-color: var(--c-accent);
            background: var(--c-surface);
        }

        .auth-body {
            padding: 26px 28px 28px;
        }

        .auth-field {
            margin-bottom: 16px;
        }

        .pw-wrap {
            position: relative;
        }

        .pw-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background: transparent;
            border: none;
            border-radius: var(--radius-sm);
            color: var(--c-text-2);
            cursor: pointer;
            padding: 0;
            transition: color 0.15s;
        }

        .pw-toggle:hover { color: var(--c-accent); }
        .pw-toggle svg { width: 17px; height: 17px; display: block; pointer-events: none; }
        .pw-toggle svg[hidden] { display: none !important; }

        .resend-box {
            margin-bottom: 16px;
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            border: 1px solid rgba(232, 196, 106, 0.35);
            background: var(--c-accent-muted);
            font-size: 12px;
            color: var(--c-text-2);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .resend-box[hidden] { display: none; }
    </style>
</head>
<body data-page="login">
@include('partials.topbar')

<main class="auth-shell">
    <section class="auth-card" aria-labelledby="authHeading">
        <div class="auth-accent"></div>
        <header class="auth-header">
            <p class="eyebrow">LANY / Jakarta Account</p>
            <h1 class="auth-title" id="authHeading">Sign in to your pass</h1>
            <p class="auth-desc">Order tickets, track approval status in real time, and view receipts.</p>
        </header>

        <div class="auth-tabs" id="authTabs" role="tablist" aria-label="Authentication mode">
            <button type="button" id="tabSignIn" class="auth-tab active" role="tab" aria-selected="true">
                Sign In
            </button>
            <button type="button" id="tabSignUp" class="auth-tab" role="tab" aria-selected="false">
                Create Account
            </button>
        </div>

        <div class="auth-body">
            <input type="hidden" id="redirectTarget" value="{{ $redirectTarget ?? '' }}">

            @if (session('error'))
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            @endif
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            <div id="authAlert" class="alert" role="alert" hidden></div>

            <div id="resendBox" class="resend-box" hidden>
                <span>Didn't receive the verification link?</span>
                <button type="button" id="resendBtn" class="btn-ghost btn-sm">Resend Email</button>
            </div>

            <div id="paneSignIn" role="tabpanel">
                <form id="signInForm" novalidate>
                    <div class="auth-field">
                        <label class="field-label" for="signinEmail">Email Address</label>
                        <input class="field-input" type="email" id="signinEmail" autocomplete="email" placeholder="you@example.com" required>
                    </div>
                    <div class="auth-field">
                        <label class="field-label" for="signinPassword">Password</label>
                        <div class="pw-wrap">
                            <input class="field-input" type="password" id="signinPassword" autocomplete="current-password" placeholder="Enter your password" required style="padding-right: 44px;">
                            <button type="button" class="pw-toggle" data-toggle-pw="signinPassword" aria-label="Show password" aria-pressed="false">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" id="signInSubmit" class="btn-primary" style="width: 100%; padding: 13px;">
                        Sign In
                    </button>
                </form>
            </div>

            <div id="paneSignUp" role="tabpanel" hidden>
                <form id="signUpForm" novalidate>
                    <div class="auth-field">
                        <label class="field-label" for="signupName">Full Name</label>
                        <input class="field-input" type="text" id="signupName" autocomplete="name" placeholder="e.g. Alex Rivera" required>
                    </div>
                    <div class="auth-field">
                        <label class="field-label" for="signupEmail">Email Address</label>
                        <input class="field-input" type="email" id="signupEmail" autocomplete="email" placeholder="you@example.com" required>
                    </div>
                    <div class="auth-field">
                        <label class="field-label" for="signupPassword">Password (min 8 characters)</label>
                        <div class="pw-wrap">
                            <input class="field-input" type="password" id="signupPassword" autocomplete="new-password" minlength="8" placeholder="Create a strong password" required style="padding-right: 44px;">
                            <button type="button" class="pw-toggle" data-toggle-pw="signupPassword" aria-label="Show password" aria-pressed="false">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="auth-field">
                        <label class="field-label" for="signupPasswordConfirm">Confirm Password</label>
                        <div class="pw-wrap">
                            <input class="field-input" type="password" id="signupPasswordConfirm" autocomplete="new-password" minlength="8" placeholder="Repeat password" required style="padding-right: 44px;">
                            <button type="button" class="pw-toggle" data-toggle-pw="signupPasswordConfirm" aria-label="Show confirm password" aria-pressed="false">
                                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" id="signUpSubmit" class="btn-primary" style="width: 100%; padding: 13px;">
                        Create Account &amp; Send Verification
                    </button>
                </form>
            </div>
        </div>
    </section>
</main>
</body>
</html>
