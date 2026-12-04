<?php

namespace App\Services;

use Google\Client;
use Illuminate\Validation\ValidationException;

class GoogleIdTokenVerifier
{
    public function __construct(private ?\GuzzleHttp\ClientInterface $http = null)
    {
    }

    public function verify(string $credential): array
    {
        // https://developers.google.com/identity/gsi/web/guides/verify-google-id-token
        $client = new Client(['client_id' => config('google_auth.client_id')]);
        $client->setHttpClient($this->http ?? new \GuzzleHttp\Client(['timeout' => 10, 'connect_timeout' => 5]));
        $payload = $client->verifyIdToken($credential);

        if (!$payload || !in_array($payload['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
            || ($payload['aud'] ?? null) !== config('google_auth.client_id')
            || ($payload['exp'] ?? 0) <= time()) {
            throw ValidationException::withMessages(['credential' => 'Thông tin xác thực Google không hợp lệ.']);
        }

        return $payload;
    }
}
