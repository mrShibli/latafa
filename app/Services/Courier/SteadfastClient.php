<?php

namespace App\Services\Courier;

use App\Models\Order;
use App\Services\Courier\Contracts\CourierGateway;
use App\Services\Courier\DTOs\BalanceResult;
use App\Services\Courier\DTOs\ConnectionResult;
use App\Services\Courier\DTOs\ConsignmentResult;
use App\Services\Courier\DTOs\StatusResult;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SteadfastClient implements CourierGateway
{
    public function name(): string
    {
        return 'steadfast';
    }

    public function label(): string
    {
        return 'Steadfast';
    }

    public function isEnabled(): bool
    {
        return (bool) CourierCredentials::get('steadfast.enabled', false);
    }

    public function isConfigured(): bool
    {
        return filled(CourierCredentials::get('steadfast.api_key'))
            && filled(CourierCredentials::get('steadfast.secret_key'));
    }

    public function testConnection(): ConnectionResult
    {
        if (! $this->isConfigured()) {
            return new ConnectionResult(false, 'Steadfast credentials are incomplete.');
        }

        try {
            $balance = $this->getBalance();
            if (! $balance->ok) {
                return new ConnectionResult(false, $balance->message);
            }

            return new ConnectionResult(true, 'Connected to Steadfast.', [
                'balance' => $balance->balance,
            ]);
        } catch (Throwable $e) {
            Log::warning('steadfast.connection_failed', ['error' => $e->getMessage()]);

            return new ConnectionResult(false, $e->getMessage());
        }
    }

    public function getBalance(): BalanceResult
    {
        if (! $this->isConfigured()) {
            return new BalanceResult(false, null, 'Steadfast is not configured.');
        }

        try {
            $response = $this->http()->get('/get_balance');
            $json = $response->json() ?? [];

            if (! $response->successful()) {
                return new BalanceResult(false, null, 'Balance request failed: HTTP '.$response->status(), true, $json);
            }

            $balance = data_get($json, 'current_balance', data_get($json, 'data.current_balance'));

            return new BalanceResult(
                ok: true,
                balance: is_numeric($balance) ? (float) $balance : null,
                message: 'Balance fetched.',
                supported: true,
                meta: is_array($json) ? $json : [],
            );
        } catch (Throwable $e) {
            return new BalanceResult(false, null, $e->getMessage());
        }
    }

    public function createConsignment(Order $order, array $options = []): ConsignmentResult
    {
        if (! $this->isConfigured()) {
            return new ConsignmentResult(false, null, null, null, null, null, 'Steadfast is not configured.');
        }

        $cod = (int) ($options['cod_amount'] ?? $options['amount_to_collect'] ?? $order->dueBalance());
        $phone = $this->normalizePhone($order->phone);
        $address = trim($order->address.($order->district ? ', '.$order->district : ''));

        $payload = [
            'invoice' => $order->number,
            'recipient_name' => mb_substr($order->customer_name, 0, 100),
            'recipient_phone' => $phone,
            'recipient_address' => mb_substr($address, 0, 490),
            'cod_amount' => max(0, $cod),
            'note' => mb_substr((string) ($options['note'] ?? $order->delivery_note ?? ''), 0, 480),
            'item_description' => mb_substr($this->itemDescription($order), 0, 255),
            'total_lot' => max(1, (int) $order->items()->sum('quantity')),
            'delivery_type' => (int) ($options['delivery_type'] ?? CourierCredentials::get('steadfast.delivery_type', 0)),
        ];

        if (filled($order->email)) {
            $payload['recipient_email'] = $order->email;
        }

        try {
            $response = $this->http()->post('/create_order', $payload);
            $json = $response->json() ?? [];

            if (! $response->successful() && (int) data_get($json, 'status') !== 200) {
                $message = data_get($json, 'message') ?? ('Steadfast create failed: HTTP '.$response->status());

                return new ConsignmentResult(false, null, null, null, null, null, (string) $message, $json);
            }

            $consignment = data_get($json, 'consignment', data_get($json, 'data', $json));
            $consignmentId = (string) (data_get($consignment, 'consignment_id') ?? '');
            $tracking = data_get($consignment, 'tracking_code');
            $trackingUrl = is_string($tracking) && $tracking !== ''
                ? 'https://steadfast.com.bd/t/'.$tracking
                : null;

            return new ConsignmentResult(
                ok: $consignmentId !== '',
                consignmentId: $consignmentId !== '' ? $consignmentId : null,
                trackingNumber: is_string($tracking) ? $tracking : null,
                trackingUrl: $trackingUrl,
                status: data_get($consignment, 'status'),
                deliveryFeeBdt: null,
                message: (string) (data_get($json, 'message') ?? 'Steadfast consignment created.'),
                raw: is_array($json) ? $json : [],
            );
        } catch (Throwable $e) {
            Log::warning('steadfast.create_failed', ['order' => $order->number, 'error' => $e->getMessage()]);

            return new ConsignmentResult(false, null, null, null, null, null, $e->getMessage());
        }
    }

    public function getStatus(string $consignmentId): StatusResult
    {
        try {
            $response = $this->http()->get('/status_by_cid/'.rawurlencode($consignmentId));
            $json = $response->json() ?? [];

            if (! $response->successful() && (int) data_get($json, 'status') !== 200) {
                return new StatusResult(false, null, null, null, 'Status fetch failed: HTTP '.$response->status(), $json);
            }

            $data = data_get($json, 'delivery_status') !== null
                ? $json
                : (data_get($json, 'consignment') ?? data_get($json, 'data', $json));

            $status = data_get($data, 'delivery_status', data_get($data, 'status'));
            $tracking = data_get($data, 'tracking_code');

            return new StatusResult(
                ok: true,
                status: is_string($status) ? $status : (is_scalar($status) ? (string) $status : null),
                trackingNumber: is_string($tracking) ? $tracking : null,
                trackingUrl: is_string($tracking) && $tracking !== '' ? 'https://steadfast.com.bd/t/'.$tracking : null,
                message: 'Status fetched.',
                raw: is_array($json) ? $json : [],
            );
        } catch (Throwable $e) {
            return new StatusResult(false, null, null, null, $e->getMessage());
        }
    }

    public function listMeta(): array
    {
        $balance = $this->getBalance();

        return [
            'balance' => $balance->balance,
            'balance_ok' => $balance->ok,
            'balance_message' => $balance->message,
            'local_cod' => $this->localCodSummary(),
        ];
    }

    protected function http(): PendingRequest
    {
        $base = rtrim((string) config('courier.steadfast.base_url', 'https://portal.packzy.com/api/v1'), '/');

        return Http::acceptJson()
            ->asJson()
            ->timeout(30)
            ->baseUrl($base)
            ->withHeaders([
                'Api-Key' => (string) CourierCredentials::get('steadfast.api_key'),
                'Secret-Key' => (string) CourierCredentials::get('steadfast.secret_key'),
            ]);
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
        $query = Order::query()->where('courier_provider', 'steadfast');

        return [
            'assigned' => (clone $query)->count(),
            'in_transit' => (clone $query)->where('status', 'shipped')->count(),
            'delivered' => (clone $query)->where('status', 'delivered')->count(),
            'open_cod_bdt' => (int) (clone $query)->whereIn('status', ['shipped', 'processing', 'quality_checked'])->get()->sum(fn (Order $o) => $o->dueBalance()),
        ];
    }
}
