<?php

namespace App\Console\Commands;

use App\Services\LowStockDigest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('inventory:low-stock-digest')]
#[Description('Email the staff alert address a list of low and out-of-stock products')]
class SendLowStockDigest extends Command
{
    public function handle(LowStockDigest $digest): int
    {
        $result = $digest->send();

        if ($result['ok']) {
            $this->info($result['message']);
        } else {
            $this->warn($result['message']);
        }

        return self::SUCCESS;
    }
}
