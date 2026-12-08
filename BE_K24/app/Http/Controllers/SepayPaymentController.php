<?php

namespace App\Http\Controllers;

use App\Services\SepayPaymentConfig;
use App\Services\SepayReconciliation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class SepayPaymentController
{
    public function settings(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => ['mode' => SepayPaymentConfig::mode(), 'enabled' => SepayPaymentConfig::enabled()],
        ]);
    }

    public function webhook(Request $request, SepayReconciliation $reconciliation): JsonResponse
    {
        if (!SepayPaymentConfig::configured()) {
            return response()->json(['success' => false], 503);
        }
        if (!$request->isJson()) {
            return response()->json(['success' => false], 415);
        }

        $body = $request->getContent();
        if (strlen($body) > 32768) {
            return response()->json(['success' => false], 413);
        }

        $timestamp = (string) $request->header('X-SePay-Timestamp', '');
        $signature = (string) $request->header('X-SePay-Signature', '');
        if (!preg_match('/\A[0-9]{10}\z/', $timestamp) || abs(now()->timestamp - (int) $timestamp) > 300
            || !preg_match('/\Asha256=[a-f0-9]{64}\z/', $signature)
            || !hash_equals('sha256='.hash_hmac('sha256', $timestamp.'.'.$body, SepayPaymentConfig::webhookSecret()), $signature)) {
            return response()->json(['success' => false], 401);
        }

        try {
            $payload = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return response()->json(['success' => false], 422);
        }
        if (!is_array($payload) || array_is_list($payload)) {
            return response()->json(['success' => false], 422);
        }
        if (!SepayPaymentConfig::enabled()) {
            return response()->json(['success' => false], 503);
        }

        // SePay's dashboard sample uses ID 0 and has no bank transaction to reconcile.
        if (($payload['id'] ?? null) === 0) {
            return response()->json(['success' => true]);
        }

        try {
            if ($reconciliation->acceptWebhook($payload)) {
                return response()->json(['success' => true]);
            }
        } catch (\Throwable $exception) {
            Log::warning('SePay webhook could not be reconciled', ['error_type' => get_class($exception)]);
        }

        return response()->json(['success' => false], 503);
    }
}
