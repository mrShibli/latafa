<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\Courier\CourierCredentials;
use App\Services\Courier\CourierManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SteadfastWebhookController extends Controller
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
            ?? data_get($payload, 'invoice')
            ?? ''
        );

        $tracking = data_get($payload, 'tracking_code');

        $order = null;
        if ($consignmentId !== '') {
            $order = Order::query()
                ->where('courier_provider', 'steadfast')
                ->where(function ($query) use ($consignmentId): void {
                    $query->where('consignment_id', $consignmentId)
                        ->orWhere('number', $consignmentId);
                })
                ->first();
        }

        if (! $order && filled($tracking)) {
            $order = Order::query()
                ->where('courier_provider', 'steadfast')
                ->where('courier_tracking_number', $tracking)
                ->first();
        }

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $remoteStatus = (string) (
            data_get($payload, 'delivery_status')
            ?? data_get($payload, 'status')
            ?? data_get($payload, 'data.status')
            ?? ''
        );

        $updates = [
            'courier_status' => $remoteStatus !== '' ? $remoteStatus : $order->courier_status,
            'courier_raw' => $payload,
        ];

        if (filled($tracking)) {
            $updates['courier_tracking_number'] = $tracking;
            $updates['courier_tracking_url'] = 'https://steadfast.com.bd/t/'.$tracking;
        }

        $mapped = CourierManager::mapRemoteStatusToLocal('steadfast', $remoteStatus);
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
        ActivityLog::record('order.steadfast_webhook', $order, [
            'consignment_id' => $order->consignment_id,
            'courier_status' => $remoteStatus,
        ]);

        return response()->json(['message' => 'ok']);
    }

    protected function authorized(Request $request): bool
    {
        $secret = CourierCredentials::get('steadfast.webhook_secret');
        if (! filled($secret)) {
            return true;
        }

        $provided = $request->header('X-Steadfast-Secret')
            ?? $request->header('X-Webhook-Secret')
            ?? $request->query('secret');

        return hash_equals((string) $secret, (string) $provided);
    }
}
