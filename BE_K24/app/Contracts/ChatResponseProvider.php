<?php

namespace App\Contracts;

interface ChatResponseProvider
{
    /** Public, projected cinema facts only; providers cannot select data or actions. */
    public function render(string $intent, array $publicFacts): ?string;
}
