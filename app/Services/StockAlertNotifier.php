<?php

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockAlert;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/**
 * Renders the admin-editable restock templates and moves alerts through Waiting, Ready and Done.
 */
class StockAlertNotifier
{
    public const MODE_AUTOMATIC = 'automatic';

    public const MODE_MANUAL = 'manual';

    /** @var list<string> */
    public const PLACEHOLDERS = ['{{customer_name}}', '{{product_name}}', '{{product_url}}', '{{price}}', '{{brand_name}}'];

    /** @var array<string, array{en: string, bn: string}> */
    public const DEFAULT_TEMPLATES = [
        'email_subject' => [
            'en' => '{{product_name}} is back in stock',
            'bn' => '{{product_name}} আবার স্টকে এসেছে',
        ],
        'email_body' => [
            'en' => "Hi {{customer_name}},\n\nGood news: {{product_name}} is back in stock at {{brand_name}} for BDT {{price}}.\nPieces are limited, so order soon:\n{{product_url}}",
            'bn' => "প্রিয় {{customer_name}},\n\nসুখবর! {{product_name}} আবার {{brand_name}}-এ পাওয়া যাচ্ছে, মূল্য {{price}} টাকা।\nপরিমাণ সীমিত, তাড়াতাড়ি অর্ডার করুন:\n{{product_url}}",
        ],
        'whatsapp' => [
            'en' => 'Hi {{customer_name}}, {{product_name}} is back in stock at {{brand_name}} (BDT {{price}}). Order here: {{product_url}}',
            'bn' => 'আসসালামু আলাইকুম {{customer_name}}, {{product_name}} আবার {{brand_name}}-এ স্টকে এসেছে (মূল্য {{price}} টাকা)। অর্ডার করুন: {{product_url}}',
        ],
    ];

    public function mode(): string
    {
        return Setting::getValue('stock_alerts', 'mode', self::MODE_AUTOMATIC) === self::MODE_MANUAL
            ? self::MODE_MANUAL
            : self::MODE_AUTOMATIC;
    }

    public function template(string $key, string $locale): string
    {
        $locale = $locale === 'en' ? 'en' : 'bn';
        $saved = Setting::getValue('stock_alerts', "{$key}_{$locale}");

        return filled($saved) ? (string) $saved : self::DEFAULT_TEMPLATES[$key][$locale];
    }

    public function render(StockAlert $alert, string $key): string
    {
        return $this->fill($this->template($key, $alert->locale), $alert->product, $alert->name, $alert->locale);
    }

    public function fill(string $template, ?Product $product, ?string $customerName, string $locale): string
    {
        $fallbackName = $locale === 'en' ? 'there' : 'গ্রাহক';

        return str_replace(self::PLACEHOLDERS, [
            filled($customerName) ? $customerName : $fallbackName,
            ($locale === 'bn' && filled($product?->name_bn)) ? $product->name_bn : ($product?->name ?? ''),
            $product ? route('products.show', $product) : url('/'),
            number_format((int) $product?->price_bdt),
            (string) (Setting::getValue('general', 'brand_name') ?: config('app.name')),
        ], $template);
    }

    public function whatsappUrl(StockAlert $alert): ?string
    {
        $number = $alert->whatsappNumber();

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($this->render($alert, 'whatsapp')) : null;
    }

    /**
     * Queues the restock email and closes the alert. Returns false when the alert cannot be emailed.
     */
    public function sendEmail(StockAlert $alert): bool
    {
        if (! $alert->canEmail() || ! $alert->product) {
            return false;
        }

        Mail::to($alert->email)->queue(new TemplatedMail(
            mailSubject: $this->render($alert, 'email_subject'),
            body: $this->render($alert, 'email_body'),
            button: ['label' => $alert->locale === 'en' ? 'Shop now' : 'এখনই কিনুন', 'url' => route('products.show', $alert->product)],
            footerNote: ($alert->locale === 'en' ? 'Stop restock emails: ' : 'রিস্টক ইমেইল বন্ধ করুন: ').route('stock-alerts.unsubscribe', $alert->token),
        ));

        $alert->forceFill(['email_sent_at' => now()])->save();
        $this->markDone($alert);

        return true;
    }

    public function markWhatsappDone(StockAlert $alert): void
    {
        $alert->forceFill(['whatsapp_done_at' => now()])->save();
        $this->markDone($alert);
    }

    public function markDone(StockAlert $alert): void
    {
        $alert->forceFill([
            'status' => StockAlert::STATUS_DONE,
            'notified' => true,
            'notified_at' => $alert->notified_at ?? now(),
            'done_at' => now(),
            'handled_by' => Auth::id(),
        ])->save();
    }

    /**
     * Called when a product's stock goes from zero to positive.
     *
     * @return array{ready: int, emailed: int}
     */
    public function productBackInStock(Product $product): array
    {
        return $this->releaseWaitingAlerts($product);
    }

    /**
     * Called when an upcoming product is published and becomes available to buy.
     *
     * @return array{ready: int, emailed: int}
     */
    public function productBecameAvailable(Product $product): array
    {
        return $this->releaseWaitingAlerts($product);
    }

    /**
     * @return array{ready: int, emailed: int}
     */
    protected function releaseWaitingAlerts(Product $product): array
    {
        $alerts = StockAlert::query()
            ->where('product_id', $product->id)
            ->where('status', StockAlert::STATUS_WAITING)
            ->get();

        StockAlert::query()->whereKey($alerts->modelKeys())->update(['status' => StockAlert::STATUS_READY]);

        $emailed = 0;
        if ($this->mode() === self::MODE_AUTOMATIC) {
            foreach ($alerts as $alert) {
                $alert->status = StockAlert::STATUS_READY;
                $alert->setRelation('product', $product);
                $emailed += $this->sendEmail($alert) ? 1 : 0;
            }
        }

        return ['ready' => $alerts->count() - $emailed, 'emailed' => $emailed];
    }

    /**
     * Ready alerts go back to waiting when the product sells out again before anyone was notified.
     */
    public function productSoldOut(Product $product): void
    {
        StockAlert::query()
            ->where('product_id', $product->id)
            ->where('status', StockAlert::STATUS_READY)
            ->update(['status' => StockAlert::STATUS_WAITING]);
    }
}
