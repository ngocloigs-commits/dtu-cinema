<?php

namespace App\Http\Middleware;

use App\Models\KhachHang;
use App\Services\GoogleAuthSecurity;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class ClientCookieAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->is('api/client/*')) {
            return $next($request);
        }

        $cookieToken = $request->cookie(GoogleAuthSecurity::SESSION_COOKIE);
        $isGoogleAuth = $request->is('api/client/auth/google', 'api/client/auth/google/*');
        $passwordLogin = $request->is('api/client/dang-nhap');
        $bearer = $request->bearerToken();
        $usesCookie = is_string($cookieToken) && $cookieToken !== ''
            && (!$bearer || in_array($bearer, ['null', 'undefined'], true))
            && !$isGoogleAuth && !$passwordLogin;

        if (($isGoogleAuth || ($usesCookie && !$request->isMethodSafe()))
            && (!GoogleAuthSecurity::trustedRequest($request) || $request->header('X-Requested-With') !== 'XMLHttpRequest')) {
            return response()->json(['status' => false, 'message' => 'Yêu cầu đăng nhập không hợp lệ.'], 403);
        }

        if ($usesCookie) {
            $request->headers->set('Authorization', 'Bearer '.$cookieToken);
        }

        $response = $next($request);
        if ($isGoogleAuth) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
        $data = method_exists($response, 'getData') ? $response->getData(true) : [];
        $logout = $request->is('api/client/dang-xuat', 'api/client/dang-xuat-all');
        if ($logout || ($passwordLogin && !empty($data['status']))) {
            if ($passwordLogin && $cookieToken) {
                $token = PersonalAccessToken::findToken($cookieToken);
                if ($token && $token->name === 'google_client' && $token->tokenable instanceof KhachHang) {
                    $token->delete();
                }
            }
            $response->headers->setCookie(GoogleAuthSecurity::expiredCookie(GoogleAuthSecurity::SESSION_COOKIE));
        }

        return $response;
    }
}
