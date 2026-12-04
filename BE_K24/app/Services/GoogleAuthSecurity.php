<?php

namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class GoogleAuthSecurity
{
    public const SESSION_COOKIE = 'cinema_client_session';
    public const CHALLENGE_COOKIE = 'cinema_google_challenge';

    public static function trustedRequest(Request $request): bool
    {
        $origin = $request->headers->get('Origin');
        if ($origin !== null) {
            return in_array($origin, config('google_auth.allowed_origins', []), true)
                || $origin === $request->getSchemeAndHttpHost();
        }

        return $request->headers->get('Sec-Fetch-Site') === 'same-origin';
    }

    public static function cookie(string $name, string $value, int $minutes): Cookie
    {
        $sameSite = config('google_auth.cookie_same_site', 'lax');
        if (!in_array($sameSite, ['lax', 'strict', 'none'], true)) {
            $sameSite = 'lax';
        }

        return Cookie::create($name)->withValue($value)->withPath('/api/client')
            ->withExpires(now()->addMinutes($minutes)->getTimestamp())
            ->withSecure($sameSite === 'none' || config('google_auth.cookie_secure', false))
            ->withHttpOnly(true)->withSameSite($sameSite);
    }

    public static function expiredCookie(string $name): Cookie
    {
        return self::cookie($name, '', -60);
    }
}
