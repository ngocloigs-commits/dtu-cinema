<?php

namespace App\Services;

use App\Contracts\ChatResponseProvider;

final class DisabledChatProvider implements ChatResponseProvider
{
    public function render(string $intent, array $publicFacts): ?string
    {
        return null;
    }
}
