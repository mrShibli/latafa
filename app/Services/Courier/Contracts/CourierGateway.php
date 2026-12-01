<?php

namespace App\Services\Courier\Contracts;

use App\Models\Order;
use App\Services\Courier\DTOs\BalanceResult;
use App\Services\Courier\DTOs\ConnectionResult;
use App\Services\Courier\DTOs\ConsignmentResult;
use App\Services\Courier\DTOs\StatusResult;

interface CourierGateway
{
    public function name(): string;

    public function label(): string;

    public function isConfigured(): bool;

    public function isEnabled(): bool;

    public function testConnection(): ConnectionResult;

    public function getBalance(): BalanceResult;

    /**
     * @param  array<string, mixed>  $options
     */
    public function createConsignment(Order $order, array $options = []): ConsignmentResult;

    public function getStatus(string $consignmentId): StatusResult;

    /**
     * Provider-specific metadata (stores, fees hints, etc.).
     *
     * @return array<string, mixed>
     */
    public function listMeta(): array;
}
