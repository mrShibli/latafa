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

class PathaoClient implements CourierGateway
{
    public function name(): string
    {
        return 'pathao';
    }

    public function label(): string
    {
        return 'Pathao';
    }

    public function isEnabled(): bool
    {
        return (bool) CourierCredentials::get('pathao.enabled', false);
    }

    public function isConfigured(): bool
    {
        return filled(CourierCredentials::get('pathao.client_id'))
            && filled(CourierCredentials::get('pathao.client_secret'))
            && filled(CourierCredentials::get('pathao.username'))
            && filled(CourierCredentials::get('pathao.password'));
    }

    public function testConnection(): ConnectionResult
    {
        if (! $this->isConfigured()) {
            return new ConnectionResult(false, 'Pathao credentials are incomplete.');
        }

        try {
            $this->accessToken(force: true);
            $stores = $this->listStores();

            return new ConnectionResult(true, 'Connected to Pathao.', [
                'stores' => $stores,
                'environment' => CourierCredentials::get('pathao.environment', 'sandbox'),
            ]);
        } catch (Throwable $e) {
            Log::warning('pathao.connection_failed', ['error' => $e->getMessage()]);

            return new ConnectionResult(false, $e->getMessage());
        }
    }

    public function getBalance(): BalanceResult
    {
        $path = trim((string) CourierCredentials::get('pathao.balance_path', ''));
        if ($path === '') {
            return new BalanceResult(
                ok: false,
                balance: null,
                message: 'Pathao does not expose a public wallet balance endpoint. Set Balance API path if Pathao provided one, or use the merchant portal.',
                supported: false,
                meta: $this->localCodSummary(),
            );
        }

        try {
            $response = $this->http()->get($this->normalizePath($path));
            if (! $response->successful()) {
                return new BalanceResult(false, null, 'Balance request failed: HTTP '.$response->status(), true, [
                    'body' => $response->json(),
                ]);
            }

            $data = $response->json('data') ?? $response->json();
            $balance = data_get($data, 'balance', data_get($data, 'current_balance', data_get($data, 'wallet_balance')));

            return new BalanceResult(
                ok: true,
                balance: is_numeric($balance) ? (float) $balance : null,
                message: 'Balance fetched.',
                supported: true,
                meta: is_array($data) ? $data : ['raw' => $data],
            );
        } catch (Throwable $e) {
            return new BalanceResult(false, null, $e->getMessage(), true);
        }
    }

    public function createConsignment(Order $order, array $options = []): ConsignmentResult
    {
        if (! $this->isConfigured()) {
            return new ConsignmentResult(false, null, null, null, null, null, 'Pathao is not configured.');
        }

        $storeId = (int) ($options['store_id'] ?? CourierCredentials::get('pathao.store_id'));
        if ($storeId <= 0) {
            return new ConsignmentResult(false, null, null, null, null, null, 'Pathao store ID is required.');
        }

        $weight = (float) ($options['item_weight'] ?? CourierCredentials::get('pathao.default_weight', 0.5));
        $weight = max(0.5, min(10, $weight));
        $cod = (int) ($options['amount_to_collect'] ?? $order->dueBalance());
        $phone = $this->normalizePhone($order->phone);
        $address = trim($order->address.($order->district ? ', '.$order->district : ''));

        $payload = [
            'store_id' => $storeId,
            'merchant_order_id' => $order->number,
            'recipient_name' => mb_substr($order->customer_name, 0, 100),
            'recipient_phone' => $phone,
            'recipient_address' => mb_substr($address, 0, 220),
            'delivery_type' => (int) ($options['delivery_type'] ?? CourierCredentials::get('pathao.delivery_type', 48)),
            'item_type' => 2,
            'special_instruction' => mb_substr((string) ($options['note'] ?? $order->delivery_note ?? ''), 0, 250),
            'item_quantity' => max(1, (int) $order->items()->sum('quantity')),
            'item_weight' => (string) $weight,
            'item_description' => mb_substr($this->itemDescription($order), 0, 250),
            'amount_to_collect' => max(0, $cod),
        ];

        try {
            $response = $this->http()->post('/aladdin/api/v1/orders', $payload);
            $json = $response->json() ?? [];

            if (! $response->successful()) {
                $message = data_get($json, 'message')
                    ?? collect(data_get($json, 'errors', []))->flatten()->first()
                    ?? ('Pathao create failed: HTTP '.$response->status());

                return new ConsignmentResult(false, null, null, null, null, null, (string) $message, $json);
            }

            $data = data_get($json, 'data', $json);
            $consignmentId = (string) (data_get($data, 'consignment_id') ?? '');
            $fee = data_get($data, 'delivery_fee');

            return new ConsignmentResult(
                ok: $consignmentId !== '',
                consignmentId: $consignmentId !== '' ? $consignmentId : null,
                trackingNumber: $consignmentId !== '' ? $consignmentId : null,
                trackingUrl: $consignmentId !== '' ? 'https://pathao.com/track/'.$consignmentId : null,
                status: data_get($data, 'order_status'),
                deliveryFeeBdt: is_numeric($fee) ? (int) round((float) $fee) : null,
                message: (string) (data_get($json, 'message') ?? 'Pathao consignment created.'),
                raw: is_array($json) ? $json : [],
            );
        } catch (Throwable $e) {
            Log::warning('pathao.create_failed', ['order' => $order->number, 'error' => $e->getMessage()]);

            return new ConsignmentResult(false, null, null, null, null, null, $e->getMessage());
        }
    }

