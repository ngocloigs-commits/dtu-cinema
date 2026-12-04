<?php

namespace App\Services;

use App\Contracts\ChatIntentProvider;

final class DisabledChatIntentProvider implements ChatIntentProvider
{
    public function plan(string $message, array $context): ?array
    {
        return null;
    }
}
