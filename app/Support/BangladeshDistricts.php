<?php

namespace App\Support;

use App\Models\Setting;

class BangladeshDistricts
{
    public const DHAKA_METRO = [
        'Dhaka Metro - Gulshan / Banani / Baridhara',
        'Dhaka Metro - Dhanmondi / Mohammadpur',
        'Dhaka Metro - Uttara',
        'Dhaka Metro - Mirpur / Pallabi',
        'Dhaka Metro - Motijheel / Old Dhaka',
        'Dhaka Metro - Other Areas',
    ];

    public const OUTSIDE = [
        'Gazipur',
        'Narayanganj',
        'Chattogram',
        'Sylhet',
        'Rajshahi',
        'Khulna',
        'Barishal',
        'Rangpur',
        'Mymensingh',
        'Cumilla',
        'Jessore',
        'Bogura',
        'Other District',
    ];

    public static function all(): array
    {
        return [
            'Dhaka Metro' => self::DHAKA_METRO,
            'Outside Dhaka' => self::OUTSIDE,
        ];
    }

    public static function isDhakaMetro(string $district): bool
    {
        return in_array($district, self::DHAKA_METRO, true);
    }

    /**
     * Order subtotal (BDT) at or above which delivery is free; 0 turns the offer off.
     */
    public static function freeDeliveryThreshold(): int
    {
        return max(0, (int) (Setting::group('checkout')['free_delivery_over'] ?? 0));
    }

    public static function shippingFee(string $district, ?int $subtotal = null): int
    {
        $checkout = Setting::group('checkout');
        $freeOver = self::freeDeliveryThreshold();

        if ($subtotal !== null && $freeOver > 0 && $subtotal >= $freeOver) {
            return 0;
        }

        return self::isDhakaMetro($district)
            ? (int) ($checkout['dhaka_fee'] ?? 80)
            : (int) ($checkout['outside_fee'] ?? 150);
    }

    public static function enabledPaymentMethods(): array
    {
        $checkout = Setting::group('checkout');
        $methods = [];

        if ($checkout['pay_cod'] ?? true) {
            $methods['cod'] = 'Cash on Delivery';
        }
        if ($checkout['pay_bkash'] ?? true) {
            $methods['bkash'] = 'bKash';
        }
        if ($checkout['pay_nagad'] ?? true) {
            $methods['nagad'] = 'Nagad';
        }
        if ($checkout['pay_card'] ?? true) {
            $methods['card'] = 'Card';
        }

        return $methods;
    }
}
