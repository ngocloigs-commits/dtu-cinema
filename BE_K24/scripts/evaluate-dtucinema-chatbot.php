<?php

use App\Contracts\ChatIntentProvider;
use App\Services\ChatConversationContext;
use App\Services\CinemaChatParser;
use App\Services\DisabledChatIntentProvider;
use App\Services\LiveChatIntentProvider;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Client\Events\ConnectionFailed;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

// Use the real chatbot route and local catalog, without persisting conversations or sending mail.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$options = getopt('', ['mode:', 'shard:', 'case:', 'split:']);
$mode = $options['mode'] ?? 'fallback';
$split = $options['split'] ?? 'all';
$shard = $options['shard'] ?? '1/1';
if (!in_array($mode, ['live', 'fallback'], true) || !in_array($split, ['all', 'development', 'holdout'], true)
    || !preg_match('/\A([1-9]\d*)\/([1-9]\d*)\z/', $shard, $partition) || (int) $partition[1] > (int) $partition[2]) {
    fwrite(STDERR, "Use --mode=live|fallback --split=all|development|holdout --shard=1/3 [--case=ID]\n");
    exit(2);
}

if (!$app->environment('local') || config('database.default') !== 'sqlite') {
    fwrite(STDERR, "Evaluation requires APP_ENV=local and a SQLite database.\n");
    exit(2);
}
DB::connection()->getPdo()->exec('PRAGMA query_only = ON');
config(['cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array', 'queue.default' => 'null']);

$fixture = base_path('tests/Fixtures/dtucinema-chatbot-evaluation.json');
$dataset = json_decode(file_get_contents($fixture), true, 64, JSON_THROW_ON_ERROR);
$conversations = $dataset['conversations'];
$ids = array_column($conversations, 'id');
if (count($ids) !== count($conversations) || count($ids) !== count(array_unique($ids))) {
    throw new RuntimeException('Conversation IDs must be present and unique.');
}

if ($mode === 'fallback') {
    $app->instance(ChatIntentProvider::class, new DisabledChatIntentProvider);
    Http::preventStrayRequests();
} elseif (!($app->make(ChatIntentProvider::class) instanceof LiveChatIntentProvider)) {
    fwrite(STDERR, "The local app did not select LiveChatIntentProvider.\n");
    exit(2);
}

$trace = (object) ['plan' => null, 'provider_called' => false, 'http' => [], 'requests' => 0, 'connection_errors' => []];
Event::listen(RequestSending::class, function (RequestSending $event) use ($trace) {
    if (str_ends_with($event->request->url(), '/v1/chat/completions')) {
        $trace->requests++;
    }
});
Event::listen(ResponseReceived::class, function (ResponseReceived $event) use ($trace) {
    if (str_ends_with($event->request->url(), '/v1/chat/completions')) {
        $trace->http[] = $event->response->status();
    }
});
Event::listen(ConnectionFailed::class, function (ConnectionFailed $event) use ($trace) {
    if (str_ends_with($event->request->url(), '/v1/chat/completions')) {
        preg_match('/cURL error (\d+)/', $event->exception->getMessage(), $code);
        $trace->connection_errors[] = $code[1] ?? 'connection_failed';
    }
});
$app->extend(ChatIntentProvider::class, fn ($provider) => new class($provider, $trace) implements ChatIntentProvider {
    public function __construct(private ChatIntentProvider $provider, private object $trace) {}

    public function plan(string $message, array $context): ?array
    {
        $this->trace->provider_called = true;
        return $this->trace->plan = $this->provider->plan($message, $context);
    }
});

function evaluateExpectation(mixed $actual, mixed $expected, CarbonImmutable $today): bool
{
    if (is_array($expected)) {
        if (array_key_exists('present', $expected)) {
            return ($actual !== null && $actual !== '' && $actual !== []) === $expected['present'];
        }
        if (isset($expected['contains'])) {
            return is_string($actual) && str_contains(
                CinemaChatParser::normalize($actual),
                CinemaChatParser::normalize($expected['contains']),
            );
        }
        foreach ($expected as $alternative) {
            if (evaluateExpectation($actual, $alternative, $today)) {
                return true;
            }
        }
        return false;
    }

    $resolved = match ($expected) {
        '@today' => $today->toDateString(),
        '@tomorrow' => $today->addDay()->toDateString(),
        '@day_after' => $today->addDays(2)->toDateString(),
        default => $expected,
    };
    return $actual === $resolved;
}

