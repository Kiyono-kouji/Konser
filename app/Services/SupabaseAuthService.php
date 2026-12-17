<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SupabaseAuthService
{
    private const CACHE_TTL_SECONDS = 300;

    /**
     * Verify a Supabase access token against /auth/v1/user and return normalized user details.
     */
    public function getUserFromToken(string $accessToken): ?array
    {
        $token = trim($accessToken);
        if ($token === '' || strlen($token) > 4096) {
            return null;
        }

        $payload = $this->decodeJwtPayload($token);
        $exp = isset($payload['exp']) && is_numeric($payload['exp']) ? (int) $payload['exp'] : null;
        if ($exp !== null && $exp <= time()) {
            return null;
        }

        $cacheKey = $this->cacheKey($token);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $url = rtrim((string) config('services.supabase.url'), '/');
        $anonKey = (string) config('services.supabase.anon_key');
        if ($url === '' || $anonKey === '') {
            return null;
        }

        $response = Http::timeout(8)
            ->acceptJson()
            ->withHeaders([
                'apikey' => $anonKey,
                'Authorization' => 'Bearer ' . $token,
            ])
            ->get($url . '/auth/v1/user');

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();
        if (! is_array($data)) {
            return null;
        }

        $id = $data['id'] ?? null;
        $email = $data['email'] ?? null;
        if (! is_string($id) || ! preg_match('/^[0-9a-fA-F-]{36}$/', $id) || ! is_string($email) || $email === '') {
            return null;
        }

        $confirmedAt = $data['email_confirmed_at'] ?? $data['confirmed_at'] ?? null;
        $appMetadata = is_array($data['app_metadata'] ?? null) ? $data['app_metadata'] : [];
        $userMetadata = is_array($data['user_metadata'] ?? null) ? $data['user_metadata'] : [];

        // Role must only come from server-managed app_metadata, never user-editable user_metadata.
        $role = isset($appMetadata['role']) && is_string($appMetadata['role'])
            ? strtolower(trim($appMetadata['role']))
            : 'user';

        $fullName = isset($userMetadata['full_name']) && is_string($userMetadata['full_name'])
            ? trim($userMetadata['full_name'])
            : null;

        $user = [
            'id' => $id,
            'email' => $email,
            'email_confirmed_at' => is_string($confirmedAt) ? $confirmedAt : null,
            'is_verified' => ! empty($confirmedAt),
            'role' => $role,
            'is_admin' => $role === 'admin',
            'full_name' => $fullName !== '' ? $fullName : null,
        ];

        $ttl = $exp !== null
            ? max(1, min(self::CACHE_TTL_SECONDS, $exp - time()))
            : self::CACHE_TTL_SECONDS;

        Cache::put($cacheKey, $user, $ttl);

        return $user;
    }

    public function forgetToken(string $accessToken): void
    {
        $token = trim($accessToken);
        if ($token !== '') {
            Cache::forget($this->cacheKey($token));
        }
    }

    private function cacheKey(string $token): string
    {
        return 'supabase_user:' . hash('sha256', $token);
    }

    private function decodeJwtPayload(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $padded = strtr($parts[1], '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);
        if ($decoded === false) {
            return null;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload) ? $payload : null;
    }
}
