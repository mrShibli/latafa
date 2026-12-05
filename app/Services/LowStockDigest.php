<?php

namespace App\Services;

use App\Filament\Pages\InventoryOverview;
use App\Mail\TemplatedMail;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

class LowStockDigest
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function send(): array
    {
        $to = Setting::staffAlertEmail();
        if (! $to) {
            return [
                'ok' => false,
                'message' => 'No staff alert email set (Admin → System → Email).',
            ];
        }

        $report = app(InventoryReport::class);
        $out = $report->productsWithStatus('out_of_stock');
        $low = $report->productsWithStatus('low_stock');

        if ($out->isEmpty() && $low->isEmpty()) {
            return [
                'ok' => true,
                'message' => 'No low or out-of-stock products.',
            ];
        }

        $lines = fn ($products): string => $products
            ->map(fn (Product $product): string => '- '.$product->name.' ('.$product->sku.'): '.$product->stock_qty.' left')
            ->implode("\n");

        $body = collect([
            $out->isNotEmpty() ? "Out of stock ({$out->count()}):\n".$lines($out) : null,
            $low->isNotEmpty() ? "Running low ({$low->count()}):\n".$lines($low) : null,
        ])->filter()->implode("\n\n");

        Mail::to($to)->sendNow(new TemplatedMail(
            mailSubject: 'Stock digest: '.$out->count().' out, '.$low->count().' low',
            body: $body,
            button: ['label' => 'Open stock overview', 'url' => InventoryOverview::getUrl(panel: 'admin')],
        ));

        return [
            'ok' => true,
            'message' => "Digest sent to {$to}.",
        ];
    }
}
