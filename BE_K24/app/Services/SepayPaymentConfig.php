<?php

namespace App\Services;

use App\Models\DonHang;
use Illuminate\Support\Str;

final class SepayPaymentConfig
{
    public const OFF = 'off';
    public const SANDBOX = 'sandbox';
    public const LIVE = 'live';

    public static function mode(): string
    {
        $mode = config('services.sepay.mode');

        return in_array($mode, [self::SANDBOX, self::LIVE], true) ? $mode : self::OFF;
    }

    public static function enabled(): bool
    {
        return self::configured() && Str::isUuid(self::bankAccountId());
    }

    public static function configured(): bool
    {
        $mode = self::mode();

        if (!config('services.sepay.checkout_enabled') || $mode === self::OFF || self::apiBaseUrl() === null
            || ($mode === self::SANDBOX && !config('services.sepay.demo_catalog'))
            || self::token() === '' || strlen(self::webhookSecret()) < 32
            || !preg_match('/\A[0-9]{1,34}\z/', self::account())) {
            return false;
        }

        return $mode !== self::LIVE
            || (preg_match('/\A[A-Za-z0-9 -]{1,40}\z/', self::bankBrand()) === 1
                && trim((string) config('services.sepay.account_holder')) !== '');
    }

    public static function apiBaseUrl(): ?string
    {
        $expected = match (self::mode()) {
            self::LIVE => 'https://userapi.sepay.vn',
            self::SANDBOX => SepaySandboxAccountLookup::ORIGIN,
            default => null,
        };
        $configured = rtrim(trim((string) config('services.sepay.api_base_url')), '/');

        return in_array($configured, ['', $expected, $expected.'/v2'], true) ? $expected : null;
    }

    public static function token(): string
    {
        return trim((string) config('services.sepay.api_token'));
    }

    public static function webhookSecret(): string
    {
        return (string) config('services.sepay.webhook_secret');
    }

    public static function account(): string
    {
        return trim((string) config('services.sepay.account_number'));
    }

    public static function bankAccountId(): string
    {
        $configured = trim((string) config('services.sepay.bank_account_id'));
        if ($configured !== '' || self::mode() !== self::SANDBOX) {
            return strtolower($configured);
        }

        if (!self::configured()) {
            return '';
        }

        return app(SepaySandboxAccountLookup::class)->resolve(self::account(), self::token());
    }

    public static function bankBrand(): string
    {
        return trim((string) config('services.sepay.bank_brand_name'));
    }

    public static function orderMode(DonHang $order): string
    {
        return $order->payment_mode ?? self::LIVE;
    }
}
