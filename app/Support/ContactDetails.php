<?php

namespace App\Support;

class ContactDetails
{
    public const BD_MOBILE_PATTERN = '/^01[3-9]\d{8}$/';

    /**
     * Splits a free-text "email or phone" field into a validated email or a local 01XXXXXXXXX mobile.
     *
     * @return array{email: ?string, phone: ?string}
     */
    public static function parse(string $contact): array
    {
        $contact = trim($contact);

        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return ['email' => strtolower($contact), 'phone' => null];
        }

        return ['email' => null, 'phone' => self::localMobile($contact)];
    }

    /**
     * Accepts 01XXXXXXXXX, 8801XXXXXXXXX or +880 1XXX-XXXXXX and returns 01XXXXXXXXX.
     */
    public static function localMobile(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return preg_match(self::BD_MOBILE_PATTERN, $digits) ? $digits : null;
    }

    public static function isValid(string $contact): bool
    {
        $parsed = self::parse($contact);

        return $parsed['email'] !== null || $parsed['phone'] !== null;
    }

    /**
     * International form for wa.me links, e.g. 8801712345678.
     */
    public static function whatsappNumber(?string $localMobile): ?string
    {
        return filled($localMobile) ? '88'.$localMobile : null;
    }
}
