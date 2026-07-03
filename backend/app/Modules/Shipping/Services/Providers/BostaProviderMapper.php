<?php

namespace App\Modules\Shipping\Services\Providers;

use App\Modules\Shipping\Services\BostaService;

/**
 * Bosta-specific mapper. Reuses BostaService::mapStateToStatus so a single
 * source of truth exists for Bosta state codes (webhook + import + sync).
 *
 * Accepts either:
 *   - numeric state code (10, 20, 41, 45, 46, 47, ...): resolved via BostaService.
 *   - dashboard label ("Delivered", "Returned to Business", "تم التسليم"):
 *     reverse-mapped to a canonical state code first, then translated.
 */
final class BostaProviderMapper implements ShippingProviderMapperContract
{
    public function key(): string
    {
        return 'bosta';
    }

    public function name(): string
    {
        return 'بوسطة';
    }

    public function supportsBostaStateColumn(): bool
    {
        return true;
    }

    public function mapStatus($statusCode, ?string $statusLabel, array $userMapping = []): MappedStatus
    {
        $bostaType = BostaService::normalizeBostaType($userMapping['__bosta_type'] ?? null);
        unset($userMapping['__bosta_type']);

        $code = $this->normalizeCode($statusCode);
        $label = $statusLabel !== null ? trim($statusLabel) : null;

        // If user supplied an explicit mapping for this label, honor it as
        // highest priority — overrides our docs-based defaults.
        if ($label !== null && $label !== '' && isset($userMapping[$label])) {
            $mapped = $userMapping[$label];
            if ($mapped === 'auto') {
                // Let Bosta's official state/type logic below resolve this label.
            } elseif ($mapped === 'skip' || $mapped === '') {
                return new MappedStatus(null, null, false, 'mapped', $label, $code);
            } elseif ($mapped === 'exception') {
                return new MappedStatus('exception', null, false, 'mapped', $label, $code);
            } else {
                return $this->buildFromOrderStatus($mapped, $label, $code, 'mapped');
            }
        }

        // Some Bosta/export labels describe a successful exchange/partial handoff.
        // They share state 45 with normal delivery, so the label must win here.
        $labelOrderStatus = $this->orderStatusFromResolvedLabel($label);
        if ($labelOrderStatus !== null) {
            return $this->buildFromOrderStatus($labelOrderStatus, $label, $code, 'mapped');
        }

        // Fallback: if no code but we have a label, try to find its code first.
        if ($code === null && $label !== null && $label !== '') {
            $norm = mb_strtolower(trim($label));
            $norm = preg_replace('/\s+/u', ' ', $norm) ?? $norm;

            if ($norm === 'successful') {
                if (in_array($bostaType, [
                    BostaService::TYPE_CUSTOMER_RETURN_PICKUP,
                    BostaService::TYPE_EXCHANGE,
                    BostaService::TYPE_EXCHANGE_RETURN,
                    BostaService::TYPE_RTO,
                    BostaService::TYPE_PICK_AND_CHOOSE,
                ], true)) {
                    $code = 46;
                } elseif ($bostaType === null) {
                    return MappedStatus::unknown($label, null);
                } else {
                    $code = 45;
                }
            } elseif ($norm === 'in progress') {
                return MappedStatus::unknown($label, null);
            } else {
                $code = $this->reverseLookupCode($label);
            }
        }

        if ($code === null) {
            return MappedStatus::unknown($label, null);
        }

        $shipmentStatus = BostaService::mapStateToStatusForType($code, $bostaType);

        if ($shipmentStatus === null) {
            return new MappedStatus(null, null, false, 'mapped', $label, $code);
        }

        return new MappedStatus(
            shipmentStatus: $shipmentStatus,
            orderStatus: $this->bostaShipmentStatusToOrderStatus($shipmentStatus, $bostaType),
            isTerminal: in_array($shipmentStatus, ['delivered', 'returned', 'failed'], true),
            confidence: 'mapped',
            rawLabel: $label,
            rawCode: $code,
        );
    }

