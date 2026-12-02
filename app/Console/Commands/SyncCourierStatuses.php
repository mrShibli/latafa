<?php

namespace App\Console\Commands;

use App\Services\DeliveryReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('couriers:sync {--limit=200 : Maximum parcels to check in one run}')]
#[Description('Pull the latest courier status for every parcel still in transit')]
class SyncCourierStatuses extends Command
{
    public function handle(DeliveryReport $report): int
    {
        $stats = $report->syncOpenParcels((int) $this->option('limit'));

        $this->info(sprintf(
            'Checked %d parcels: %d changed status, %d failed.',
            $stats['checked'],
            $stats['updated'],
            $stats['failed'],
        ));

        return self::SUCCESS;
    }
}