    public function getStatus(string $consignmentId): StatusResult
    {
        try {
            $response = $this->http()->get('/aladdin/api/v1/orders/'.rawurlencode($consignmentId).'/info');
            $json = $response->json() ?? [];

            if (! $response->successful()) {
                return new StatusResult(false, null, null, null, 'Status fetch failed: HTTP '.$response->status(), $json);
            }

            $data = data_get($json, 'data', $json);
            $status = data_get($data, 'order_status');

            return new StatusResult(
                ok: true,
                status: is_string($status) ? $status : null,
                trackingNumber: $consignmentId,
                trackingUrl: 'https://pathao.com/track/'.$consignmentId,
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
                'environment' => CourierCredentials::get('pathao.environment', 'sandbox'),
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
        $response = $this->http()->get('/aladdin/api/v1/stores');
        if (! $response->successful()) {
            throw new \RuntimeException('Failed to list Pathao stores: HTTP '.$response->status());
        }

        $data = $response->json('data');
        if (isset($data['data']) && is_array($data['data'])) {
            return array_values($data['data']);
        }

        return is_array($data) ? array_values($data) : [];
    }

    protected function accessToken(bool $force = false): string
    {
        $cacheKey = 'pathao.access_token.'.md5((string) CourierCredentials::get('pathao.client_id'));

        if (! $force) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $response = Http::acceptJson()
            ->asJson()
            ->timeout(30)
            ->post(rtrim(CourierCredentials::pathaoBaseUrl(), '/').'/aladdin/api/v1/issue-token', [
                'client_id' => CourierCredentials::get('pathao.client_id'),
                'client_secret' => CourierCredentials::get('pathao.client_secret'),
                'username' => CourierCredentials::get('pathao.username'),
                'password' => CourierCredentials::get('pathao.password'),
                'grant_type' => 'password',
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Pathao auth failed: HTTP '.$response->status().' '.($response->json('message') ?? ''));
        }

        $token = (string) $response->json('access_token');
        $expires = max(60, (int) ($response->json('expires_in') ?? 3600) - 60);
        Cache::put($cacheKey, $token, $expires);

        $refresh = $response->json('refresh_token');
        if (is_string($refresh) && $refresh !== '') {
            Cache::put($cacheKey.'.refresh', $refresh, now()->addDays(30));
        }

        return $token;
    }

    protected function http(): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->timeout(30)
            ->baseUrl(rtrim(CourierCredentials::pathaoBaseUrl(), '/'))
            ->withToken($this->accessToken());
    }

    protected function normalizePath(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return '/'.ltrim($path, '/');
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
        $query = Order::query()->where('courier_provider', 'pathao');

        return [
            'assigned' => (clone $query)->count(),
            'in_transit' => (clone $query)->where('status', 'shipped')->count(),
            'delivered' => (clone $query)->where('status', 'delivered')->count(),
            'open_cod_bdt' => (int) (clone $query)->whereIn('status', ['shipped', 'processing', 'quality_checked'])->get()->sum(fn (Order $o) => $o->dueBalance()),
        ];
    }
}
