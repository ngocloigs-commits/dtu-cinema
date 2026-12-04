<?php

namespace App\Providers;

use App\Contracts\ChatResponseProvider;
use App\Services\DisabledChatProvider;
use App\Services\ApiChatResponseProvider;
use App\Contracts\ChatIntentProvider;
use App\Services\ApiChatIntentProvider;
use App\Services\DisabledChatIntentProvider;
use App\Services\LiveChatIntentProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ChatResponseProvider::class, function ($app) {
            $useMock = $app->runningUnitTests()
                && config('chatbot_api.enabled') === true
                && config('chatbot_api.mode') === 'mock';

            return $app->make($useMock ? ApiChatResponseProvider::class : DisabledChatProvider::class);
        });
        $this->app->bind(ChatIntentProvider::class, function ($app) {
            if (config('chatbot_api.enabled') === true && config('chatbot_api.intent_enabled') === true
                && config('chatbot_api.mode') === 'live') {
                return $app->make(LiveChatIntentProvider::class);
            }
            $useMock = $app->runningUnitTests() && config('chatbot_api.enabled') === true
                && config('chatbot_api.intent_enabled') === true && config('chatbot_api.mode') === 'mock';
            return $app->make($useMock ? ApiChatIntentProvider::class : DisabledChatIntentProvider::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
