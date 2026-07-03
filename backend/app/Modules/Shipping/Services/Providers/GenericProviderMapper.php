<?php

namespace App\Modules\Shipping\Services\Providers;

class GenericProviderMapper implements ShippingProviderMapperContract
{
    public function key(): string
    {
        return 'generic';
    }

    public function name(): string
    {
        return 'شركة شحن عامة / ملف إكسيل عادي';
    }

    public function mapStatus($statusCode, ?string $statusLabel, array $userMapping = []): MappedStatus
    {
        $code = $statusCode !== null && $statusCode !== '' ? trim((string) $statusCode) : null;
        $label = $statusLabel ? trim($statusLabel) : null;

        // 1. User custom mapping first
        if ($label && isset($userMapping[$label])) {
            $mapped = $userMapping[$label];
            return new MappedStatus(
                shipmentStatus: $mapped,
                orderStatus: $this->resolveOrderStatus($mapped),
                isTerminal: in_array($mapped, ['delivered', 'returned', 'failed']),
                confidence: 'mapped',
                rawLabel: $label,
                rawCode: $code
            );
        }

        // 2. Guess from label
        if ($label) {
            $guessed = $this->guessFromLabel($label);
            if ($guessed) {
                return new MappedStatus(
                    shipmentStatus: $guessed,
                    orderStatus: $this->resolveOrderStatus($guessed),
                    isTerminal: in_array($guessed, ['delivered', 'returned', 'failed']),
                    confidence: 'guessed',
                    rawLabel: $label,
                    rawCode: $code
                );
            }
        }

        // 3. Guess from code if it's a numeric state code
        if ($code !== null && is_numeric($code)) {
            $guessed = $this->guessFromCode((int) $code);
            if ($guessed) {
                return new MappedStatus(
                    shipmentStatus: $guessed,
                    orderStatus: $this->resolveOrderStatus($guessed),
                    isTerminal: in_array($guessed, ['delivered', 'returned', 'failed']),
                    confidence: 'guessed',
                    rawLabel: $label,
                    rawCode: $code
                );
            }
        }

        return MappedStatus::unknown($label, $code);
    }

    private function resolveOrderStatus(string $shipmentStatus): ?string
    {
        return match ($shipmentStatus) {
            'out_for_delivery' => 'out_for_delivery',
            'delivered'        => 'delivered',
            'returned'         => 'returned',
            'failed'           => 'ready_for_shipping',
            default            => null,
        };
    }

    private function guessFromLabel(string $label): ?string
    {
        $labelLower = mb_strtolower(trim($label));
        $map = [
            'delivered'                     => 'delivered',
            'تم التسليم'                     => 'delivered',
            'تم تسليم'                      => 'delivered',
            'واصل'                          => 'delivered',
            'out for delivery'              => 'out_for_delivery',
            'خرج للتسليم'                    => 'out_for_delivery',
            'مع المندوب'                    => 'out_for_delivery',
            'returned'                      => 'returned',
            'مرتجع'                         => 'returned',
            'ارتجاع'                        => 'returned',
            'رفض'                           => 'returned',
            'failed'                        => 'failed',
            'فشل'                           => 'failed',
            'ملغى'                          => 'failed',
            'exception'                     => 'exception',
            'مشكلة'                         => 'exception',
            'transit'                       => 'in_transit',
            'شحن'                           => 'in_transit',
            'قيد'                           => 'in_transit',
        ];

        foreach ($map as $key => $status) {
            if ($labelLower === $key || str_contains($labelLower, $key)) {
                return $status;
            }
        }

        return null;
    }

    private function guessFromCode(int $code): ?string
    {
        // Simple heuristic for generic systems: e.g. 1=created, 2=transit, 3=out, 4=delivered, 5=returned, 6=failed
        return match ($code) {
            4       => 'delivered',
            5       => 'returned',
            6, 9    => 'failed',
            3       => 'out_for_delivery',
            2       => 'in_transit',
            1       => 'created',
            default => null,
        };
    }

    public function supportsBostaStateColumn(): bool
    {
        return false;
    }
}
