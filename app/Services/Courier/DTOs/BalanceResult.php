<?php

namespace App\Services\Courier\DTOs;

class BalanceResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly bool $ok,
        public readonly ?float $balance,
        public readonly string $message,
        public readonly bool $supported = true,
        public readonly array $meta = [],
    ) {}
}
