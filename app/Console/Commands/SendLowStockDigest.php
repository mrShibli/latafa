<?php

namespace App\Console\Commands;

use App\Filament\Pages\InventoryOverview;
use App\Mail\TemplatedMail;
use App\Models\Product;
use App\Models\Setting;
use App\Services\InventoryReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('inventory:low-stock-digest')]
#[Description('Email the staff alert address a list of low and out-of-stock products')]
class SendLowStockDigest extends Command
{
    public function handle(InventoryReport $report): int
    {
        $to = Setting::staffAlertEmail();
        if (! $to) {
            $this->warn('No staff alert email set (Admin > System > Email). Digest skipped.');

            return self::SUCCESS;
        }

        $out = $report->productsWithStatus('out_of_stock');
        $low = $report->productsWithStatus('low_stock');

        if ($out->isEmpty() && $low->isEmpty()) {
            $this->info('No low or out-of-stock products.');

            return self::SUCCESS;
        }

        $lines = fn ($products): string => $products
            ->map(fn (Product $product): string => '- '.$product->name.' ('.$product->sku.'): '.$product->stock_qty.' left')
            ->implode("\n");

        $body = collect([
            $out->isNotEmpty() ? "Out of stock ({$out->count()}):\n".$lines($out) : null,
            $low->isNotEmpty() ? "Running low ({$low->count()}):\n".$lines($low) : null,
        ])->filter()->implode("\n\n");

        Mail::to($to)->queue(new TemplatedMail(
            mailSubject: 'Stock digest: '.$out->count().' out, '.$low->count().' low',
            body: $body,
            button: ['label' => 'Open stock overview', 'url' => InventoryOverview::getUrl(panel: 'admin')],
        ));

        $this->info("Digest queued to {$to}.");

        return self::SUCCESS;
    }
}
