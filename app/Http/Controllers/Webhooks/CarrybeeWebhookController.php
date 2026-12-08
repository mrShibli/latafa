<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\Courier\CourierCredentials;
use App\Services\Courier\CourierManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrybeeWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();

        if (($payload['event'] ?? null) === 'webhook.integration') {
            $secret = (string) CourierCredentials::get('carrybee.webhook_secret');

            return response()
                ->json(['message' => 'ok'], 202)
                ->header('X-CB-Webhook-Integration-Header', $secret);
        }

        $consignmentId = (string) (
            data_get($payload, 'consignment_id')
            ?? data_get($payload, 'data.consignment_id')
            ?? data_get($payload, 'order.consignment_id')
            ?? ''
        );

        if ($consignmentId === '') {
            return response()->json(['message' => 'Missing consignment_id'], 422);
        }

        $order = Order::query()
            ->where('courier_provider', 'carrybee')
            ->where('consignment_id', $consignmentId)
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $remoteStatus = (string) (
            data_get($payload, 'transfer_status')
            ?? data_get($payload, 'order_status')
            ?? data_get($payload, 'data.transfer_status')
            ?? data_get($payload, 'data.order_status')
            ?? data_get($payload, 'status')
            ?? ''
        );

        $updates = [
            'courier_status' => $remoteStatus !== '' ? $remoteStatus : $order->courier_status,
            'courier_raw' => $payload,
        ];

        CourierManager::applyRemoteStatus($order, 'carrybee', $remoteStatus, $updates, 'carrybee_webhook');
        ActivityLog::record('order.carrybee_webhook', $order, [
            'consignment_id' => $consignmentId,
            'courier_status' => $remoteStatus,
        ]);

        return response()->json(['message' => 'ok']);
    }

    protected function authorized(Request $request): bool
    {
        $secret = CourierCredentials::get('carrybee.webhook_secret');
        if (! filled($secret)) {
            return false;
        }

        $provided = $request->header('X-CB-Webhook-Integration-Header')
            ?? $request->header('X-Carrybee-Webhook-Signature')
            ?? $request->header('X-Carrybee-Secret')
            ?? $request->header('X-Webhook-Secret')
            ?? '';

        return hash_equals((string) $secret, (string) $provided);
    }
}
