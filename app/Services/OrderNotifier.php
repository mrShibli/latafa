<?php

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderNotifier
{
    public static function send(Order $order, string $templateKey = 'notify_order_placed'): void
    {
        $template = (string) Setting::getValue('notifications', $templateKey, '');
        if ($template === '') {
            return;
        }

        $body = str_replace(
            ['{{order_number}}', '{{customer_name}}', '{{total}}', '{{status}}'],
            [$order->number, $order->customer_name, (string) $order->total_bdt, $order->statusLabel()],
            $template
        );

        $to = $order->email;
        if ($to) {
            try {
                Mail::to($to)->sendNow(new TemplatedMail(
                    mailSubject: brand_name().' order '.$order->number,
                    body: $body,
                    button: ['label' => 'Track order', 'url' => route('orders.track', ['number' => $order->number])],
                ));
            } catch (\Throwable $e) {
                Log::warning('Order email failed', ['order' => $order->number, 'error' => $e->getMessage()]);
            }
        }

        Log::info('Order notification', [
            'order' => $order->number,
            'template' => $templateKey,
        ]);
    }
}
