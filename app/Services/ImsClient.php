<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to the IMS API (bearer token). The list endpoints are paginated with Laravel's data/links/meta shape.
 *
 * @phpstan-type ImsItem array{id: int, item_code?: string|null, name?: string|null}
 * @phpstan-type ImsProperty array{id: int, inventory_item_id?: int|null, item_name?: string|null, property_number?: string|null, serial_number?: string|null, brand?: string|null, model?: string|null, date_acquired?: string|null, document_id?: int|null, document_number?: string|null, document_type?: string|null, document_status?: string|null, to_name?: string|null, to_position?: string|null, location?: string|null, location_detail?: string|null, updated_at?: string|null}
 */
class ImsClient
{
    /** The most pages one listing may follow, so a bad `links.next` cannot loop forever. */
    private const MAX_PAGES = 500;

    public function __construct(
        private readonly ?string $url = null,
        private readonly ?string $token = null,
        private readonly ?int $timeout = null,
    ) {}

    public function isConfigured(): bool
    {
        return filled($this->baseUrl()) && filled($this->token());
    }

    /**
     * The ICT catalogue items, for the equipment-type mapping screen.
     *
     * @return list<ImsItem>
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function ictItems(): array
    {
        /** @var list<ImsItem> */
        return $this->paginate('/api/v1/ict-items');
    }

    /**
     * ICT units (any document status). With $updatedSince only units changed at or after it come back.
     *
     * @return list<ImsProperty>
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function ictProperties(?CarbonImmutable $updatedSince = null): array
    {
        /** @var list<ImsProperty> */
        return $this->paginate('/api/v1/ict-properties', array_filter([
            'updated_since' => $updatedSince?->toIso8601String(),
            'per_page' => 200,
        ]));
    }

    /**
     * Ask IMS to register a paper-only unit. Re-posting the same external_ref is safe: IMS returns the existing request.
     *
     * @param  array{external_ref: string, equipment_type_code: string, description?: string|null, brand?: string|null, model?: string|null, serial_number?: string|null, property_number_claimed?: string|null, location_text?: string|null, custodian_name?: string|null, inventory_item_id?: int|null}  $payload
     * @return array<string, mixed>
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function submitRegistration(array $payload): array
    {
        // 200 (already known) and 201 (created) are both success; throw() raises on 4xx/5xx.
        return $this->unwrap($this->request()->post($this->endpoint('/api/v1/property-registration-requests'), $payload)->throw()->json());
    }

    /**
     * The state of one registration request: status (pending|accepted|rejected), reason, and the resulting
     * property_document_line_id and property_number once finalized.
     *
     * @return array<string, mixed>
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function registrationStatus(int $imsRequestId): array
    {
        return $this->unwrap($this->request()->get($this->endpoint("/api/v1/property-registration-requests/{$imsRequestId}"))->throw()->json());
    }

    /**
     * @param  array<string, string|int>  $query
     * @return list<array<string, mixed>>
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    private function paginate(string $path, array $query = []): array
    {
        $rows = [];
        $next = $this->endpoint($path);
        $pages = 0;

        while ($next !== null) {
            if (++$pages > self::MAX_PAGES) {
                throw new RuntimeException('IMS pagination did not end after '.self::MAX_PAGES.' pages.');
            }

            // Every page gets our filters: a next link may carry only its page number or cursor.
            $body = $this->request()->get($this->withQuery($next, $query))->throw()->json();

            // A 200 that is not a listing (a maintenance page, say) must not pass for an empty last page.
            if (! is_array($body) || ! is_array($body['data'] ?? null)) {
                throw new RuntimeException('IMS returned a response that is not a list.');
            }

            foreach ($body['data'] as $row) {
                $rows[] = $row;
            }

            $next = $this->trustedNextUrl($body['next_page_url'] ?? $body['links']['next'] ?? null);
        }

        return $rows;
    }

    /**
     * $url with $query merged into the query string it already has; ours win where both set a key. Done by hand because
     * passing a query to the HTTP client replaces the URL's own.
     *
     * @param  array<string, string|int>  $query
     */
    private function withQuery(string $url, array $query): string
    {
        if ($query === []) {
            return $url;
        }

        [$address, $existing] = array_pad(explode('?', $url, 2), 2, '');
        parse_str($existing, $parameters);

        return $address.'?'.Arr::query(array_replace($parameters, $query));
    }

    /**
     * A next-page link, resolved against our configured IMS address. The bearer token goes with every request, so a link
     * to any other scheme, host or port is refused instead of followed.
     *
     * @throws RuntimeException When the link points somewhere other than the configured IMS.
     */
    private function trustedNextUrl(mixed $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $base = parse_url((string) $this->baseUrl());
        $next = parse_url(trim($url));

        if ($base === false || $next === false || ! isset($base['scheme'], $base['host'])) {
            throw new RuntimeException('IMS returned an unusable next page link.');
        }

        $origin = fn (array $parts): string => strtolower($parts['scheme'] ?? '').'://'.strtolower($parts['host'] ?? '').':'.($parts['port'] ?? (strtolower($parts['scheme'] ?? '') === 'https' ? 443 : 80));

        // A relative link ("/api/v1/...") stays on our IMS address.
        if (! isset($next['host'])) {
            return $this->originUrl($base).'/'.ltrim(trim($url), '/');
        }

        if ($origin($next) !== $origin($base)) {
            throw new RuntimeException('IMS returned a next page on another host.');
        }

        return trim($url);
    }

    /**
     * @param  array<string, int|string>  $parts
     */
    private function originUrl(array $parts): string
    {
        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * The request object, whether IMS wraps it in `data` or not.
     *
     * @return array<string, mixed>
     */
    private function unwrap(mixed $body): array
    {
        if (! is_array($body)) {
            return [];
        }

        return is_array($body['data'] ?? null) ? $body['data'] : $body;
    }

    private function request(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('The IMS is not configured. Set IMS_URL and IMS_TOKEN.');
        }

        return Http::withToken((string) $this->token())
            ->acceptJson()
            ->timeout($this->timeout ?? (int) config('services.ims.timeout', 15));
    }

    private function endpoint(string $path): string
    {
        return rtrim((string) $this->baseUrl(), '/').$path;
    }

    private function baseUrl(): ?string
    {
        return $this->url ?? config('services.ims.url');
    }

    private function token(): ?string
    {
        return $this->token ?? config('services.ims.token');
    }
}
