<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\Courier\CourierCredentials;
use App\Services\Courier\CourierManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PathaoWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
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
            ->where('courier_provider', 'pathao')
            ->where('consignment_id', $consignmentId)
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $remoteStatus = (string) (
            data_get($payload, 'order_status')
            ?? data_get($payload, 'data.order_status')
            ?? data_get($payload, 'status')
            ?? ''
        );

        $updates = [
            'courier_status' => $remoteStatus !== '' ? $remoteStatus : $order->courier_status,
            'courier_raw' => $payload,
        ];

        $mapped = CourierManager::mapRemoteStatusToLocal('pathao', $remoteStatus);
        if ($mapped === 'delivered') {
            $updates['status'] = 'delivered';
            $updates['delivered_at'] = $order->delivered_at ?? now();
        } elseif ($mapped === 'returned') {
            $updates['status'] = 'returned';
        } elseif ($mapped === 'shipped' && $order->status !== 'delivered') {
            $updates['status'] = 'shipped';
            $updates['handed_to_courier_at'] = $order->handed_to_courier_at ?? now();
        }

        $order->update($updates);
        ActivityLog::record('order.pathao_webhook', $order, [
            'consignment_id' => $consignmentId,
            'courier_status' => $remoteStatus,
        ]);

        return response()->json(['message' => 'ok']);
    }

    protected function authorized(Request $request): bool
    {
        $secret = CourierCredentials::get('pathao.webhook_secret');
        if (! filled($secret)) {
            return true;
        }

        $provided = $request->header('X-Pathao-Secret')
            ?? $request->header('X-Webhook-Secret')
            ?? $request->query('secret');

        return hash_equals((string) $secret, (string) $provided);
    }
}
