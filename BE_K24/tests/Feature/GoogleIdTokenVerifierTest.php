<?php

namespace Tests\Feature;

use App\Services\GoogleIdTokenVerifier;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GoogleIdTokenVerifierTest extends TestCase
{
    private static $key;
    private static array $jwk;

    protected function setUp(): void
    {
        parent::setUp();
        config(['google_auth.client_id' => 'test.apps.googleusercontent.com']);
        if (!self::$key) {
            self::$key = $this->rsaKey();
            $rsa = openssl_pkey_get_details(self::$key)['rsa'];
            self::$jwk = ['kty' => 'RSA', 'kid' => 'fixture-key', 'use' => 'sig', 'alg' => 'RS256',
                'n' => JWT::urlsafeB64Encode($rsa['n']), 'e' => JWT::urlsafeB64Encode($rsa['e'])];
        }
    }

    private function token(array $claims = [], $key = null): string
    {
        return JWT::encode(array_replace(['iss' => 'https://accounts.google.com',
            'aud' => 'test.apps.googleusercontent.com', 'iat' => time() - 10, 'exp' => time() + 3600,
            'sub' => 'fixture-subject', 'email' => 'fixture@example.invalid', 'email_verified' => true,
            'nonce' => 'fixture-nonce'], $claims), $key ?? self::$key, 'RS256', 'fixture-key');
    }

    private function rsaKey(): \OpenSSLAsymmetricKey
    {
        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        // XAMPP does not expose its OpenSSL config to CLI PHP automatically.
        $xamppConfig = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (is_file($xamppConfig)) {
            $options['config'] = $xamppConfig;
        }

        return openssl_pkey_new($options);
    }

    private function verifier(): GoogleIdTokenVerifier
    {
        $handler = new MockHandler([new Response(200, ['Content-Type' => 'application/json', 'Cache-Control' => 'max-age=3600'],
            json_encode(['keys' => [self::$jwk]]))]);

        return new GoogleIdTokenVerifier(new Client(['handler' => HandlerStack::create($handler)]));
    }

    public function test_valid_rsa_signature_and_expected_claims_are_accepted(): void
    {
        $claims = $this->verifier()->verify($this->token());
        $this->assertSame('fixture-subject', $claims['sub']);
    }

    public function test_wrong_audience_issuer_and_expired_tokens_are_rejected(): void
    {
        foreach ([['aud' => 'different-client'], ['iss' => 'https://attacker.invalid'], ['exp' => time() - 3600]] as $claims) {
            try {
                $this->verifier()->verify($this->token($claims));
                $this->fail('Invalid claims were accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_token_signed_by_another_key_is_rejected(): void
    {
        $otherKey = $this->rsaKey();
        $this->expectException(ValidationException::class);
        $this->verifier()->verify($this->token([], $otherKey));
    }
}
