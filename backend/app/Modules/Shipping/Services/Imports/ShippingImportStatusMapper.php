<?php

namespace App\Modules\Shipping\Services\Imports;

use App\Modules\Shipping\Services\BostaService;
use App\Modules\Shipping\Services\ShippingImportService;

class ShippingImportStatusMapper
{
    private ShippingImportService $service;

    public function __construct(ShippingImportService $service)
    {
        $this->service = $service;
    }

    public function guessSystemStatus(string $excelState): string
    {
        $normalized = strtolower(trim($excelState));
        $map = [
            'delivered'                   => 'delivered',
            'successful'                  => 'delivered',
            'returned'                    => 'return_completed',
            'returned to business'        => 'returned',
            'returned to origin'          => 'returned',
            'returned to stock'           => 'returned',
            'out for delivery'            => 'out_for_delivery',
            'out_for_delivery'            => 'out_for_delivery',
            'heading to customer'         => 'out_for_delivery',
            'heading to you'              => 'out_for_delivery',
            'waiting for business action' => 'on_hold',
            'awaiting your action'        => 'exception',
            'awaiting action'             => 'exception',
            'on hold'                     => 'exception',
            'cancelled'                   => 'cancelled_before_shipping',
            'failed'                      => 'failed_shipping',
            'lost'                        => 'failed_shipping',
            'damaged'                     => 'failed_shipping',
            'terminated'                  => 'failed_shipping',
            'unsuccessful'                => 'failed_shipping',
            'exception'                   => 'exception',
            'exception / ndr'             => 'exception',
            'ndr'                         => 'exception',
            'created'                     => 'shipment_created',
            'new'                         => 'shipment_created',
            'picked up'                   => 'shipped',
            'in progress'                 => 'shipped',
            'fulfilled'                   => 'shipped',
            'in transit'                  => 'shipped',
            'in transit between hubs'     => 'shipped',
            'received at warehouse'       => 'shipped',
            'ready to dispatch'           => 'shipped',
            'exchanged & returned'        => 'exchanged',
            'exchanged'                   => 'exchanged',
            'استبدال ومرتجع'              => 'exchanged',
            'تم الاستبدال'                => 'exchanged',
            'مرتجع واستبدال'              => 'exchanged',
            'partial delivery'            => 'delivered',
            'تسليم جزئي'                  => 'delivered',
            'تم التسليم'                 => 'delivered',
            'مرتجع'                       => 'returned',
            'خارج للتوصيل'                => 'out_for_delivery',
            'تم الشحن'                    => 'shipped',
            'ملغي'                        => 'cancelled_before_shipping',
            'ملغاة'                       => 'cancelled_before_shipping',
        ];
        return $map[$normalized] ?? 'skip';
    }

    public function guessProviderKeyFromCompany(?string $name): string
    {
        if ($name === null) return 'generic';
        $n = mb_strtolower(trim($name));
        if (str_contains($n, 'bosta') || str_contains($n, 'بوسط')) return 'bosta';
        return 'generic';
    }

    public function guessBostaPairStatus(string $statusLabel, string $bostaType): string
    {
        $normalizedType = BostaService::normalizeBostaType($bostaType);
        
        $type = BostaService::normalizeBostaType($bostaType);
        $isReturnMovementInterimState = false;
        if (in_array($type, [
            BostaService::TYPE_CUSTOMER_RETURN_PICKUP,
            BostaService::TYPE_EXCHANGE,
            BostaService::TYPE_EXCHANGE_RETURN,
            BostaService::TYPE_RTO,
            BostaService::TYPE_PICK_AND_CHOOSE,
        ], true)) {
            $label = mb_strtolower(trim($statusLabel));
            $label = preg_replace('/\s+/u', ' ', $label) ?? $label;
            $isReturnMovementInterimState = in_array($label, [
                'picked up',
                'picked up from consignee',
                'received at warehouse',
                'ready to dispatch',
                'in transit',
                'in transit between hubs',
                'heading to you',
                'heading to customer',
                'out for delivery',
                'in progress',
            ], true);
        }

        if ($isReturnMovementInterimState) {
            return 'return_in_transit';
        }

        $mapper = $this->service->getProviders()->get('bosta');
        $mapped = $mapper->mapStatus(null, $statusLabel, [
            '__bosta_type' => $bostaType,
        ]);

        if (
            $normalizedType === BostaService::TYPE_CUSTOMER_RETURN_PICKUP
            && in_array($mapped->shipmentStatus, ['delivered', 'returned'], true)
        ) {
            return 'return_completed';
        }

        return $mapped->orderStatus
            ?? match ($mapped->shipmentStatus) {
                'in_transit' => 'shipped',
                'out_for_delivery' => 'out_for_delivery',
                'delivered' => 'delivered',
                'returned' => 'returned',
                'failed' => 'failed_shipping',
                'exception' => 'exception',
                default => 'skip',
            };
    }
}
