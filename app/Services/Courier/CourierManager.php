<?php

namespace App\Services\Courier;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\Courier\Contracts\CourierGateway;
use App\Services\Courier\DTOs\ConsignmentResult;
use App\Services\Courier\DTOs\StatusResult;
use App\Services\OrderStatusService;
use InvalidArgumentException;

class CourierManager
{
    /** @var array<string, CourierGateway> */
    protected array $gateways;

    public function __construct(
        PathaoClient $pathao,
        SteadfastClient $steadfast,
        CarrybeeClient $carrybee,
    ) {
        $this->gateways = [
            $pathao->name() => $pathao,
            $steadfast->name() => $steadfast,
            $carrybee->name() => $carrybee,
        ];
    }

    public function gateway(string $name): CourierGateway
    {
        if (! isset($this->gateways[$name])) {
            throw new InvalidArgumentException("Unknown courier gateway [{$name}].");
        }

        return $this->gateways[$name];
    }

    /**
     * @return array<string, CourierGateway>
     */
    public function all(): array
    {
        return $this->gateways;
    }

    /**
     * @return array<string, string> name => label for enabled+configured gateways
     */
    public function assignableOptions(): array
    {
        $options = [];
        foreach ($this->gateways as $name => $gateway) {
            if ($gateway->isEnabled() && $gateway->isConfigured()) {
                $options[$name] = $gateway->label();
            }
        }

        return $options;
    }

    public function defaultProvider(): string
    {
        $default = (string) CourierCredentials::get('default_provider', 'pathao');
        $options = $this->assignableOptions();

        if (isset($options[$default])) {
            return $default;
        }

        return array_key_first($options) ?? $default;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function assign(Order $order, string $provider, array $options = []): ConsignmentResult
    {
        if (filled($order->consignment_id)) {
            return new ConsignmentResult(false, null, null, null, null, null, 'Order already has a consignment.');
        }

        if (! in_array($order->status, ['processing', 'quality_checked'], true)) {
            return new ConsignmentResult(
                false,
                null,
                null,
                null,
                null,
                null,
                'Order must be processing or quality checked before courier assignment.'
            );
        }

        $gateway = $this->gateway($provider);
        if (! $gateway->isEnabled() || ! $gateway->isConfigured()) {
            return new ConsignmentResult(false, null, null, null, null, null, $gateway->label().' is not enabled or configured.');
        }

        $result = $gateway->createConsignment($order, $options);
        if (! $result->ok || ! $result->consignmentId) {
            return $result;
        }

        $order->update([
            'courier_provider' => $provider,
            'consignment_id' => $result->consignmentId,
            'courier_status' => $result->status,
            'delivery_fee_bdt' => $result->deliveryFeeBdt,
            'courier_raw' => $result->raw,
            'courier_synced_at' => now(),
            'courier_name' => $gateway->label(),
            'courier_tracking_number' => $result->trackingNumber,
            'courier_tracking_url' => $result->trackingUrl,
            'status' => 'shipped',
            'handed_to_courier_at' => $order->handed_to_courier_at ?? now(),
        ]);

        ActivityLog::record('order.courier_assigned', $order, [
            'provider' => $provider,
            'consignment_id' => $result->consignmentId,
        ]);

        return $result;
    }

    public function refreshStatus(Order $order): StatusResult
    {
        if (! filled($order->courier_provider) || ! filled($order->consignment_id)) {
            return new StatusResult(false, null, null, null, 'Order has no courier consignment.');
        }

        $gateway = $this->gateway($order->courier_provider);
        $result = $gateway->getStatus((string) $order->consignment_id);

        if (! $result->ok) {
            return $result;
        }

        $updates = [
            'courier_status' => $result->status,
            'courier_raw' => $result->raw ?: $order->courier_raw,
        ];

        if ($result->trackingNumber) {
            $updates['courier_tracking_number'] = $result->trackingNumber;
        }
        if ($result->trackingUrl) {
            $updates['courier_tracking_url'] = $result->trackingUrl;
        }

        self::applyRemoteStatus($order, (string) $order->courier_provider, (string) ($result->status ?? ''), $updates, 'courier_refresh');
        ActivityLog::record('order.courier_status_refreshed', $order, [
            'provider' => $order->courier_provider,
            'courier_status' => $result->status,
        ]);

        return $result;
    }

    /**
     * Saves courier fields and moves the order forward when the courier status maps to a local one.
     * Returned parcels change no stock here; staff restock them with "Receive return".
     *
     * @param  array<string, mixed>  $courierUpdates
     */
    public static function applyRemoteStatus(Order $order, string $provider, string $remoteStatus, array $courierUpdates, string $source): void
    {
        $courierUpdates['courier_synced_at'] = now();
        $mapped = self::mapRemoteStatusToLocal($provider, $remoteStatus);

        if ($mapped === null || $mapped === $order->status || ! OrderStatusService::canTransition($order, $mapped)) {
            $order->update($courierUpdates);

            return;
        }

        app(OrderStatusService::class)->transition($order, $mapped, $courierUpdates, $source);
    }

    public static function mapRemoteStatusToLocal(string $provider, string $remote): ?string
    {
        $normalized = strtolower(trim($remote));
        $normalized = str_replace([' ', '-'], '_', $normalized);

        if ($provider === 'pathao') {
            return match (true) {
                in_array($normalized, ['delivered', 'delivery_completed', 'completed'], true) => 'delivered',
                in_array($normalized, ['returned', 'return', 'return_to_merchant', 'paid_return'], true) => 'returned',
                in_array($normalized, ['pickup', 'picked', 'in_transit', 'on_the_way', 'assigned_for_delivery', 'pending', 'at_the_sorting_hub'], true) => 'shipped',
                default => null,
            };
        }

        if ($provider === 'carrybee') {
            return match (true) {
                in_array($normalized, ['delivered', 'delivery_completed', 'completed'], true) => 'delivered',
                in_array($normalized, ['returned', 'return', 'return_to_merchant', 'paid_return', 'partial_return', 'cancelled', 'cancel'], true) => 'returned',
                in_array($normalized, ['pending', 'accepted', 'pickup_requested', 'assigned_for_pickup', 'picked', 'picked_up', 'in_transit', 'at_the_sorting_hub', 'at_hub', 'out_for_delivery', 'assigned_for_delivery', 'on_the_way'], true) => 'shipped',
                default => null,
            };
        }

        // Steadfast
        return match (true) {
            in_array($normalized, ['delivered', 'delivered_approval_pending'], true) => $normalized === 'delivered' ? 'delivered' : 'shipped',
            str_contains($normalized, 'return') => 'returned',
            in_array($normalized, ['cancelled', 'cancel'], true) => 'returned',
            in_array($normalized, ['in_review', 'pending', 'unknown', 'delivery_assigned', 'in_transit', 'partial_delivered'], true) => 'shipped',
            default => null,
        };
    }
}
