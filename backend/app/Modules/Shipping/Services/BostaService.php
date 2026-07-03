<?php

namespace App\Modules\Shipping\Services;

use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\ShippingCompany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Modules\Shipping\Services\Bosta\BostaStatusMapper;
use App\Modules\Shipping\Services\Bosta\BostaResponseNormalizer;
use App\Modules\Shipping\Services\Bosta\BostaPayloadBuilder;
use App\Modules\Shipping\Services\Bosta\BostaHttpClient;
use App\Modules\Shipping\Services\Bosta\BostaAwbPrinter;
use App\Modules\Shipping\Services\Bosta\BostaDeliveryFetcher;

class BostaService
{
    // ── Package Types ────────────────────────────────────────────────────────
    public const PACKAGE_TYPES = [
        'Parcel',
        'Document',
        'Small',
        'Medium',
        'Large',
        'Light Bulky',
        'Heavy Bulky',
    ];

    // ── Bosta Type Codes ─────────────────────────────────────────────────────
    public const TYPE_SEND = 'SEND';
    public const TYPE_EXCHANGE = 'EXCHANGE';
    public const TYPE_EXCHANGE_FORWARD = 'EXCHANGE_FORWARD';
    public const TYPE_EXCHANGE_RETURN = 'EXCHANGE_RETURN';
    public const TYPE_CUSTOMER_RETURN_PICKUP = 'CUSTOMER_RETURN_PICKUP';
    public const TYPE_RTO = 'RTO';
    public const TYPE_PICK_AND_CHOOSE = 'PICK_AND_CHOOSE';

    public const BOSTA_TYPES = [
        self::TYPE_SEND,
        self::TYPE_EXCHANGE,
        self::TYPE_EXCHANGE_FORWARD,
        self::TYPE_EXCHANGE_RETURN,
        self::TYPE_CUSTOMER_RETURN_PICKUP,
        self::TYPE_RTO,
        self::TYPE_PICK_AND_CHOOSE,
    ];

    private string $baseUrl;
    private string $apiKey;
    private string $businessLocationId;
    private ?string $defaultPackageType = null;

    private int $maxRetries = 3;
    private int $baseDelayMs = 200;

    /** Post body variant index that worked for {@see resolveDeliveriesSearchDateRangeMerge} (for date-window sync). */
    private ?int $lastResolvedDateWindowPostStrategy = null;