function evaluationDiff(array $actual, array $expected, CarbonImmutable $today): array
{
    $differences = [];
    foreach ($expected as $field => $wanted) {
        $value = data_get($actual, $field);
        if (!evaluateExpectation($value, $wanted, $today)) {
            $differences[$field] = [
                'expected' => $wanted,
                'actual' => is_string($value) ? Str::limit($value, 400) : $value,
            ];
        }
    }
    return $differences;
}

$results = [];
$started = CarbonImmutable::now(CinemaChatParser::TIMEZONE);
foreach ($conversations as $index => $conversation) {
    if ($index % (int) $partition[2] !== (int) $partition[1] - 1
        || (isset($options['case']) && $options['case'] !== $conversation['id'])
        || ($split !== 'all' && $split !== $conversation['split'])) {
        continue;
    }
    $context = null;
    $turns = [];

    foreach ($conversation['turns'] as $offset => $turn) {
        $today = CarbonImmutable::now(CinemaChatParser::TIMEZONE);
        $trace->plan = null;
        $trace->provider_called = false;
        $trace->http = [];
        $trace->requests = 0;
        $trace->connection_errors = [];

        $body = ['message' => $turn['message']];
        $hadContext = $context !== null;
        if ($hadContext) {
            $body['context'] = $context;
        }
        $request = Request::create('/api/client/chatbot/message', 'POST', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $start = microtime(true);
        $response = $kernel->handle($request);
        $answer = json_decode($response->getContent(), true);
        $context = is_string($answer['context'] ?? null) ? $answer['context'] : null;
        $actual = is_array($answer) ? $answer : [];
        $actual['context'] = $context === null ? null : $app->make(ChatConversationContext::class)->read(
            $context, 'guest', CarbonImmutable::now(CinemaChatParser::TIMEZONE),
        );

        $diff = evaluationDiff($actual, $turn['expect'], $today);
        if ($response->getStatusCode() !== 200 || ($actual['handled'] ?? null) !== true) {
            $diff['response'] = ['expected' => 'HTTP 200 and handled=true', 'actual' => $response->getStatusCode()];
        }
        $providerStatus = match (true) {
            is_array($trace->plan) => 'valid_plan',
            $trace->connection_errors !== [] => 'connection_error',
            count(array_filter($trace->http, fn ($status) => $status < 200 || $status >= 300)) > 0 => 'http_error',
            $trace->http !== [] => 'invalid_plan',
            $mode === 'fallback' => 'fallback_only',
            $trace->provider_called => 'no_response',
            default => 'not_called',
        };
        $turns[] = [
            'turn' => $offset + 1,
            'message' => $turn['message'],
            'previous_context_sent' => $hadContext,
            'seconds' => round(microtime(true) - $start, 2),
            'passed' => $diff === [],
            'differences' => $diff,
            'actual' => [
                'intent' => $actual['intent'] ?? null,
                'type' => $actual['type'] ?? null,
                'reply_excerpt' => Str::limit((string) ($actual['reply'] ?? ''), 350),
                'context' => $actual['context'],
                'showtime_count' => count($actual['data']['showtimes'] ?? []),
                'movie_count' => count($actual['data']['movies'] ?? []),
            ],
            'provider' => [
                'status' => $providerStatus,
                'requests' => $trace->requests,
                'http' => $trace->http,
                'connection_errors' => $trace->connection_errors,
                'validated_plan' => $trace->plan,
                'differences' => is_array($trace->plan) && !empty($turn['model_expect'])
                    ? evaluationDiff($trace->plan, $turn['model_expect'], $today)
                    : null,
            ],
        ];
        $kernel->terminate($request, $response);
    }
    $results[] = ['id' => $conversation['id'], 'split' => $conversation['split'],
        'tags' => $conversation['tags'], 'turns' => $turns];
}

if ($results === []) {
    fwrite(STDERR, "No evaluation cases matched the selection.\n");
    exit(2);
}
echo json_encode([
    'mode' => $mode, 'model' => $mode === 'live' ? config('chatbot_api.model') : null,
    'reference_date' => $started->toDateString(), 'timezone' => CinemaChatParser::TIMEZONE,
    'duration_seconds' => CarbonImmutable::now()->diffInSeconds($started, true),
    'fixture_sha256' => hash_file('sha256', $fixture), 'shard' => $shard, 'results' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), PHP_EOL;
