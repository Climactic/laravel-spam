<?php

namespace Climactic\Spam\StopForumSpam;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Thin client over the public stopforumspam.com lookup endpoint.
 *
 * The strategy is deliberately conservative:
 *   - fail-open: transient failures never block a signup
 *   - cache per email to avoid hammering a free community API
 *   - treat the response envelope as untrusted and coerce every field
 *
 * Anything the service knows about reports (POSTing new spam) is out of
 * scope here — this client is only for the read path.
 */
class Client
{
    public const ENDPOINT = 'https://api.stopforumspam.org/api';

    public function isSpamEmail(string $email, ?int $frequency = null): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $payload = $this->lookup($email);

        if ($payload === null) {
            return false;
        }

        $threshold = $frequency ?? (int) config('spam.stopforumspam.frequency', 3);

        return $this->coerceBool($payload['success'] ?? null)
            && $this->coerceBool($payload['email']['appears'] ?? null)
            && (int) ($payload['email']['frequency'] ?? 0) >= $threshold;
    }

    /**
     * Raw cached lookup. Returns null when the API is unreachable or the
     * response was not JSON-shaped — callers should treat that as clean.
     *
     * @return array<string, mixed>|null
     */
    public function lookup(string $email): ?array
    {
        $key = $this->cacheKey($email);
        $ttl = (int) config('spam.stopforumspam.cache_ttl', 3600);

        try {
            return Cache::remember($key, $ttl, fn () => $this->fetch($email));
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public function forget(string $email): void
    {
        Cache::forget($this->cacheKey($email));
    }

    protected function request(): PendingRequest
    {
        return Http::timeout((int) config('spam.stopforumspam.timeout', 5))
            ->acceptJson();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetch(string $email): ?array
    {
        $response = $this->request()->get(self::ENDPOINT, [
            'email' => $email,
            'json' => '',
        ]);

        if (! $response->successful()) {
            return null;
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : null;
    }

    private function cacheKey(string $email): string
    {
        return 'laravel-spam:sfs:'.sha1(strtolower(trim($email)));
    }

    private function enabled(): bool
    {
        return (bool) config('spam.stopforumspam.enabled', true);
    }

    private function coerceBool(mixed $value): bool
    {
        return (int) $value === 1 || $value === true;
    }
}
