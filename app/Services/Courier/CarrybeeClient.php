<?php

namespace App\Services\Courier;

use App\Models\Order;
use App\Services\Courier\Contracts\CourierGateway;
use App\Services\Courier\DTOs\BalanceResult;
use App\Services\Courier\DTOs\ConnectionResult;
use App\Services\Courier\DTOs\ConsignmentResult;
use App\Services\Courier\DTOs\StatusResult;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CarrybeeClient implements CourierGateway
{
    public function name(): string
    {
        return 'carrybee';
    }

    public function label(): string
    {
        return 'Carrybee';
    }

    public function isEnabled(): bool
    {
        return (bool) CourierCredentials::get('carrybee.enabled', false);
    }

    public function isConfigured(): bool
    {
        return filled(CourierCredentials::get('carrybee.client_id'))
            && filled(CourierCredentials::get('carrybee.client_secret'))
            && filled(CourierCredentials::get('carrybee.client_context'));
    }

    public function testConnection(): ConnectionResult
    {
        if (! $this->isConfigured()) {
            return new ConnectionResult(false, 'Carrybee credentials are incomplete.');
        }

        try {
            $cities = $this->listCities(force: true);
            $stores = [];
            $storeNote = '';

            try {
                $stores = $this->listStores();
            } catch (Throwable $storeException) {
                $storeNote = ' (API auth & '.count($cities).' cities OK; no pickup stores returned yet: '.$storeException->getMessage().')';
            }

            return new ConnectionResult(
                true,
                'Connected to Carrybee.'.$storeNote,
                [
                    'stores' => $stores,
                    'cities_count' => count($cities),
                    'environment' => CourierCredentials::get('carrybee.environment', 'sandbox'),
                ],
            );
        } catch (Throwable $e) {
            Log::warning('carrybee.connection_failed', ['error' => $e->getMessage()]);

            return new ConnectionResult(false, $e->getMessage());
        }
    }

    public function getBalance(): BalanceResult
    {
        return new BalanceResult(
            ok: false,
            balance: null,
            message: 'Carrybee does not expose a public wallet balance endpoint. View settlements in the Carrybee merchant portal.',
            supported: false,
            meta: $this->localCodSummary(),
        );
    }

    public function createConsignment(Order $order, array $options = []): ConsignmentResult
    {
        if (! $this->isConfigured()) {
            return new ConsignmentResult(false, null, null, null, null, null, 'Carrybee is not configured.');
        }

        $storeId = trim((string) ($options['store_id'] ?? CourierCredentials::get('carrybee.store_id') ?? ''));
        if ($storeId === '') {
            return new ConsignmentResult(false, null, null, null, null, null, 'Carrybee store ID is required.');
        }

        $weightGrams = $this->resolveWeightGrams($options);
        $cod = (int) ($options['amount_to_collect'] ?? $options['cod_amount'] ?? $order->dueBalance());
        $phone = $this->normalizePhone($order->phone);
        $address = trim($order->address.($order->district ? ', '.$order->district : ''));

        $payload = [
            'store_id' => is_numeric($storeId) ? (int) $storeId : $storeId,
            'merchant_order_id' => $order->number,
            'delivery_type' => (int) ($options['delivery_type'] ?? CourierCredentials::get('carrybee.delivery_type', 1)),
            'product_type' => (int) ($options['product_type'] ?? CourierCredentials::get('carrybee.product_type', 1)),
            'recipient_name' => mb_substr($order->customer_name, 0, 100),
            'recipient_phone' => $phone,
            'recipient_address' => mb_substr($address, 0, 220),
            'item_weight' => $weightGrams,
            'item_quantity' => max(1, (int) $order->items()->sum('quantity')),
            'collectable_amount' => max(0, $cod),
            'item_description' => mb_substr($this->itemDescription($order), 0, 250),
        ];

        $note = trim((string) ($options['note'] ?? $order->delivery_note ?? ''));
        if ($note !== '') {
            $payload['special_instruction'] = mb_substr($note, 0, 250);
        }

        $location = $this->resolveLocation($address, (string) $order->district, $options);
        if (isset($location['city_id'])) {
            $payload['city_id'] = (int) $location['city_id'];
        }
        if (isset($location['zone_id'])) {
            $payload['zone_id'] = (int) $location['zone_id'];
        }
        if (isset($location['area_id'])) {
            $payload['area_id'] = (int) $location['area_id'];
        }

        try {
            $response = $this->http()->post('/api/v2/orders', $payload);
            $json = $response->json() ?? [];

            if (! $response->successful() || (bool) data_get($json, 'error', false)) {
                $message = $this->extractErrorMessage($json, 'Carrybee create failed: HTTP '.$response->status());

                return new ConsignmentResult(false, null, null, null, null, null, $message, is_array($json) ? $json : []);
            }

            $orderData = data_get($json, 'data.order', data_get($json, 'data', $json));
            $consignmentId = (string) (
                data_get($orderData, 'consignment_id')
                ?? data_get($json, 'data.consignment_id')
                ?? data_get($json, 'consignment_id')
                ?? ''
            );
            $fee = data_get($orderData, 'delivery_fee', data_get($json, 'data.delivery_fee'));
            $status = data_get($orderData, 'transfer_status', data_get($orderData, 'order_status', data_get($orderData, 'status')));
            $trackingUrl = data_get($orderData, 'tracking_url')
                ?? ($consignmentId !== '' ? 'https://carrybee.com/track/'.$consignmentId : null);

            return new ConsignmentResult(
                ok: $consignmentId !== '',
                consignmentId: $consignmentId !== '' ? $consignmentId : null,
                trackingNumber: $consignmentId !== '' ? $consignmentId : null,
                trackingUrl: is_string($trackingUrl) ? $trackingUrl : null,
                status: is_string($status) ? $status : null,
                deliveryFeeBdt: is_numeric($fee) ? (int) round((float) $fee) : null,
                message: (string) (data_get($json, 'message') ?? 'Carrybee consignment created.'),
                raw: is_array($json) ? $json : [],
            );
        } catch (Throwable $e) {
            Log::warning('carrybee.create_failed', ['order' => $order->number, 'error' => $e->getMessage()]);

            return new ConsignmentResult(false, null, null, null, null, null, $e->getMessage());
        }
    }

    public function getStatus(string $consignmentId): StatusResult
    {
        if (! $this->isConfigured()) {
            return new StatusResult(false, null, null, null, 'Carrybee is not configured.');
        }

        try {
            $response = $this->http()->get('/api/v2/orders/'.rawurlencode($consignmentId).'/details');
            $json = $response->json() ?? [];

            if (! $response->successful() || (bool) data_get($json, 'error', false)) {
                return new StatusResult(
                    false,
                    null,
                    null,
                    null,
                    $this->extractErrorMessage($json, 'Status fetch failed: HTTP '.$response->status()),
                    is_array($json) ? $json : [],
                );
            }

            $data = data_get($json, 'data.order', data_get($json, 'data', $json));
            $status = data_get($data, 'transfer_status', data_get($data, 'order_status', data_get($data, 'status')));
            $tracking = data_get($data, 'consignment_id', $consignmentId);
            $trackingString = is_string($tracking) && $tracking !== '' ? $tracking : $consignmentId;

            return new StatusResult(
                ok: true,
                status: is_string($status) ? $status : (is_scalar($status) ? (string) $status : null),
                trackingNumber: $trackingString,
                trackingUrl: 'https://carrybee.com/track/'.$trackingString,
                message: 'Status fetched.',
                raw: is_array($json) ? $json : [],
            );
        } catch (Throwable $e) {
            return new StatusResult(false, null, null, null, $e->getMessage());
        }
    }

    public function listMeta(): array
    {
        try {
            return [
                'stores' => $this->listStores(),
                'environment' => CourierCredentials::get('carrybee.environment', 'sandbox'),
                'local_cod' => $this->localCodSummary(),
            ];
        } catch (Throwable $e) {
            return [
                'error' => $e->getMessage(),
                'local_cod' => $this->localCodSummary(),
            ];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listStores(): array
    {
        $response = $this->http()->get('/api/v2/stores');
        $json = $response->json() ?? [];

        if (! $response->successful() || (bool) data_get($json, 'error', false)) {
            throw new \RuntimeException($this->extractErrorMessage($json, 'Failed to list Carrybee stores: HTTP '.$response->status()));
        }

        $stores = data_get($json, 'data.stores', data_get($json, 'data', []));

        return is_array($stores) ? array_values($stores) : [];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function listCities(bool $force = false): array
    {
        $cacheKey = 'carrybee.cities.'.CourierCredentials::get('carrybee.environment', 'sandbox');

        if (! $force) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && $cached !== []) {
                return $cached;
            }
        }

        $response = $this->http()->get('/api/v2/cities');
        $json = $response->json() ?? [];

        if (! $response->successful() || (bool) data_get($json, 'error', false)) {
            throw new \RuntimeException($this->extractErrorMessage($json, 'Carrybee auth failed: HTTP '.$response->status()));
        }

        $cities = data_get($json, 'data.cities', []);
        if (! is_array($cities)) {
            return [];
        }

        $normalized = collect($cities)
            ->filter(fn ($row): bool => is_array($row) && isset($row['id'], $row['name']))
            ->map(fn (array $row): array => ['id' => (int) $row['id'], 'name' => (string) $row['name']])
            ->values()
            ->all();

        if ($normalized !== []) {
            Cache::put($cacheKey, $normalized, now()->addHours(12));
        }

        return $normalized;
    }

    /**
     * Resolve Carrybee city_id and zone_id from the full address or district fallback.
     *
     * @param  array<string, mixed>  $options
     * @return array{city_id?: int, zone_id?: int, area_id?: int}
     */
    protected function resolveLocation(string $address, string $district, array $options = []): array
    {
        if (isset($options['city_id'], $options['zone_id'])) {
            return array_filter([
                'city_id' => (int) $options['city_id'],
                'zone_id' => (int) $options['zone_id'],
                'area_id' => isset($options['area_id']) ? (int) $options['area_id'] : null,
            ], fn ($v): bool => $v !== null);
        }

        try {
            $response = $this->http()->post('/api/v2/address-details', ['query' => $address]);
            if ($response->successful() && ! (bool) $response->json('error', false)) {
                $cityId = $response->json('data.city_id');
                $zoneId = $response->json('data.zone_id');
                $areaId = $response->json('data.area_id');

                if (is_numeric($cityId) && is_numeric($zoneId)) {
                    return array_filter([
                        'city_id' => (int) $cityId,
                        'zone_id' => (int) $zoneId,
                        'area_id' => is_numeric($areaId) ? (int) $areaId : null,
                    ], fn ($v): bool => $v !== null);
                }
            }
        } catch (Throwable) {
            // Fall through to district city lookup
        }

        if ($district !== '') {
            try {
                $needle = strtolower(trim($district));
                $match = collect($this->listCities())
                    ->first(fn (array $city): bool => strtolower(trim($city['name'])) === $needle || str_contains(strtolower($city['name']), $needle));

                if ($match) {
                    $zonesResponse = $this->http()->get('/api/v2/cities/'.$match['id'].'/zones');
                    $firstZoneId = $zonesResponse->json('data.zones.0.id');

                    if (is_numeric($firstZoneId)) {
                        return [
                            'city_id' => (int) $match['id'],
                            'zone_id' => (int) $firstZoneId,
                        ];
                    }

                    return ['city_id' => (int) $match['id']];
                }
            } catch (Throwable) {
                // Leave unset so Carrybee API responds if location is mandatory
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function resolveWeightGrams(array $options): int
    {
        if (isset($options['item_weight_grams']) && is_numeric($options['item_weight_grams'])) {
            return max(1, min(25000, (int) $options['item_weight_grams']));
        }

        if (isset($options['item_weight']) && is_numeric($options['item_weight'])) {
            $weight = (float) $options['item_weight'];
            $grams = $weight <= 25 ? (int) round($weight * 1000) : (int) round($weight);

            return max(1, min(25000, $grams));
        }

        $defaultGrams = (int) CourierCredentials::get('carrybee.default_weight_grams', 500);

        return max(1, min(25000, $defaultGrams));
    }

    protected function http(): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->timeout(30)
            ->baseUrl(rtrim(CourierCredentials::carrybeeBaseUrl(), '/'))
            ->withHeaders([
                'Client-ID' => (string) CourierCredentials::get('carrybee.client_id'),
                'Client-Secret' => (string) CourierCredentials::get('carrybee.client_secret'),
                'Client-Context' => (string) CourierCredentials::get('carrybee.client_context'),
            ]);
    }

    /**
     * @param  array<string, mixed>  $json
     */
    protected function extractErrorMessage(array $json, string $fallback): string
    {
        $causes = data_get($json, 'causes');
        if (is_array($causes) && $causes !== []) {
            $firstCause = collect($causes)->map(function ($errors, $field): string {
                $type = is_array($errors) ? (string) data_get($errors, '0.type', 'invalid') : 'invalid';

                return "{$field}: {$type}";
            })->implode(', ');

            if ($firstCause !== '') {
                return trim((string) (data_get($json, 'message') ?? 'Validation error')).' ('.$firstCause.')';
            }
        }

        return (string) (data_get($json, 'message') ?? $fallback);
    }

    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '880') && strlen($digits) > 11) {
            $digits = substr($digits, -11);
        }

        return $digits;
    }

    protected function itemDescription(Order $order): string
    {
        $names = $order->relationLoaded('items')
            ? $order->items->pluck('product_name')->all()
            : $order->items()->pluck('product_name')->all();

        $text = implode(', ', array_filter($names));

        return $text !== '' ? $text : 'Latafa order '.$order->number;
    }

    /**
     * @return array<string, int>
     */
    protected function localCodSummary(): array
    {
        $query = Order::query()->where('courier_provider', 'carrybee');

        return [
            'assigned' => (clone $query)->count(),
            'in_transit' => (clone $query)->where('status', 'shipped')->count(),
            'delivered' => (clone $query)->where('status', 'delivered')->count(),
            'open_cod_bdt' => (int) (clone $query)->whereIn('status', ['shipped', 'processing', 'quality_checked'])->get()->sum(fn (Order $o) => $o->dueBalance()),
        ];
    }
}
