<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class SepaySandboxAccountLookup
{
    public const ORIGIN = 'https://userapi-sandbox.sepay.vn';

    public function resolve(string $number, string $token): string
    {
        $key = 'sepay:sandbox-bank-account:'.hash('sha256', $number."\0".$token);

        try {
            $cached = Cache::get($key);
            if (is_string($cached)) {
                return $cached;
            }

            return Cache::lock($key.':lock', 25)->get(function () use ($number, $token, $key) {
                $cached = Cache::get($key);
                if (is_string($cached)) {
                    return $cached;
                }

                try {
                    $id = $this->findUniqueAccount($number, $token);
                } catch (\Exception $exception) {
                    Log::warning('SePay sandbox account lookup failed.', ['error_type' => get_class($exception)]);
                    $id = '';
                }
                Cache::put($key, $id, $id === '' ? 30 : 300);

                return $id;
            }) ?: '';
        } catch (\Exception $exception) {
            Log::warning('SePay sandbox account lookup cache is unavailable.', ['error_type' => get_class($exception)]);

            return '';
        }
    }

    private function findUniqueAccount(string $number, string $token): string
    {
        $id = '';

        // q is a provider-side substring filter, not an account identity check.
        for ($page = 1; $page <= 4; $page++) {
            $response = Http::acceptJson()->withToken($token)->connectTimeout(2)->timeout(4)
                ->withoutRedirecting()->get(self::ORIGIN.'/v2/bank-accounts', [
                    'q' => $number, 'per_page' => 100, 'page' => $page,
                ]);
            if (!$response->successful()) {
                Log::warning('SePay sandbox bank-account list request failed.', ['http_status' => $response->status()]);

                return '';
            }

            $body = $response->json();
            if (($body['status'] ?? null) !== 'success' || !is_array($body['data'] ?? null)
                || !array_is_list($body['data']) || !is_bool($body['meta']['pagination']['has_more'] ?? null)) {
                return '';
            }

            foreach ($body['data'] as $account) {
                if (!is_array($account) || ($account['account_number'] ?? null) !== $number) {
                    continue;
                }
                if ($id !== '' || !Str::isUuid($account['id'] ?? null)) {
                    return '';
                }
                $id = strtolower($account['id']);
            }

            if (!$body['meta']['pagination']['has_more']) {
                return $id;
            }
        }

        return '';
    }
}
