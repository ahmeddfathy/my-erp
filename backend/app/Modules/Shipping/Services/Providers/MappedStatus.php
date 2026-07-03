<?php

namespace App\Modules\Shipping\Services\Providers;

class MappedStatus
{
    public function __construct(
        public readonly ?string $shipmentStatus,
        public readonly ?string $orderStatus,
        public readonly bool $isTerminal,
        public readonly string $confidence,
        public readonly ?string $rawLabel,
        public readonly mixed $rawCode = null
    ) {}

    public static function unknown(?string $rawLabel, mixed $rawCode = null): self
    {
        return new self(
            shipmentStatus: null,
            orderStatus: null,
            isTerminal: false,
            confidence: 'unknown',
            rawLabel: $rawLabel,
            rawCode: $rawCode
        );
    }

    public function toArray(): array
    {
        return [
            'shipmentStatus' => $this->shipmentStatus,
            'orderStatus'    => $this->orderStatus,
            'isTerminal'     => $this->isTerminal,
            'confidence'     => $this->confidence,
            'rawLabel'       => $this->rawLabel,
            'rawCode'        => $this->rawCode,
        ];
    }
}
