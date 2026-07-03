<?php

namespace App\Modules\Shipping\Services\Bosta;

use App\Modules\Shipping\Services\BostaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class BostaPaginationHelper
{
    private BostaService $service;
    private BostaDeliveryFetcher $fetcher;

    public function __construct(BostaService $service, BostaDeliveryFetcher $fetcher)
    {
        $this->service = $service;
        $this->fetcher = $fetcher;
    }

    /**
     * Body variants for POST …/deliveries/search (order matters when testing strategies one-by-one).
     *
     * @param  int  $pageNumber  Zero-based page index (matches {@see listDeliveriesPage} and SDK GET list).
     * @param  array<string, mixed>  $extraPostFields  Merged into every POST variant (e.g. date-range filters for /deliveries/search).
     * @return list<array<string, mixed>>
     */
    public function deliveriesListPostBodyVariants(int $pageNumber, int $limit, array $extraPostFields = []): array
    {
        $limit      = min(200, max(1, $limit));
        $page       = max(0, $pageNumber);
        $offset     = $page * $limit;
        $locationId = trim((string) $this->service->getBusinessLocationId());

        $variants = [];

        // 1. Array-based pagination (Bosta list layout variant A)
        $v = ['pageNumber' => $page + 1, 'limit' => $limit, 'pageLimit' => $limit];
        if ($locationId !== '') {
            $v['businessLocationId'] = $locationId;
        }
        $variants[] = $v;

        // 2. camelCase offset
        $v = ['pageNumber' => $page + 1, 'pageLimit' => $limit, 'offset' => $offset, 'limit' => $limit];
        if ($locationId !== '') {
            $v['businessLocationId'] = $locationId;
        }
        $variants[] = $v;

        // 3. snake_case page
        $v = ['page_number' => $page + 1, 'limit' => $limit, 'offset' => $offset];
        if ($locationId !== '') {
            $v['businessLocationId'] = $locationId;
        }
        $variants[] = $v;

        // 4. offset only
        $v = ['offset' => $offset, 'limit' => $limit];
        if ($locationId !== '') {
            $v['businessLocationId'] = $locationId;
        }
        $variants[] = $v;

        // 5. Zero-based pageNumber
        $v = ['pageNumber' => $page, 'limit' => $limit];
        if ($locationId !== '') {
            $v['businessLocationId'] = $locationId;
        }
        $variants[] = $v;

        // 6. Zero-based page_number
        $v = ['page_number' => $page, 'limit' => $limit];
        if ($locationId !== '') {
            $v['businessLocationId'] = $locationId;
        }
        $variants[] = $v;

        // 7. No pagination fields (returns first page only)
        $v = [];
        if ($locationId !== '') {
            $v['businessLocationId'] = $locationId;
        }
        $variants[] = $v;

        $ordered = [];
        $first = config('bosta.list_search_post_body_template');
        if (is_array($first) && ! empty($first)) {
            $m = $extraPostFields === [] ? $first : array_merge($first, $extraPostFields);
            $ordered[] = $m;
        }

        foreach ($variants as $v) {
            $merged = $extraPostFields === [] ? $v : array_merge($v, $extraPostFields);
            $ordered[] = $merged;
        }

        $unique = [];
        foreach ($ordered as $merged) {
            $unique[json_encode($merged, JSON_UNESCAPED_UNICODE)] = $merged;
        }

        return array_values($unique);
    }

    public function deliveriesListPostStrategyCount(): int
    {
        return count($this->deliveriesListPostBodyVariants(0, 50, []));
    }

    /**
     * Whether page 0 and page 1 return mostly the same trackings for the same POST strategy (pagination ignored by API).
     */
    public function isDeliveriesSearchPaginationIgnored(int $limit, int $postStrategyIndex = 0, array $extraPostFields = []): bool
    {
        $limit = min(200, max(1, $limit));
        $a = $this->fetcher->listDeliveriesPage(0, $limit, $postStrategyIndex, $extraPostFields);
        $b = $this->fetcher->listDeliveriesPage(1, $limit, $postStrategyIndex, $extraPostFields);
        if (! $a['success'] || ! $b['success']) {
            return false;
        }
        $ta = BostaResponseNormalizer::trackingSetFromListItems($a['items']);
        $tb = BostaResponseNormalizer::trackingSetFromListItems($b['items']);
        if ($ta === [] || $tb === []) {
            return false;
        }
        $intersect = count(array_intersect_key($ta, $tb));
        $den = min(count($ta), count($tb));

        return $intersect >= (int) ceil($den * 0.35);
    }

    /**
     * Deduplicate items.
     *
     * @param  array  $items
     * @param  array  $seen
     */
    public function deduplicateWindowItems(array $items, array &$seen): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $trk = BostaResponseNormalizer::trackingFromListItem($item);
            if ($trk === null || isset($seen[$trk])) {
                continue;
            }
            $seen[$trk] = true;
            $out[] = $item;
        }

        return $out;
    }

    /**
     * Fallback: جلب كل الشحنات عبر pagination عادي.
     */
    public function fetchAllDeliveriesByPagination(int $limit = 200, ?callable $onProgress = null): array
    {
        $all          = [];
        $seen         = [];
        $page         = 1;
        $firstPageSet = null;
        $maxPages     = 200;

        while ($page <= $maxPages) {
            $result = $this->fetcher->listDeliveriesPageDirect($page);

            if (! $result['success'] || empty($result['items'])) {
                if ($page === 1) {
                    $result = $this->fetcher->listDeliveriesPage(0, $limit);
                    if (! $result['success'] || empty($result['items'])) {
                        break;
                    }
                } else {
                    break;
                }
            }

            $items      = $result['items'];
            $currentSet = [];

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $trk = BostaResponseNormalizer::trackingFromListItem($item);
                if ($trk !== null) {
                    $currentSet[$trk] = true;
                }
            }

            if ($page === 1) {
                $firstPageSet = $currentSet;
            } elseif ($page === 2 && $firstPageSet !== null) {
                $overlap = count(array_intersect_key($firstPageSet, $currentSet));
                $min     = min(count($firstPageSet), count($currentSet));
                if ($min > 0 && ($overlap / $min) >= 0.5) {
                    break;
                }
            }

            $newCount = 0;
            $newItems = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $trk = BostaResponseNormalizer::trackingFromListItem($item);
                if ($trk === null || isset($seen[$trk])) {
                    continue;
                }
                $seen[$trk] = true;
                $all[]      = $item;
                $newItems[] = $item;
                $newCount++;
            }

            if ($onProgress !== null && $newCount > 0) {
                ($onProgress)($newItems, Carbon::now(), Carbon::now());
            }

            if ($newCount === 0 && count($items) > 0 && $page > 1) {
                break;
            }

            if ($result['total'] !== null && count($seen) >= $result['total']) {
                break;
            }

            if (count($items) < 50) {
                break;
            }

            $page++;
        }

        return $all;
    }
}
