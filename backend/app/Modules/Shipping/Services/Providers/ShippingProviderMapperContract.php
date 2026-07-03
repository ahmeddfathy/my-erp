<?php

namespace App\Modules\Shipping\Services\Providers;

interface ShippingProviderMapperContract
{
    /** Unique key of the provider (e.g., 'bosta', 'generic'). */
    public function key(): string;

    /** Human-readable name of the provider. */
    public function name(): string;

    /** Map carrier-specific status code/label to system shipment and order statuses. */
    public function mapStatus($statusCode, ?string $statusLabel, array $userMapping = []): MappedStatus;

    /** Whether the provider supports storing raw integer codes in bosta_state. */
    public function supportsBostaStateColumn(): bool;
}
