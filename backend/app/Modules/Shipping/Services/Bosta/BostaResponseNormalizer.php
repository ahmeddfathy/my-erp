<?php

namespace App\Modules\Shipping\Services\Bosta;

class BostaResponseNormalizer
{
    /**
     * POST /deliveries/search sometimes returns the same shape as GET detail. Use it when GET by tracking returns 404.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    public static function deliveryPayloadFromListRowIfComplete(array $item): ?array
    {
        $merged = self::normalizeDeliveryApiPayload(self::mergeNestedDeliveryRow($item));

        $state = $merged['state'] ?? data_get($merged, 'CurrentStatus.state');
        if ($state === null || ! is_numeric($state)) {
            return null;
        }

        $hasIdentity = (isset($merged['_id']) && $merged['_id'] !== '')
            || isset($merged['trackingNumber'])
            || isset($merged['tracking_number']);

        if (! $hasIdentity) {
            return null;
        }

        return $merged;
    }

    /**
     * Flatten `{ "delivery": { ... } }` list rows into one array for import logic.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function mergeNestedDeliveryRow(array $raw): array
    {
        $nested = isset($raw['delivery']) && is_array($raw['delivery']) ? $raw['delivery'] : [];

        return array_merge($nested, $raw);
    }

    /**
     * Unwrap `{ "success": true, "data": { … } }` and map `state` / `type` / city shapes used by current Bosta JSON.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function normalizeDeliveryApiPayload(array $raw): array
    {
        $d = $raw;

        if (isset($d['data']) && is_array($d['data'])) {
            $inner = $d['data'];
            if (isset($inner['_id']) || isset($inner['trackingNumber']) || isset($inner['tracking_number']) || isset($inner['state'])) {
                $d = $inner;
            }
        }

        if (isset($d['state']) && is_array($d['state'])) {
            $code = $d['state']['code'] ?? null;
            if (is_numeric($code)) {
                $d['state'] = (int) $code;
            }
        }

        if (isset($d['type']) && is_array($d['type'])) {
            if (isset($d['type']['value']) && is_string($d['type']['value'])) {
                $d['type'] = $d['type']['value'];
            } elseif (isset($d['type']['code'])) {
                $d['type'] = (string) $d['type']['code'];
            }
        }

        return $d;
    }

    /**
     * Normalize JSON body from list/search endpoints into our standard shape.
     *
     * @return array{success: bool, items: array<int, array<string, mixed>>, total: ?int, message: ?string}
     */
    public static function normalizeListDeliveriesResponse(mixed $body): array
    {
        if (! is_array($body)) {
            return ['success' => true, 'items' => [], 'total' => 0, 'message' => null];
        }

        $items = $body['deliveries'] ?? $body['Deliveries'] ?? $body['data'] ?? $body['list'] ?? [];
        if ($items === [] && isset($body['data']) && is_array($body['data'])) {
            $nested = $body['data'];
            $items = $nested['deliveries'] ?? $nested['Deliveries'] ?? $nested['items'] ?? $nested['list'] ?? [];
            if ($items === [] && isset($nested[0]) && is_array($nested[0])) {
                $items = $nested;
            }
        }
        if ($items === [] && isset($body[0]) && is_array($body[0])) {
            $items = $body;
        }

        if (is_array($items) && isset($items['deliveries']) && is_array($items['deliveries'])) {
            $items = $items['deliveries'];
        } elseif (is_array($items) && isset($items['Deliveries']) && is_array($items['Deliveries'])) {
            $items = $items['Deliveries'];
        }

        $total = $body['count'] ?? $body['totalCount'] ?? $body['total'] ?? null;
        if (! is_numeric($total) && isset($body['data']) && is_array($body['data'])) {
            $nested = $body['data'];
            $total = $nested['count'] ?? $nested['totalCount'] ?? $nested['total'] ?? $nested['totalDeliveries'] ?? null;
        }
        if (is_numeric($total)) {
            $total = (int) $total;
        } else {
            $total = null;
        }

        return [
            'success' => true,
            'items'   => is_array($items) ? $items : [],
            'total'   => $total,
            'message' => null,
        ];
    }

    /** Resolve tracking number from a row returned by {@see listDeliveriesPage}. */
    public static function trackingFromListItem(array $item): ?string
    {
        $toScan = [$item];
        foreach (['delivery', 'Delivery', 'shipment', 'Shipment', 'order', 'Order'] as $k) {
            if (isset($item[$k]) && is_array($item[$k])) {
                $toScan[] = $item[$k];
            }
        }

        foreach ($toScan as $row) {
            $t = self::extractTrackingStringFromListRow($row);
            if ($t !== null) {
                return $t;
            }
        }

        return null;
    }

    /**
     * Bosta list/search bodies vary: camelCase, snake_case, barcode, or nested tracking.
     *
     * @param  array<string, mixed>  $row
     */
    public static function extractTrackingStringFromListRow(array $row): ?string
    {
        // Prefer real tracking fields first; `barcode` is often an internal sticker id that does not work on GET …/deliveries/{id}.
        $paths = [
            'trackingNumber',
            'TrackingNumber',
            'tracking_number',
            'tracking',
            'Tracking',
            'tracking.number',
            'barcode',
            'Barcode',
        ];

        foreach ($paths as $path) {
            $v = data_get($row, $path);
            if ($v === null) {
                continue;
            }
            if (is_string($v)) {
                $t = trim($v);
                if ($t !== '') {
                    return $t;
                }
            }
            if (is_int($v)) {
                return (string) $v;
            }
            if (is_int($v)) {
                return (string) $v;
            }
            if (is_float($v)) {
                return (string) (int) $v;
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<string, bool>
     */
    public static function trackingSetFromListItems(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $t = self::trackingFromListItem($item);
            if ($t !== null && $t !== '') {
                $out[$t] = true;
            }
        }

        return $out;
    }
}
