<?php

namespace App\Services\Courier\DTOs;

class StatusResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $status,
        public readonly ?string $trackingNumber,
        public readonly ?string $trackingUrl,
        public readonly string $message,
        public readonly array $raw = [],
    ) {}
}
