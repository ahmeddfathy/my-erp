<?php

namespace App\Console\Commands;

use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Services\BostaService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class BostaSyncAllDeliveries extends Command
{
    protected $signature = 'bosta:sync-all
                            {--from= : تاريخ البداية (YYYY-MM-DD) — الافتراضي: سنة من اليوم}
                            {--to=   : تاريخ النهاية (YYYY-MM-DD) — الافتراضي: اليوم}
                            {--window=7 : حجم النافذة الزمنية بالأيام}
                            {--strategy= : فرض استخدام strategy معينة (رقم 0-based) — يتجاوز الكاش}
                            {--max-detect=6 : الحد الأقصى لاستكشاف الـ strategies عند التحقق التلقائي}
                            {--dry-run  : جيب فقط ولا تحفظ في الداتابيز}';

    protected $description = 'جلب كل الشحنات من Bosta بتقسيم الفترة لنوافذ زمنية (يتجاوز مشكلة الـ pagination)';

    public function handle(): int
    {
        // Bosta integration bypass switch
        if (true) {
            $this->warn('Bosta integration is disabled/inactive.');
            return Command::SUCCESS;
        }

        $from      = $this->option('from')
            ? Carbon::parse($this->option('from'))->startOfDay()
            : Carbon::now()->subYear()->startOfDay();

        $to        = $this->option('to')
            ? Carbon::parse($this->option('to'))->endOfDay()
            : Carbon::now()->endOfDay();

        $window    = max(1, (int) $this->option('window'));
        $dryRun    = $this->option('dry-run');
        $strategy  = $this->option('strategy') !== null ? (int) $this->option('strategy') : null;
        $maxDetect = max(1, (int) ($this->option('max-detect') ?? 6));

        $this->info("بوسطة — جلب كل الشحنات");
        $this->line("  الفترة : {$from->toDateString()} → {$to->toDateString()}");
        $this->line("  النافذة: {$window} أيام");
        if ($strategy !== null) {
            $this->line("  strategy: {$strategy} (مفروضة)");
        }
        if ($dryRun) {
            $this->warn("  [dry-run] لن يتم الحفظ في الداتابيز");
        }
        $this->newLine();

        $service = new BostaService();

        $result = $service->fetchAllDeliveriesByDateWindows(
            fromDate:            $from,
            toDate:              $to,
            windowDays:          $window,
            onProgress:          function (int $fetched, int $windowsDone, string $label) {
                $this->line("  [{$windowsDone}] {$label} — {$fetched} شحنة حتى الآن");
            },
            forceStrategyIndex:  $strategy,
            maxDetect:           $maxDetect,
        );

        if (! $result['success']) {
            $this->error("فشل الجلب: " . ($result['message'] ?? 'خطأ غير معروف'));
            return Command::FAILURE;
        }

        $total = $result['total'];
        $this->newLine();
        $this->info("تم جلب {$total} شحنة في {$result['windows_fetched']} نافذة.");

        if ($total === 0) {
            $this->warn("لا توجد شحنات في هذه الفترة.");
            return Command::SUCCESS;
        }

        if ($dryRun) {
            $this->line("أول 5 tracking numbers:");
            $shown = 0;
            foreach ($result['items'] as $item) {
                $trk = BostaService::trackingFromListItem($item);
                if ($trk) {
                    $this->line("  - {$trk}");
                    if (++$shown >= 5) break;
                }
            }
            return Command::SUCCESS;
        }

        // ── حفظ في الداتابيز ──────────────────────────────────────────────────
        $this->newLine();
        $this->info("جاري الحفظ في الداتابيز...");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $created  = 0;
        $updated  = 0;
        $skipped  = 0;

        foreach ($result['items'] as $raw) {
            $tracking = BostaService::trackingFromListItem($raw);
            if (! $tracking) {
                $skipped++;
                $bar->advance();
                continue;
            }

            // Merge nested delivery object into a flat map for field extraction
            $nested = isset($raw['delivery']) && is_array($raw['delivery']) ? $raw['delivery'] : [];
            $merged = array_merge($nested, $raw);

            // ── State: API returns {"code":46,"value":"Delivered"} or plain int ──
            $stateRaw = $merged['state'] ?? null;
            if (is_array($stateRaw)) {
                $stateCode = is_numeric($stateRaw['code'] ?? null) ? (int) $stateRaw['code'] : null;
            } elseif (is_numeric($stateRaw)) {
                $stateCode = (int) $stateRaw;
            } else {
                $stateCode = null;
            }

            $status = $stateCode !== null
                ? (BostaService::mapStateToStatus($stateCode) ?? 'created')
                : 'created';

            // ── Governorate: city object has nameAr/name ──
            $cityRaw     = data_get($merged, 'dropOffAddress.city');
            $governorate = is_array($cityRaw)
                ? ($cityRaw['nameAr'] ?? $cityRaw['name'] ?? null)
                : (is_string($cityRaw) && $cityRaw !== '' ? $cityRaw : null);
            $governorate = $governorate
                ?? data_get($merged, 'dropOffAddress.firstLine')
                ?? data_get($merged, 'city')
                ?? null;

            // ── Type: {"value":"Send",...} or plain string ──
            $typeRaw   = $merged['type'] ?? null;
            $bostaType = is_array($typeRaw)
                ? ($typeRaw['value'] ?? $typeRaw['code'] ?? null)
                : (is_string($typeRaw) && $typeRaw !== '' ? $typeRaw : null);

            // ── Attempts ──
            $attempts = $merged['attemptsCount'] ?? $merged['numberOfAttempts'] ?? $merged['attempts'] ?? null;

            // ── Delivery date & event timestamp ──
            $stateDeliveryTime = is_array($stateRaw)
                ? ($stateRaw['deliveryTime'] ?? $stateRaw['returnedToBusiness'] ?? null)
                : null;
            $deliveredAt = $stateDeliveryTime
                ?? data_get($merged, 'state.deliveryTime')
                ?? data_get($merged, 'state.returnedToBusiness')
                ?? $merged['deliveryTime']
                ?? null;

            $eventAt = $stateDeliveryTime
                ?? data_get($merged, 'state.deliveryTime')
                ?? $merged['timeStamp']
                ?? $merged['updatedAt']
                ?? $merged['updated_at']
                ?? null;

            // ── Exception code ──
            $exceptionCode = (is_array($stateRaw) ? ($stateRaw['lastExceptionCode'] ?? null) : null)
                ?? data_get($merged, 'state.lastExceptionCode')
                ?? $merged['lastExceptionCode']
                ?? $merged['exceptionCode']
                ?? $merged['exception_code']
                ?? null;

            // ── Delivery promise date (SLA) ──
            $deliveryPromiseDate = data_get($merged, 'sla.orderSla.orderSlaTimestamp')
                ?? $merged['promisedDeliveryDate']
                ?? null;

            // ── COD ──
            $codAmount = data_get($merged, 'cod.amount')
                ?? (is_numeric($merged['cod'] ?? null) ? $merged['cod'] : null);

            $existing = Shipment::where('bosta_tracking_number', $tracking)->first();

            $data = [
                'bosta_id'                    => $merged['_id'] ?? null,
                'bosta_state'                 => $stateCode,
                'bosta_type'                  => $bostaType ? (string) $bostaType : null,
                'bosta_cod'                   => $codAmount,
                'bosta_event_at'              => $eventAt ? Carbon::parse($eventAt) : null,
                'bosta_attempts'              => is_numeric($attempts) ? (int) $attempts : null,
                'bosta_exception_code'        => $exceptionCode,
                'bosta_exception_reason'      => $merged['exceptionReason'] ?? $merged['exception_reason'] ?? null,
                'bosta_confirmed_delivery'    => isset($merged['isConfirmedDelivery']) ? (bool) $merged['isConfirmedDelivery'] : null,
                'bosta_delivery_promise_date' => $deliveryPromiseDate ? Carbon::parse($deliveryPromiseDate) : null,
                'bosta_last_payload'          => $raw,  // raw API payload, not normalized
                'bosta_last_synced_at'        => now(),
                'status'                      => $status,
                'delivered_at'                => $deliveredAt ? Carbon::parse($deliveredAt) : null,
            ];

            if ($governorate) {
                $data['governorate'] = $governorate;
            }

            if ($existing) {
                $existing->update($data);
                $updated++;
            } else {
                Shipment::create(array_merge($data, [
                    'bosta_tracking_number' => $tracking,
                    'link_source'           => Shipment::LINK_SOURCE_BOSTA_EXTERNAL,
                    'type'                  => 'integrated',
                ]));
                $created++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("✓ منتهي:");
        $this->line("  جديدة  : {$created}");
        $this->line("  محدّثة : {$updated}");
        $this->line("  متجاهلة (بدون tracking): {$skipped}");

        Log::info('bosta:sync-all', [
            'from'    => $from->toDateString(),
            'to'      => $to->toDateString(),
            'fetched' => $total,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ]);

        return Command::SUCCESS;
    }
}
