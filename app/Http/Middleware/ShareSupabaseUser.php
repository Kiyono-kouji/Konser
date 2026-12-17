<?php

namespace App\Http\Middleware;

use App\Services\SupabaseAuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareSupabaseUser
{
    public function __construct(
        private readonly SupabaseAuthService $supabaseAuth
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = null;
        $bearer = $request->bearerToken();
        $sessionToken = $request->hasSession() ? $request->session()->get('sb_access_token') : null;
        $token = is_string($bearer) && $bearer !== '' ? $bearer : (is_string($sessionToken) ? $sessionToken : null);

        if ($token !== null && $token !== '') {
            $user = $this->supabaseAuth->getUserFromToken($token);

            if ($user === null && $request->hasSession() && $request->session()->has('sb_access_token')) {
                $request->session()->forget('sb_access_token');
            }
        }

        $request->attributes->set('supabase_user', $user);
        View::share('supabaseUser', $user);

        return $next($request);
    }
}
