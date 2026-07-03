<?php

namespace App\Modules\Shipping\Services\Bosta;

use App\Modules\Shipping\Services\BostaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BostaDeliveryFetcher
{
    private BostaService $service;
    private BostaPaginationHelper $paginationHelper;
    private BostaDateFilterDetector $dateFilterDetector;

    public function __construct(BostaService $service)
    {
        $this->service = $service;
        $this->paginationHelper = new BostaPaginationHelper($service, $this);
        $this->dateFilterDetector = new BostaDateFilterDetector($service, $this);
    }

    public function getPaginationHelper(): BostaPaginationHelper
    {
        return $this->paginationHelper;
    }

    public function getDateFilterDetector(): BostaDateFilterDetector
    {
        return $this->dateFilterDetector;
    }

    /**
     * Get current status of a delivery from Bosta.
     */
    public function getShipmentStatus(string $trackingNumber): ?array
    {
        $trackingNumber = trim($trackingNumber);
        if ($trackingNumber === '') {
            return null;
        }

        $encoded = rawurlencode($trackingNumber);
        $client = new BostaHttpClient($this->service);
        $headers = [
            'Authorization' => $client->authorizationValue(),
            'Accept'          => 'application/json',
        ];

        $urls = $this->buildGetShipmentStatusUrls($encoded);

        $lastStatus = null;
        $lastSnip   = null;

        foreach ($urls as $url) {
            try {
                $response = Http::timeout(45)->withHeaders($headers)->get($url);
                if ($response->successful()) {
                    $json = $response->json();
                    if (is_array($json)) {
                        return BostaResponseNormalizer::normalizeDeliveryApiPayload($json);
                    }
                }
                $lastStatus = $response->status();
                $body       = $response->body();
                $lastSnip   = mb_substr($body, 0, 400);
            } catch (\Throwable $e) {
                Log::debug('Bosta getShipmentStatus exception', ['url' => $url, 'error' => $e->getMessage()]);
            }
        }

        $fromPost = $this->fetchDeliveryDetailViaPostSearch($trackingNumber);
        if ($fromPost !== null) {
            return $fromPost;
        }

        Log::warning('Bosta getShipmentStatus: no successful response', [
            'tracking'       => $trackingNumber,
            'last_status'    => $lastStatus,
            'last_body_snip' => $lastSnip,
        ]);

        return null;
    }

    /**
     * GET candidates — api/v1 first (many accounts expose detail only there while list falls back to POST search).
     *
     * @return list<string>
     */
    public function buildGetShipmentStatusUrls(string $encoded): array
    {
        $client = new BostaHttpClient($this->service);
        $host = $client->bostaApiHost();
        $base = rtrim($this->service->getBaseUrl(), '/');

        $configuredVer = trim((string) config('bosta.deliveries_api_version', '1'));
        $versions      = array_values(array_unique(array_filter(
            [$configuredVer, '1', '2'],
            fn ($v) => is_string($v) && $v !== ''
        )));

        $prefixes = array_values(array_unique(array_filter([
            $host.'/api/v1',
            $base,
            $host.'/api/v2',
        ])));

        $urls = [];
        foreach ($prefixes as $prefix) {
            $prefix = rtrim($prefix, '/');
            foreach ($versions as $ver) {
                $urls[] = "{$prefix}/deliveries/{$encoded}?apiVersion=".rawurlencode($ver);
            }
            $urls[] = "{$prefix}/deliveries/{$encoded}";
        }

        return array_values(array_unique($urls));
    }

    /**
     * Last resort: same POST search used for listing, narrowed by tracking (shape differs per account — several bodies).
     *
     * @return array<string, mixed>|null
     */
    public function fetchDeliveryDetailViaPostSearch(string $trackingNumber): ?array
    {
        $client = new BostaHttpClient($this->service);
        $host = $client->bostaApiHost();
        $base = rtrim($this->service->getBaseUrl(), '/');

        $urls = array_values(array_unique(array_filter([
            trim((string) config('bosta.list_deliveries_search_url', '')),
            $base.'/deliveries/search',
            $host.'/api/v2/deliveries/search',
            $host.'/api/v1/deliveries/search',
        ])));

        $headers = [
            'Authorization' => $client->authorizationValue(),
            'Accept'          => 'application/json',
            'Content-Type'    => 'application/json',
        ];

        $bodies = [
            ['trackingNumber' => $trackingNumber, 'limit' => 20],
            ['trackingNumbers' => [$trackingNumber]],
            ['trackingNumber' => $trackingNumber],
            ['pageNumber' => 1, 'limit' => 20, 'trackingNumber' => $trackingNumber],
        ];

        foreach ($urls as $url) {
            foreach ($bodies as $body) {
                try {
                    $response = Http::timeout(45)->withHeaders($headers)->asJson()->post($url, $body);
                    if (! $response->successful()) {
                        continue;
                    }
                    $json = $response->json();
                    if (! is_array($json)) {
                        continue;
                    }
                    $normalized = BostaResponseNormalizer::normalizeListDeliveriesResponse($json);
                    foreach ($normalized['items'] as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $merged = BostaResponseNormalizer::mergeNestedDeliveryRow($row);
                        $trk    = BostaResponseNormalizer::trackingFromListItem($row);
                        if ($trk !== null && trim($trk) === trim($trackingNumber)) {
                            return BostaResponseNormalizer::normalizeDeliveryApiPayload($merged);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::debug('Bosta fetchDeliveryDetailViaPostSearch failed', ['url' => $url, 'error' => $e->getMessage()]);
                }
            }
        }

        return null;
    }

    /**
     * Paginated list of deliveries. Tries several GET paths and POST …/search variants because
     * Bosta production often returns 404 on GET /api/v1/deliveries and GET /api/v2/deliveries.
     *
     * @param  int|null  $postStrategyIndex  If set, POST search uses only that body variant (0-based). Use when the first successful variant ignores pagination.
     * @param  array<string, mixed>  $extraPostFields  Appended to POST list bodies (date windows, filters).
     * @return array{success: bool, items: array<int, array<string, mixed>>, total: ?int, message: ?string}
     */
    public function listDeliveriesPage(int $pageNumber, int $limit = 50, ?int $postStrategyIndex = null, array $extraPostFields = [], int $timeoutSeconds = 30): array
    {
        if (trim($this->service->getApiKey()) === '') {
            return ['success' => false, 'items' => [], 'total' => null, 'message' => 'Missing API key'];
        }

        $limit = min(200, max(1, $limit));
        $page  = max(0, $pageNumber);

        $pageParam  = config('bosta.list_deliveries_page_param', 'pageNumber');
        $limitParam = config('bosta.list_deliveries_limit_param', 'limit');
        $pageKeys = array_values(array_unique(array_filter([
            $pageParam,
            'pageNumber',
        ])));

        $limitKeys = array_values(array_unique(array_filter([
            $limitParam,
            'pageLimit',
            'limit',
        ])));

        $queryVariants = [];
        foreach ($pageKeys as $pk) {
            foreach ($limitKeys as $lk) {
                $queryVariants[json_encode([$pk => $page, $lk => $limit])] = array_filter([
                    $pk => $page,
                    $lk => $limit,
                ], fn ($v) => $v !== null && $v !== '');
            }
        }
        $queryVariants = array_values($queryVariants);

        $client = new BostaHttpClient($this->service);
        $headers = [
            'authorization'   => $client->authorizationValue(),
            'Content-Type'    => 'application/json',
            'Accept'          => 'application/json',
            'X-Requested-By'  => 'php-sdk',
        ];

        $host = $client->bostaApiHost();
        $base = rtrim($this->service->getBaseUrl(), '/');

        $getUrls = [];
        $override = trim((string) config('bosta.list_deliveries_url', ''));
        if ($override !== '') {
            $getUrls[] = rtrim($override, '/');
        }
        $getUrls[] = $host.'/api/v1/deliveries';
        $getUrls[] = $base.'/deliveries';
        $getUrls[] = $host.'/api/v2/deliveries';

        $getUrls = array_values(array_unique($getUrls));

        $lastMsg = null;
        if (empty($extraPostFields)) {
            foreach ($getUrls as $url) {
                foreach ($queryVariants as $queryParams) {
                    try {
                        $response = Http::timeout($timeoutSeconds)->withHeaders($headers)->get($url, $queryParams);
                        if ($response->successful()) {
                            return BostaResponseNormalizer::normalizeListDeliveriesResponse($response->json());
                        }
                        $lastMsg = 'HTTP '.$response->status().': '.substr($response->body(), 0, 240);
                        if ($response->status() !== 404) {
                            Log::debug('Bosta listDeliveriesPage GET failed', ['url' => $url, 'query' => $queryParams, 'status' => $response->status()]);
                        }
                    } catch (\Throwable $e) {
                        $lastMsg = $e->getMessage();
                    }
                }
            }
        }

        $postUrls = array_values(array_unique(array_filter([
            trim((string) config('bosta.list_deliveries_search_url', '')),
            $base.'/deliveries/search',
            $host.'/api/v2/deliveries/search',
            $host.'/api/v1/deliveries/search',
        ])));

        $variants = $this->paginationHelper->deliveriesListPostBodyVariants($page, $limit, $extraPostFields);
        if ($postStrategyIndex !== null) {
            if (! array_key_exists($postStrategyIndex, $variants)) {
                return [
                    'success' => false,
                    'items'   => [],
                    'total'   => null,
                    'message' => 'Invalid Bosta list POST strategy index '.$postStrategyIndex.' (max '.(count($variants) - 1).').',
                ];
            }
            $postBodies = [$variants[$postStrategyIndex]];
        } else {
            $postBodies = $variants;
        }

        $jsonHeaders = array_merge($headers, ['Content-Type' => 'application/json']);

        foreach ($postUrls as $purl) {
            foreach ($postBodies as $body) {
                try {
                    if (config('bosta.debug_list') && $page <= 2) {
                        $bodyJson = json_encode($body, JSON_UNESCAPED_UNICODE) ?: '{}';
                        $bodySnip = mb_substr($bodyJson, 0, 1400).(strlen($bodyJson) > 1400 ? '…' : '');

                        Log::warning('Bosta listDeliveriesPage POST request', [
                            'url'                => $purl,
                            'page'               => $page,
                            'limit'              => $limit,
                            'postStrategyIndex' => $postStrategyIndex,
                            'body'               => $bodySnip,
                        ]);
                    }

                    $response = Http::timeout($timeoutSeconds)->withHeaders($jsonHeaders)
                        ->asJson()
                        ->post($purl, $body);
                    if ($response->successful()) {
                        return BostaResponseNormalizer::normalizeListDeliveriesResponse($response->json());
                    }
                } catch (\Throwable $e) {
                    $lastMsg = $e->getMessage();
                }
            }
        }

        Log::warning('Bosta listDeliveriesPage: all GET/POST list strategies failed', [
            'last_message' => $lastMsg,
        ]);

        $hint = ' تعذّر جلب قائمة الشحنات من API بوسطة. راجع Swagger بوسطة أو أدخل كل تتبع بـ: php artisan bosta:import-external {tracking}';

        return [
            'success' => false,
            'items'   => [],
            'total'   => null,
            'message' => ($lastMsg ?? 'Unknown error').$hint,
        ];
    }

    /**
     * جلب كل الشحنات من Bosta باستخدام نوافذ زمنية (للتغلب على pagination مكسور).
     */
    public function fetchAllDeliveriesByDateWindows(
        ?Carbon $fromDate = null,
        ?Carbon $toDate = null,
        int $windowDays = 7,
        ?callable $onProgress = null,
        ?callable $onStatus = null,
        ?int $forceStrategyIndex = null
    ): array {
        $from = $fromDate ?? Carbon::now()->subYears(2)->startOfDay();
        $to   = $toDate   ?? Carbon::now()->endOfDay();

        if ($onStatus) {
            ($onStatus)('detecting');
        }

        $dateMerge = $this->dateFilterDetector->resolveDeliveriesSearchDateRangeMerge($forceStrategyIndex);

        if ($dateMerge === null) {
            if ($onStatus) {
                ($onStatus)('fallback_pagination');
            }

            return $this->paginationHelper->fetchAllDeliveriesByPagination(200, $onProgress);
        }

        $resolvedStrategyIndex = $this->service->lastResolvedDateWindowPostStrategy();

        if ($onStatus) {
            ($onStatus)('detected');
        }

        $all        = [];
        $seen       = [];
        $windowFrom = $from->copy();

        while ($windowFrom->lessThan($to)) {
            $windowTo = $windowFrom->copy()->addDays($windowDays)->subSecond();
            if ($windowTo->greaterThan($to)) {
                $windowTo = $to->copy();
            }

            $items = $this->fetchWindowWithShrink($windowFrom, $windowTo, $dateMerge, 200, $seen, $resolvedStrategyIndex);

            if ($onProgress !== null && count($items) > 0) {
                ($onProgress)($items, $windowFrom->copy(), $windowTo->copy());
            }

            foreach ($items as $item) {
                $all[] = $item;
            }

            $windowFrom = $windowTo->copy()->addSecond();
        }

        return $all;
    }

    /**
     * جلب نافذة زمنية. لو النافذة ممتلئة (≥ limit) → تقسيم لنصفين recursively.
     *
     * @param  array<string, bool>  $seen  tracking numbers collected so far (by-ref deduplication)
     * @return list<array<string, mixed>>
     */
    public function fetchWindowWithShrink(
        Carbon $from,
        Carbon $to,
        \Closure $dateMerge,
        int $limit,
        array &$seen,
        ?int $postStrategyIndex = null
    ): array {
        if ($from->greaterThan($to)) {
            return [];
        }

        $result = $this->listDeliveriesPage(0, $limit, $postStrategyIndex, $dateMerge($from, $to));

        if (! $result['success']) {
            return [];
        }

        $items = $result['items'];
        $count = count($items);

        if ($count >= $limit) {
            $diffSec = max(1, $to->timestamp - $from->timestamp);

            if ($diffSec < 2) {
                return $this->paginationHelper->deduplicateWindowItems($items, $seen);
            }

            $midTs  = $from->timestamp + (int) floor($diffSec / 2);
            $mid    = Carbon::createFromTimestamp($midTs);
            $midEnd = $mid->copy()->addSecond();

            if ($mid->lte($from) || $midEnd->gte($to)) {
                return $this->paginationHelper->deduplicateWindowItems($items, $seen);
            }

            $left  = $this->fetchWindowWithShrink($from, $mid,    $dateMerge, $limit, $seen, $postStrategyIndex);
            $right = $this->fetchWindowWithShrink($midEnd, $to,   $dateMerge, $limit, $seen, $postStrategyIndex);

            return array_merge($left, $right);
        }

        return $this->paginationHelper->deduplicateWindowItems($items, $seen);
    }

    /**
     * Direct POST to /deliveries/search with the 'page' parameter that Bosta actually respects.
     * Bosta uses 1-based pages with a fixed page size of 50.
     *
     * @return array{success: bool, items: array<int, array<string, mixed>>, total: ?int, message: ?string}
     */
    public function listDeliveriesPageDirect(int $page): array
    {
        if (trim($this->service->getApiKey()) === '') {
            return ['success' => false, 'items' => [], 'total' => null, 'message' => 'Missing API key'];
        }

        $client = new BostaHttpClient($this->service);
        $headers = [
            'authorization'   => $client->authorizationValue(),
            'Content-Type'    => 'application/json',
            'Accept'          => 'application/json',
            'X-Requested-By'  => 'php-sdk',
        ];

        $host = $client->bostaApiHost();
        $base = rtrim($this->service->getBaseUrl(), '/');

        $postUrls = array_values(array_unique(array_filter([
            trim((string) config('bosta.list_deliveries_search_url', '')),
            $base . '/deliveries/search',
            $host . '/api/v2/deliveries/search',
            $host . '/api/v1/deliveries/search',
        ])));

        $body = ['page' => $page, 'pageSize' => 200];
        if (is_string($this->service->getBusinessLocationId()) && $this->service->getBusinessLocationId() !== '') {
            $body['businessLocationId'] = $this->service->getBusinessLocationId();
        }

        foreach ($postUrls as $purl) {
            try {
                $response = Http::timeout(30)->withHeaders($headers)->asJson()->post($purl, $body);
                if ($response->successful()) {
                    return BostaResponseNormalizer::normalizeListDeliveriesResponse($response->json());
                }
            } catch (\Throwable $e) {
                Log::debug('Bosta listDeliveriesPageDirect failed', ['url' => $purl, 'page' => $page, 'error' => $e->getMessage()]);
            }
        }

        return ['success' => false, 'items' => [], 'total' => null, 'message' => 'All POST URLs failed'];
    }
}
