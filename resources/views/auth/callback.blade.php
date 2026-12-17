<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verifying Email — LANY Live in Jakarta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    @include('partials.app-styles')
    @vite(['resources/js/app.js'])
    <style>
        .cb-shell {
            min-height: calc(100vh - 56px);
            display: grid;
            place-items: center;
            padding: 32px 16px;
        }
        .cb-card {
            width: min(100%, 440px);
            background: var(--c-surface);
            border: 1px solid var(--c-border);
            border-radius: var(--radius-lg);
            padding: 32px 28px;
            text-align: center;
        }
        .cb-title {
            font-family: var(--font-display);
            font-size: 26px;
            margin-bottom: 10px;
        }
        .cb-desc {
            color: var(--c-text-2);
            font-size: 14px;
            margin-bottom: 22px;
        }
    </style>
</head>
<body data-page="callback" data-redirect="{{ $redirectTarget }}">
@include('partials.topbar')

<main class="cb-shell">
    <section class="cb-card">
        <p class="eyebrow">Supabase Verification</p>
        <h1 class="cb-title" id="callbackTitle">Verifying your email…</h1>
        <p class="cb-desc" id="callbackDesc">Please wait while we confirm your account and start your session.</p>
        <div id="callbackActions" hidden>
            <a href="{{ route('login') }}" class="btn-primary">Go to Sign In</a>
        </div>
    </section>
</main>
</body>
</html>
