<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClientGoogleCors
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->is('api/client/*') || !config('google_auth.client_id')
            || !in_array($request->header('Origin'), config('google_auth.allowed_origins', []), true)) {
            return $next($request);
        }

        $original = config('cors');
        config(['cors.allowed_origins' => config('google_auth.allowed_origins', []),
            'cors.allowed_origins_patterns' => [], 'cors.supports_credentials' => true]);
        try {
            return $next($request);
        } finally {
            config(['cors' => $original]);
        }
    }
}
