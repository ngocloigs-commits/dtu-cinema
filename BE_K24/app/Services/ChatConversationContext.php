<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/** Authenticated, short-lived public slots only; never conversation text or account data. */
final class ChatConversationContext
{
    public function __construct(private ChatIntentPlan $validator)
    {
    }

    public function read(?string $token, string $owner, CarbonImmutable $now): array
    {
        if ($token === null || $token === '') return [];
        try {
            $value = json_decode(Crypt::decryptString($token), true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($value) || count($value) !== 4
                || array_diff(['v', 'expires_at', 'owner', 'slots'], array_keys($value)) !== []
                || $value['v'] !== 1 || !is_int($value['expires_at'])
                || $value['expires_at'] <= $now->getTimestamp()
                || $value['expires_at'] > $now->addMinutes(30)->getTimestamp()
                || !is_string($value['owner']) || !hash_equals($this->ownerHash($owner), $value['owner'])
                || !is_array($value['slots']) || array_diff(array_keys($value['slots']), ChatIntentPlan::CONTEXT_KEYS) !== []) {
                throw new \RuntimeException('Invalid context.');
            }
            $plan = array_replace(array_fill_keys(ChatIntentPlan::KEYS, null), $value['slots'], [
                'mode' => 'continue', 'needs_clarification' => false,
            ]);
            $valid = $this->validator->validate($plan, $now);
            if ($valid === null || $valid['intent'] === 'unknown') throw new \RuntimeException('Invalid slots.');

            return array_intersect_key($valid, array_flip(ChatIntentPlan::CONTEXT_KEYS));
        } catch (\Throwable) {
            throw ValidationException::withMessages(['context' => 'Ngữ cảnh không còn hợp lệ. Bạn bắt đầu câu hỏi mới nhé.']);
        }
    }

    public function issue(array $slots, string $owner, CarbonImmutable $now): ?string
    {
        $slots = array_intersect_key($slots, array_flip(ChatIntentPlan::CONTEXT_KEYS));
        $plan = array_replace(array_fill_keys(ChatIntentPlan::KEYS, null), $slots, [
            'mode' => 'continue', 'needs_clarification' => false,
        ]);
        if ($this->validator->validate($plan, $now) === null || ($slots['intent'] ?? 'unknown') === 'unknown') return null;

        return Crypt::encryptString(json_encode([
            'v' => 1, 'expires_at' => $now->addMinutes(30)->getTimestamp(),
            'owner' => $this->ownerHash($owner), 'slots' => $slots,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private function ownerHash(string $owner): string
    {
        return hash_hmac('sha256', $owner, (string) config('app.key'));
    }
}