    public function __construct(?ShippingCompany $company = null)
    {
        // Read from DB settings first (set via admin UI), fallback to .env
        $this->baseUrl            = rtrim(
            trim((string) (\App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_base_url', config('bosta.base_url')))),
            '/'
        );
        $this->apiKey             = trim((string) \App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_api_key', config('bosta.api_key')));
        $this->businessLocationId = trim((string) (\App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_business_location_id', config('bosta.business_location_id'))));

        if ($company && $company->is_bosta_account) {
            $companyBaseUrl = trim((string) ($company->bosta_base_url ?? ''));
            $companyApiKey = trim((string) ($company->bosta_api_key ?? ''));
            $companyLocationId = trim((string) ($company->bosta_business_location_id ?? ''));
            $companyPackageType = trim((string) ($company->bosta_package_type ?? ''));

            if ($companyBaseUrl !== '') {
                $this->baseUrl = rtrim($companyBaseUrl, '/');
            }
            if ($companyApiKey !== '') {
                $this->apiKey = $companyApiKey;
            }
            if ($companyLocationId !== '') {
                $this->businessLocationId = $companyLocationId;
            }
            if ($companyPackageType !== '') {
                $this->defaultPackageType = $companyPackageType;
            }
        }
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getBusinessLocationId(): string
    {
        return $this->businessLocationId;
    }

    public function getMaxRetries(): int
    {
        return $this->maxRetries;
    }

    public function getBaseDelayMs(): int
    {
        return $this->baseDelayMs;
    }

    public function setLastResolvedDateWindowPostStrategy(?int $strategy): void
    {
        $this->lastResolvedDateWindowPostStrategy = $strategy;
    }

    public function lastResolvedDateWindowPostStrategy(): ?int
    {
        return $this->lastResolvedDateWindowPostStrategy;
    }

    public function authorizationValue(): string
    {
        return (new BostaHttpClient($this))->authorizationValue();
    }

    /**
     * Check if Bosta integration is missing any critical configuration settings.
     *
     * @return string|null Error message if configuration is incomplete, or null if complete.
     */
    public function missingConfigurationMessage(): ?string
    {
        if (trim($this->apiKey) === '') {
            return 'إعدادات موديول الشحن غير مكتملة: يرجى ضبط مفتاح واجهة برمجة التطبيقات (BOSTA_API_KEY) في الإعدادات أو ملف البيئة.';
        }

        if (trim($this->baseUrl) === '') {
            return 'إعدادات موديول الشحن غير مكتملة: يرجى ضبط الرابط الأساسي لبوسطة (BOSTA_BASE_URL) في الإعدادات أو ملف البيئة.';
        }

        return null;
    }

    /**
     * Map user/API input to an API-valid package type (case-insensitive; supports legacy ALL CAPS).
     */
    public static function normalizePackageType(?string $raw): string
    {
        $configured = config('bosta.default_package_type', 'Small');
        $fallback   = in_array($configured, self::PACKAGE_TYPES, true) ? $configured : 'Small';

        if ($raw === null || trim((string) $raw) === '') {
            return $fallback;
        }

        // Strip BOM / zero-width chars (RTL UI copy-paste can poison the value Bosta validates)
        $t = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', trim((string) $raw));
        foreach (self::PACKAGE_TYPES as $allowed) {
            if (strcasecmp($t, $allowed) === 0) {
                return $allowed;
            }
        }

        $compact = strtoupper(preg_replace('/\s+/u', '', $t));
        $legacy  = [
            'PARCEL'      => 'Parcel',
            'DOCUMENT'    => 'Document',
            'SMALL'       => 'Small',
            'MEDIUM'      => 'Medium',
            'LARGE'       => 'Large',
            'LIGHTBULKY'  => 'Light Bulky',
            'HEAVYBULKY'  => 'Heavy Bulky',
        ];

        return $legacy[$compact] ?? $fallback;
    }

    private function resolvePackageType(?string $override): string
    {
        $candidate = $override;
        if ($candidate === null || trim((string) $candidate) === '') {
            $fromDb = $this->defaultPackageType
                ?? \App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_package_type');
            if (is_string($fromDb)) {
                $candidate = trim($fromDb);
            } elseif (is_array($fromDb) && isset($fromDb['packageType'])) {
                $candidate = trim((string) $fromDb['packageType']);
            } else {
                $candidate = '';
            }
        }

        return self::normalizePackageType($candidate === '' ? null : $candidate);
    }

    /**
     * Create a delivery on Bosta and return tracking number + waybill.
     * Retries up to 3 times with exponential backoff on transient failures.
     *
     * @return array{tracking_number: string, waybill_number: string, bosta_id: string}
     * @throws \RuntimeException on API failure after all retries
     */
    public function createShipment(Order $order, float $codAmount, ?string $packageTypeOverride = null): array
    {
        if (trim($this->apiKey) === '') {
            throw new \RuntimeException('Bosta: لم يُضبط مفتاح API (الإعدادات → بوسطة أو BOSTA_API_KEY في .env).');
        }

        $packageType = $this->resolvePackageType($packageTypeOverride);
        $description = BostaPayloadBuilder::buildItemsDescription($order);
        $itemsCount = max(1, (int) $order->items->sum('qty'));
        $refs         = BostaPayloadBuilder::businessReferencesFor($order);
        $deliveryItems = BostaPayloadBuilder::buildDeliveryItems($order);

        $payload = [
            'type'               => 10,
            'businessReference'  => $refs['businessReference'],
            'uniqueBusinessReference' => $refs['uniqueBusinessReference'],
            'cod'                => (int) round($codAmount),
            'dropOffAddress'     => BostaPayloadBuilder::buildAddress($order),
            'receiver'           => [
                'firstName' => BostaPayloadBuilder::extractFirstName($order->customer_name),
                'lastName'  => BostaPayloadBuilder::extractLastName($order->customer_name),
                'phone'     => $order->customer_phone,
            ],
            'deliveryItems' => $deliveryItems,
            'specs' => [
                'packageType'    => $packageType,
                'packageDetails' => [
                    'description' => $description !== '' ? $description : 'طلب #' . $order->order_number,
                    'itemsCount'  => $itemsCount,
                ],
            ],
        ];

        if ($this->businessLocationId) {
            $payload['businessLocationId'] = $this->businessLocationId;
        }

        $webhookSecret = \App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_webhook_secret', config('bosta.webhook_secret'));
        $webhookUrl = config('app.url') . '/api/webhooks/bosta/status';
        if ($webhookSecret) {
            $webhookUrl .= '?secret=' . urlencode($webhookSecret);
            $payload['webhookCustomHeaders'] = [
                'Authorization' => (string) $webhookSecret,
            ];
        }
        $payload['webhookUrl'] = $webhookUrl;

        $primaryVer = trim((string) config('bosta.deliveries_api_version', '1'));
        $client = new BostaHttpClient($this);
        $lastException = null;

        for ($attempt = 1; $attempt <= $this->maxRetries; $attempt++) {
            try {
                $response = $client->postCreateDelivery($payload, $primaryVer);

                if (!$response->successful() && $response->status() === 400) {
                    $body = $response->json() ?? [];
                    $msgRaw = $body['message'] ?? $body['error'] ?? '';
                    $msg    = is_string($msgRaw) ? $msgRaw : json_encode($msgRaw, JSON_UNESCAPED_UNICODE);
                    if (is_string($msg) && $client->shouldRetryCreateWithAlternateApiVersion($msg)) {
                        $alt = $primaryVer === '2' ? '1' : '2';
                        $response = $client->postCreateDelivery($payload, $alt);
                    }
                }

                if ($response->successful()) {
                    $data = $response->json() ?? [];
                    if (array_key_exists('success', $data) && $data['success'] === false) {
                        $msg = is_string($data['message'] ?? null)
                            ? $data['message']
                            : ($data['message'] ?? json_encode($data['message'] ?? []));
                        throw new \RuntimeException('Bosta: ' . ($msg ?: 'Request rejected'));
                    }
                    $tracking = $this->firstString($data, [
                        'trackingNumber',
                        'tracking_number',
                        'data.trackingNumber',
                        'data.tracking_number',
                        'data.delivery.trackingNumber',
                        'delivery.trackingNumber',
                        'result.trackingNumber',
                    ]);

                    $waybillFromApi = $this->firstString($data, [
                        'waybillNumber',
                        'waybill_number',
                        'AWB',
                        'awb',
                        'barcode',
                        'barCode',
                        'data.waybillNumber',
                        'data.waybill_number',
                        'data.AWB',
                        'data.awb',
                        'data.barcode',
                        'data.barCode',
                        'data.delivery.waybillNumber',
                        'data.delivery.barcode',
                        'delivery.waybillNumber',
                        'delivery.barcode',
                        'result.waybillNumber',
                        'result.barcode',
                    ]);

                    if ($tracking === '' && $waybillFromApi === '') {
                        Log::warning('Bosta createShipment response missing tracking/waybill', [
                            'order_id' => $order->id,
                            'body'     => $data,
                        ]);
                        throw new \RuntimeException('Bosta: delivery was created but no tracking/waybill was returned. Please retry or check Bosta dashboard.');
                    }

                    $safeWaybill = $waybillFromApi !== '' ? $waybillFromApi : $tracking;

                    return [
                        'bosta_id'        => $this->firstString($data, ['_id', 'id', 'data._id', 'data.id', 'data.delivery._id', 'delivery._id']),
                        'tracking_number' => $tracking,
                        'waybill_number'  => $safeWaybill,
                    ];
                }

                $body = $response->json() ?? [];
                $msgRaw = $body['message'] ?? $body['error'] ?? 'Bosta API error';
                $msg    = is_string($msgRaw) ? $msgRaw : json_encode($msgRaw, JSON_UNESCAPED_UNICODE);
                $statusCode = $response->status();

                if ($client->isRetryable($statusCode, $body)) {
                    Log::warning("Bosta createShipment attempt {$attempt} failed", [
                        'order_id' => $order->id,
                        'status'   => $statusCode,
                        'body'     => $body,
                    ]);
                    $lastException = new \RuntimeException("Bosta [attempt {$attempt}]: {$msg}");
                } else {
                    throw new \RuntimeException("Bosta: {$msg}");
                }
            } catch (\Exception $e) {
                if ($client->isNetworkError($e)) {
                    Log::warning("Bosta createShipment network error attempt {$attempt}", [
                        'order_id' => $order->id,
                        'error'    => $e->getMessage(),
                    ]);
                    $lastException = $e;
                } else {
                    throw $e;
                }
            }

            if ($attempt < $this->maxRetries) {
                $delayMs = $this->baseDelayMs * (2 ** ($attempt - 1));
                usleep($delayMs * 1000);
            }
        }

        Log::error('Bosta createShipment exhausted retries', [
            'order_id' => $order->id,
        ]);
        throw $lastException ?? new \RuntimeException('Bosta: exhausted retries');
    }

    private function firstString(array $data, array $paths): string
    {
        foreach ($paths as $path) {
            $value = data_get($data, $path);
            if (is_scalar($value)) {
                $value = trim((string) $value);
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return '';
    }

    /**
     * Cancel a delivery on Bosta.
     */
    public function cancelShipment(string $bostaId): bool
    {
        if (trim($bostaId) === '') {
            return false;
        }
        if (trim($this->apiKey) === '') {
            Log::warning('Bosta cancelShipment skipped — missing API key', ['bosta_id' => $bostaId]);
            return false;
        }

        $url = "{$this->baseUrl}/deliveries/business/cancel/{$bostaId}";
        $lastBody = null;
        $lastStatus = null;
        $client = new BostaHttpClient($this);

        for ($attempt = 1; $attempt <= $this->maxRetries; $attempt++) {
            try {
                $response = Http::timeout(30)->withHeaders([
                    'Authorization' => $this->authorizationValue(),
                    'Accept'        => 'application/json',
                ])->put($url);

                if ($response->successful()) {
                    return true;
                }

                $lastStatus = $response->status();
                $lastBody   = $response->json() ?? $response->body();

                if (! $client->isRetryable($lastStatus, is_array($lastBody) ? $lastBody : [])) {
                    Log::warning('Bosta cancelShipment rejected', [
                        'bosta_id' => $bostaId,
                        'status'   => $lastStatus,
                        'body'     => $lastBody,
                    ]);
                    return false;
                }

                Log::info("Bosta cancelShipment retryable failure (attempt {$attempt})", [
                    'bosta_id' => $bostaId,
                    'status'   => $lastStatus,
                ]);
            } catch (\Throwable $e) {
                if (! $client->isNetworkError(new \Exception($e->getMessage()))) {
                    Log::warning('Bosta cancelShipment exception', [
                        'bosta_id' => $bostaId,
                        'error'    => $e->getMessage(),
                    ]);
                    return false;
                }
                Log::info("Bosta cancelShipment network error (attempt {$attempt})", [
                    'bosta_id' => $bostaId,
                    'error'    => $e->getMessage(),
                ]);
            }

            if ($attempt < $this->maxRetries) {
                usleep($this->baseDelayMs * (2 ** ($attempt - 1)) * 1000);
            }
        }

        Log::error('Bosta cancelShipment exhausted retries', [
            'bosta_id'   => $bostaId,
            'last_status'=> $lastStatus,
            'last_body'  => $lastBody,
        ]);
        return false;
    }

    /**
     * Get current status of a delivery from Bosta.
     */
    public function getShipmentStatus(string $trackingNumber): ?array
    {
        return (new BostaDeliveryFetcher($this))->getShipmentStatus($trackingNumber);
    }

    public function listDeliveriesPage(int $pageNumber, int $limit = 50, ?int $postStrategyIndex = null, array $extraPostFields = [], int $timeoutSeconds = 30): array
    {
        return (new BostaDeliveryFetcher($this))->listDeliveriesPage($pageNumber, $limit, $postStrategyIndex, $extraPostFields, $timeoutSeconds);
    }

    public function deliveriesListPostBodyVariants(int $pageNumber, int $limit, array $extraPostFields = []): array
    {
        return (new BostaDeliveryFetcher($this))->getPaginationHelper()
            ->deliveriesListPostBodyVariants($pageNumber, $limit, $extraPostFields);
    }

    public function deliveriesListPostStrategyCount(): int
    {
        return (new BostaDeliveryFetcher($this))->getPaginationHelper()
            ->deliveriesListPostStrategyCount();
    }

    public function isDeliveriesSearchPaginationIgnored(int $limit, int $postStrategyIndex = 0, array $extraPostFields = []): bool
    {
        return (new BostaDeliveryFetcher($this))->getPaginationHelper()
            ->isDeliveriesSearchPaginationIgnored($limit, $postStrategyIndex, $extraPostFields);
    }

    public function resolveDeliveriesSearchDateRangeMerge(?int $postStrategyIndex = null, int $maxStrategiesToProbe = 6): ?\Closure
    {
        return (new BostaDeliveryFetcher($this))->getDateFilterDetector()
            ->resolveDeliveriesSearchDateRangeMerge($postStrategyIndex, $maxStrategiesToProbe);
    }

    public function fetchAllDeliveriesByDateWindows(
        ?Carbon $fromDate = null,
        ?Carbon $toDate = null,
        int $windowDays = 7,
        ?callable $onProgress = null,
        ?callable $onStatus = null,
        ?int $forceStrategyIndex = null
    ): array {
        return (new BostaDeliveryFetcher($this))->fetchAllDeliveriesByDateWindows($fromDate, $toDate, $windowDays, $onProgress, $onStatus, $forceStrategyIndex);
    }

    /**
     * Extract NDR/exception details from Bosta webhook payload.
     * Works for states 47 (NDR), 102 (Investigation), 103 (Awaiting action).
     */
    public static function extractExceptionInfo(array $payload): ?array
    {
        $state = (int) ($payload['state'] ?? 0);
        if (!in_array($state, [47, 102, 103])) {
            return null;
        }

        return [
            'reason'     => $payload['exceptionReason'] ?? $payload['exception_reason'] ?? 'Unknown',
            'code'       => $payload['exceptionCode'] ?? $payload['exception_code'] ?? null,
            'attempts'   => (int) ($payload['numberOfAttempts'] ?? $payload['attempts'] ?? 0),
            'timestamp'  => $payload['timeStamp'] ?? null,
        ];
    }

    /**
     * Get official Bosta AWB PDF for one or more deliveries.
     */
    public function printAwbs(array $trackingNumbers, string $type = 'A4', string $lang = 'ar'): array
    {
        return (new BostaAwbPrinter($this))->printAwbs($trackingNumbers, $type, $lang);
    }

    public static function deliveryPayloadFromListRowIfComplete(array $item): ?array
    {
        return BostaResponseNormalizer::deliveryPayloadFromListRowIfComplete($item);
    }

    public static function normalizeDeliveryApiPayload(array $raw): array
    {
        return BostaResponseNormalizer::normalizeDeliveryApiPayload($raw);
    }

    public static function trackingFromListItem(array $item): ?string
    {
        return BostaResponseNormalizer::trackingFromListItem($item);
    }

    public static function mapStateToStatus(int $state): ?string
    {
        return BostaStatusMapper::mapStateToStatus($state);
    }

    public static function stateLabel(int $state, string $lang = 'ar'): string
    {
        return BostaStatusMapper::stateLabel($state, $lang);
    }

    public static function stateCategories(): array
    {
        return BostaStatusMapper::stateCategories();
    }

    public static function normalizeBostaType(mixed $raw): ?string
    {
        return BostaStatusMapper::normalizeBostaType($raw);
    }

    public static function returnPickupTypeValues(): array
    {
        return BostaStatusMapper::returnPickupTypeValues();
    }

    public static function isBostaReturnPickupType(mixed $raw): bool
    {
        return BostaStatusMapper::isBostaReturnPickupType($raw);
    }

    public static function isBostaExchangeType(mixed $raw): bool
    {
        return BostaStatusMapper::isBostaExchangeType($raw);
    }

    public static function isBostaReturnMovementType(mixed $raw): bool
    {
        return BostaStatusMapper::isBostaReturnMovementType($raw);
    }

    public static function mapStateToStatusForType(int $state, mixed $bostaType = null): ?string
    {
        return BostaStatusMapper::mapStateToStatusForType($state, $bostaType);
    }

    public static function wouldRegressShipmentStatus(?string $currentStatus, string $newStatus): bool
    {
        return BostaStatusMapper::wouldRegressShipmentStatus($currentStatus, $newStatus);
    }

    public static function wouldRegressOrderStatus(?string $currentStatus, string $newStatus): bool
    {
        return BostaStatusMapper::wouldRegressOrderStatus($currentStatus, $newStatus);
    }
}
