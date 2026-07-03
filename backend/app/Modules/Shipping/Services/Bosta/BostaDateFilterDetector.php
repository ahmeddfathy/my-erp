<?php

namespace App\Modules\Shipping\Services\Bosta;

use App\Modules\Shipping\Services\BostaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class BostaDateFilterDetector
{
    private BostaService $service;
    private BostaDeliveryFetcher $fetcher;

    public function __construct(BostaService $service, BostaDeliveryFetcher $fetcher)
    {
        $this->service = $service;
        $this->fetcher = $fetcher;
    }

    /**
     * Pick a (from,to) → body merge for POST /deliveries/search so different ranges yield different rows.
     *
     * @param  int|null  $postStrategyIndex  If null, tries strategy indices 0..maxStrategiesToProbe-1.
     * @return (\Closure(Carbon, Carbon): array<string, mixed>)|null
     */
    public function resolveDeliveriesSearchDateRangeMerge(?int $postStrategyIndex = null, int $maxStrategiesToProbe = 6): ?\Closure
    {
        $this->service->setLastResolvedDateWindowPostStrategy(null);

        // ── Fast path: use cached strategy from DB/config if available ────────
        $cachedStrategy = (int) config('bosta.resolved_post_strategy_index', -1);
        $cachedDateFormat = (int) config('bosta.resolved_date_format_index', -1);
        if ($cachedStrategy < 0) {
            $cachedStrategy = (int) (\App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_resolved_post_strategy_index', -1));
        }
        if ($cachedDateFormat < 0) {
            $cachedDateFormat = (int) (\App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_resolved_date_format_index', -1));
        }

        $nStrategies = $this->fetcher->getPaginationHelper()->deliveriesListPostStrategyCount();
        if ($nStrategies === 0) {
            return null;
        }

        $candidates = $this->buildDateFilterCandidates();

        // If we have a cached combo, validate it quickly (1 API call) before using
        if ($cachedStrategy >= 0 && $cachedDateFormat >= 0 && $cachedDateFormat < count($candidates) && $cachedStrategy < $nStrategies) {
            $build = $candidates[$cachedDateFormat];
            $quickCheck = $this->fetcher->listDeliveriesPage(0, 5, $cachedStrategy, $build(Carbon::now()->subDays(14), Carbon::now()), 15);
            if ($quickCheck['success'] && count($quickCheck['items']) > 0) {
                $this->service->setLastResolvedDateWindowPostStrategy($cachedStrategy);
                Log::debug('bosta:sync — using cached strategy', ['strategy' => $cachedStrategy, 'dateFormat' => $cachedDateFormat]);
                return $build;
            }
            // Cache stale — fall through to full detection
            Log::info('bosta:sync — cached strategy stale, re-detecting');
        }

        $strategies = $postStrategyIndex !== null
            ? [max(0, min($postStrategyIndex, $nStrategies - 1))]
            : range(0, min($maxStrategiesToProbe, $nStrategies) - 1);

        $r1From = Carbon::now()->subMonths(12);
        $r1To = $r1From->copy()->addMonth();
        $r2From = Carbon::now()->subDays(14);
        $r2To = Carbon::now();

        // Quick pre-check: test the first working strategy with the first date format.
        // If the API returns identical results for both date ranges, it ignores date filters.
        // Bail out immediately instead of trying all 80×16 combinations (which would take 30+ min).
        $firstCandidate = $candidates[0] ?? null;
        if ($firstCandidate !== null) {
            foreach ($strategies as $idx) {
                $m1 = $firstCandidate($r1From, $r1To);
                $m2 = $firstCandidate($r2From, $r2To);

                $p1 = $this->fetcher->listDeliveriesPage(0, 50, $idx, $m1, 15);
                if (!$p1['success']) {
                    continue;
                }
                $p2 = $this->fetcher->listDeliveriesPage(0, 50, $idx, $m2, 15);
                if (!$p2['success']) {
                    continue;
                }

                // Both succeeded — check if results differ
                $t1 = BostaResponseNormalizer::trackingSetFromListItems($p1['items']);
                $t2 = BostaResponseNormalizer::trackingSetFromListItems($p2['items']);

                if ($t1 !== [] && $t2 !== []) {
                    $inter = count(array_intersect_key($t1, $t2));
                    $den = max(1, min(count($t1), count($t2)));
                    if (($inter / $den) >= 0.35) {
                        // API ignores date filters — skip the full detection loop
                        Log::info('bosta:sync — API ignores date filters (overlap ' . round($inter / $den * 100) . '%), falling back to pagination');
                        return null;
                    }
                }
                break; // Only need to test one working strategy for this pre-check
            }
        }

        foreach ($strategies as $idx) {
            foreach ($candidates as $candidateIdx => $build) {
                if ($this->deliveriesSearchDateCandidateWorks($build, $idx, $r1From, $r1To, $r2From, $r2To)) {
                    $this->service->setLastResolvedDateWindowPostStrategy($idx);

                    // Cache the resolved combo so next run is instant
                    try {
                        \App\Modules\Foundation\AccessControl\Models\Setting::set('bosta_resolved_post_strategy_index', $idx);
                        \App\Modules\Foundation\AccessControl\Models\Setting::set('bosta_resolved_date_format_index', $candidateIdx);
                    } catch (\Throwable $e) {
                        Log::debug('bosta:sync — could not cache strategy', ['error' => $e->getMessage()]);
                    }

                    return $build;
                }
            }
        }

        return null;
    }

    /**
     * Build the list of date filter candidate closures for resolveDeliveriesSearchDateRangeMerge.
     *
     * @return list<\Closure(Carbon, Carbon): array<string, mixed>>
     */
    public function buildDateFilterCandidates(): array
    {
        $templateRaw = trim((string) config('bosta.list_search_date_filter_json', ''));

        $ms = static fn (Carbon $f, Carbon $t): array => [
            'from' => (int) ($f->timestamp * 1000),
            'to' => (int) ($t->timestamp * 1000),
        ];

        /** @var list<\Closure(Carbon, Carbon): array<string, mixed>> $candidates */
        $candidates = [];

        if ($templateRaw !== '') {
            $candidates[] = function (Carbon $f, Carbon $t) use ($templateRaw): array {
                return self::buildDateFilterFromJsonTemplateString($templateRaw, $f, $t);
            };
        }

        array_push(
            $candidates,
            $ms,
            fn (Carbon $f, Carbon $t): array => [
                'from' => $f->toIso8601String(),
                'to' => $t->toIso8601String(),
            ],
            fn (Carbon $f, Carbon $t): array => [
                'dateFrom' => $f->toDateString(),
                'dateTo' => $t->toDateString(),
            ],
            fn (Carbon $f, Carbon $t): array => [
                'pickupDateFrom' => $f->toDateString(),
                'pickupDateTo' => $t->toDateString(),
            ],
            fn (Carbon $f, Carbon $t): array => [
                'pickupDate' => [
                    'from' => $f->toDateString(),
                    'to' => $t->toDateString(),
                ],
            ],
            fn (Carbon $f, Carbon $t): array => [
                'createdAtFrom' => $f->toIso8601String(),
                'createdAtTo' => $t->toIso8601String(),
            ],
            fn (Carbon $f, Carbon $t): array => [
                'startDate' => $f->toDateString(),
                'endDate' => $t->toDateString(),
            ],
            fn (Carbon $f, Carbon $t): array => [
                'scheduledAtFrom' => $f->toIso8601String(),
                'scheduledAtTo' => $t->toIso8601String(),
            ],
            fn (Carbon $f, Carbon $t): array => [
                'dropOffDateFrom' => $f->toDateString(),
                'dropOffDateTo' => $t->toDateString(),
            ],
            fn (Carbon $f, Carbon $t): array => [
                'deliveryTime' => [
                    'from' => (int) ($f->timestamp * 1000),
                    'to' => (int) ($t->timestamp * 1000),
                ],
            ],
            fn (Carbon $f, Carbon $t): array => [
                'timeStamp' => [
                    'from' => (int) ($f->timestamp * 1000),
                    'to' => (int) ($t->timestamp * 1000),
                ],
            ],
            fn (Carbon $f, Carbon $t): array => [
                'filters' => [
                    'from' => $f->toIso8601String(),
                    'to' => $t->toIso8601String(),
                ],
            ],
            fn (Carbon $f, Carbon $t): array => [
                'criteria' => [
                    'dateFrom' => $f->toDateString(),
                    'dateTo' => $t->toDateString(),
                ],
            ],
            fn (Carbon $f, Carbon $t): array => [
                'query' => [
                    'from' => $f->toIso8601String(),
                    'to' => $t->toIso8601String(),
                ],
            ],
            fn (Carbon $f, Carbon $t): array => [
                'creationTimestamp' => [
                    'from' => (int) ($f->timestamp * 1000),
                    'to' => (int) ($t->timestamp * 1000),
                ],
            ],
            fn (Carbon $f, Carbon $t): array => [
                'updatedAt' => [
                    'from' => $f->toIso8601String(),
                    'to' => $t->toIso8601String(),
                ],
            ],
        );

        return $candidates;
    }

    /**
     * @param  \Closure(Carbon, Carbon): array<string, mixed>  $build
     */
    public function deliveriesSearchDateCandidateWorks(
        \Closure $build,
        int $postStrategyIndex,
        Carbon $r1From,
        Carbon $r1To,
        Carbon $r2From,
        Carbon $r2To
    ): bool {
        $m1 = $build($r1From, $r1To);
        $m2 = $build($r2From, $r2To);
        if ($m1 === [] && $m2 === []) {
            return false;
        }

        $p1 = $this->fetcher->listDeliveriesPage(0, min(50, 200), $postStrategyIndex, $m1, 15);
        if (! $p1['success']) {
            return false;
        }
        $p2 = $this->fetcher->listDeliveriesPage(0, min(50, 200), $postStrategyIndex, $m2, 15);
        if (! $p2['success']) {
            return false;
        }

        $t1 = BostaResponseNormalizer::trackingSetFromListItems($p1['items']);
        $t2 = BostaResponseNormalizer::trackingSetFromListItems($p2['items']);

        $first1 = $this->firstTrackingFromListItems($p1['items']);
        $first2 = $this->firstTrackingFromListItems($p2['items']);
        if ($first1 !== null && $first2 !== null && $first1 !== $first2) {
            return true;
        }

        if (($t1 === [] && $t2 !== []) || ($t1 !== [] && $t2 === [])) {
            return true;
        }

        if ($t1 === [] && $t2 === []) {
            return false;
        }

        $inter = count(array_intersect_key($t1, $t2));
        $den = max(1, min(count($t1), count($t2)));

        return ($inter / $den) < 0.35;
    }

    /**
     * @param  array<int, mixed>  $items
     */
    public function firstTrackingFromListItems(array $items): ?string
    {
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $t = BostaResponseNormalizer::trackingFromListItem($item);
            if ($t !== null && $t !== '') {
                return $t;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function buildDateFilterFromJsonTemplateString(string $raw, Carbon $f, Carbon $t): array
    {
        $placeholders = [
            '__FROM_DATE__' => $f->toDateString(),
            '__TO_DATE__' => $t->toDateString(),
            '__FROM_ISO__' => $f->toIso8601String(),
            '__TO_ISO__' => $t->toIso8601String(),
            '__FROM_MS__' => (string) (int) ($f->timestamp * 1000),
            '__TO_MS__' => (string) (int) ($t->timestamp * 1000),
        ];
        $json = strtr($raw, $placeholders);
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
