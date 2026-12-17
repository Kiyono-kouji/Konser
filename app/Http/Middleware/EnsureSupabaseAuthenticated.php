<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupabaseAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->attributes->get('supabase_user');

        if (! is_array($user) || empty($user['is_verified'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Authentication with a verified email is required.',
                ], 401);
            }

            return redirect()
                ->route('login', ['redirect' => $request->getRequestUri()])
                ->with('error', 'Please sign in with a verified account to continue.');
        }

        return $next($request);
    }
}
