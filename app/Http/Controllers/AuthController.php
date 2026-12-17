<?php

namespace App\Http\Controllers;

use App\Services\SupabaseAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        $user = $request->attributes->get('supabase_user');
        $redirect = $this->sanitizeRedirect($request->query('redirect'));

        if (is_array($user) && ! empty($user['is_verified'])) {
            return redirect()->to($redirect ?? ($user['is_admin'] ? route('admin.orders.index') : route('orders.index')));
        }

        return view('auth.login', [
            'redirectTarget' => $redirect,
        ]);
    }

    public function callback(Request $request): View
    {
        return view('auth.callback', [
            'redirectTarget' => $this->sanitizeRedirect($request->query('redirect')) ?? route('tickets'),
        ]);
    }

    public function csrfToken(): JsonResponse
    {
        return response()
            ->json(['csrf_token' => csrf_token()])
            ->header('Cache-Control', 'no-store');
    }

    public function syncSession(Request $request, SupabaseAuthService $supabaseAuth): JsonResponse
    {
        $validated = $request->validate([
            'access_token' => ['required', 'string', 'min:20', 'max:4096'],
            'redirect' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $supabaseAuth->getUserFromToken($validated['access_token']);
        if ($user === null) {
            return response()->json([
                'message' => 'Invalid or expired Supabase session. Please sign in again.',
            ], 401);
        }

        if (! $user['is_verified']) {
            return response()->json([
                'message' => 'Please verify your email address before signing in.',
            ], 403);
        }

        $request->session()->regenerate();
        $request->session()->put('sb_access_token', $validated['access_token']);

        $safeRedirect = $this->sanitizeRedirect($validated['redirect'] ?? null);
        $defaultRedirect = $user['is_admin']
            ? route('admin.orders.index', absolute: false)
            : route('tickets', absolute: false);

        return response()->json([
            'ok' => true,
            'user' => [
                'email' => $user['email'],
                'is_admin' => $user['is_admin'],
            ],
            'redirect' => $safeRedirect ?? $defaultRedirect,
        ]);
    }

    public function logout(Request $request, SupabaseAuthService $supabaseAuth): JsonResponse|RedirectResponse
    {
        $token = $request->session()->get('sb_access_token');
        if (is_string($token) && $token !== '') {
            $supabaseAuth->forgetToken($token);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('login', absolute: false),
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'You have been signed out.');
    }

    private function sanitizeRedirect(mixed $redirect): ?string
    {
        if (! is_string($redirect)) {
            return null;
        }

        $redirect = trim($redirect);
        if ($redirect === '' || str_contains($redirect, '\\') || preg_match('/[\r\n\0]/', $redirect)) {
            return null;
        }

        // Allow only internal relative paths starting with a single '/'.
        if (! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            return null;
        }

        return $redirect;
    }
}
