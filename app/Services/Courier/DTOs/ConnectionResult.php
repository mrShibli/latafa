<?php

namespace App\Services\Courier\DTOs;

class ConnectionResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly bool $ok,
        public readonly string $message,
        public readonly array $meta = [],
    ) {}
}
