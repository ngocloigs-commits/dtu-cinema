<?php

namespace App\Contracts;

interface ChatIntentProvider
{
    /** Interpret only public cinema slots; this contract cannot execute actions. */
    public function plan(string $message, array $context): ?array;
}
