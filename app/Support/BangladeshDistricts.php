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

    public static function shippingFee(string $district): int
    {
        $checkout = Setting::group('checkout');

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