    private function normalizeCode($raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_int($raw)) {
            return $raw;
        }
        $s = trim((string) $raw);
        if ($s === '') {
            return null;
        }
        if (is_numeric($s)) {
            return (int) $s;
        }
        return null;
    }

    /**
     * Reverse: Bosta dashboard label → state code (best-effort, covers official labels).
     * Matches BostaService::stateLabel() entries in both ar/en.
     */
    private function reverseLookupCode(string $label): ?int
    {
        $norm = mb_strtolower(trim($label));
        $norm = preg_replace('/\s+/u', ' ', $norm) ?? $norm;

        return match ($norm) {
            'new' => 10,
            'waiting for route', 'in progress' => 20,
            'picked up from business', 'picked up from consignee' => 21,
            'picking up from consignee' => 22,
            'fulfilled' => 25,
            'picking up', 'heading to customer', 'heading to you' => 41,
            'successful' => 45,
            'unsuccessful' => 100,
            'investigation' => 102,
            'awaiting your action' => 103,
            'created' => 10,
            'returned', 'returned to origin' => 46,
            'pickup requested', 'طلب استلام' => 10,
            'route assigned', 'تم تعيين السائق', 'مسار محدد' => 20,
            'picked up', 'تم الاستلام من التاجر' => 21,
            'assigned to courier', 'تم تعيين مندوب' => 22,
            'arrived at hub', 'وصلت المحطة' => 23,
            'received at warehouse', 'ready to dispatch', 'في المخزن' => 24,
            'in transit', 'in transit between hubs', 'في الطريق للتوصيل' => 30,
            'out for delivery', 'خارج للتوصيل' => 41,
            'on the way to customer', 'في الطريق للعميل' => 43,
            'delivered', 'تم التسليم', 'exchanged & returned', 'تم الاستبدال', 'استبدال ومرتجع', 'مرتجع واستبدال', 'exchanged', 'partial delivery', 'تسليم جزئي' => 45,
            'returned to business', 'مرتجع للتاجر' => 46,
            'exception', 'exception / ndr', 'مشكلة / ndr', 'مشكلة' => 47,
            'terminated', 'منتهية' => 48,
            'canceled', 'cancelled', 'ملغاة' => 49,
            'returned to stock', 'مرتجع للمخزن' => 60,
            'lost', 'مفقودة' => 100,
            'damaged', 'تالفة' => 101,
            'under investigation', 'تحت التحقيق' => 102,
            'awaiting action', 'تحتاج تدخل' => 103,
            'archived', 'مؤرشفة' => 104,
            'on hold', 'معلقة' => 105,
            default => null,
        };
    }

    private function orderStatusFromResolvedLabel(?string $label): ?string
    {
        if ($label === null || trim($label) === '') {
            return null;
        }

        $norm = mb_strtolower(trim($label));
        $norm = preg_replace('/\s+/u', ' ', $norm) ?? $norm;

        return match ($norm) {
            'exchanged & returned',
            'exchanged and returned',
            'exchanged',
            'تم الاستبدال',
            'تم الاستبدال والاسترجاع',
            'تم الاستبدال و الاسترجاع',
            'استبدال واسترجاع',
            'استبدال و استرجاع',
            'استبدال ومرتجع',
            'مرتجع واستبدال' => 'exchanged',
            default => null,
        };
    }

    private function bostaShipmentStatusToOrderStatus(string $shipmentStatus, ?string $bostaType = null): ?string
    {
        if (BostaService::isBostaReturnPickupType($bostaType)) {
            return null;
        }

        if (in_array($shipmentStatus, ['in_transit', 'out_for_delivery'], true) && BostaService::isBostaReturnMovementType($bostaType)) {
            return 'return_in_transit';
        }

        if (in_array($shipmentStatus, ['delivered', 'returned'], true)) {
            if ($shipmentStatus === 'delivered' && BostaService::isBostaExchangeType($bostaType)) {
                return 'exchanged';
            }
            if ($shipmentStatus === 'returned' && in_array($bostaType, [BostaService::TYPE_EXCHANGE, BostaService::TYPE_EXCHANGE_RETURN], true)) {
                return 'exchanged';
            }
        }

        return match ($shipmentStatus) {
            'created'          => null, // shipment_created is set by ShippingService on create — don't downgrade
            'in_transit'       => 'shipped',
            'out_for_delivery' => 'out_for_delivery',
            'delivered'        => 'delivered',
            'returned'         => 'returned',
            'exception'        => null, // surfaces as NDR note, no auto status change
            'failed'           => 'failed_shipping',
            default            => null,
        };
    }

    private function buildFromOrderStatus(string $orderStatus, ?string $label, ?int $code, string $confidence): MappedStatus
    {
        $shipmentStatus = match ($orderStatus) {
            'delivered', 'exchanged', 'return_completed' => 'delivered',
            'returned'         => 'returned',
            'return_in_transit' => 'in_transit',
            'out_for_delivery' => 'out_for_delivery',
            'shipped'          => 'in_transit',
            'failed_shipping'  => 'failed',
            default            => null,
        };

        return new MappedStatus(
            shipmentStatus: $shipmentStatus,
            orderStatus: $orderStatus,
            isTerminal: in_array($orderStatus, ['delivered', 'returned', 'exchanged', 'return_completed', 'failed_shipping'], true),
            confidence: $confidence,
            rawLabel: $label,
            rawCode: $code,
        );
    }
}
