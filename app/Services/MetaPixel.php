<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MetaPixel
{
    public static function pixelId(): ?string
    {
        $id = self::normalizeId(Setting::getValue('seo', 'pixel_id'));

        return $id ?? self::normalizeId(config('services.facebook.pixel_id', '3183949858469659'));
    }

    private static function normalizeId(mixed $id): ?string
    {
        if (! is_scalar($id)) {
            return null;
        }

        $id = trim((string) $id);

        if ($id === '' || preg_match('/^0+$/', $id) === 1) {
            return null;
        }

        return $id;
    }

    public static function eventId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @param  array<string, mixed>  $customData
     * @param  array<string, mixed>  $userData
     */
    public static function sendCapi(string $eventName, array $customData = [], array $userData = [], ?string $eventId = null): void
    {
        $pixelId = self::pixelId();
        $token = Setting::getSecret('seo', 'capi_token');

        if (! $pixelId || ! $token) {
            return;
        }

        $payload = [
            'data' => [[
                'event_name' => $eventName,
                'event_time' => time(),
                'event_id' => $eventId ?? self::eventId(),
                'action_source' => 'website',
                'event_source_url' => url()->current(),
                'user_data' => array_filter([
                    'client_ip_address' => request()->ip(),
                    'client_user_agent' => request()->userAgent(),
                    'em' => isset($userData['email']) ? [hash('sha256', strtolower(trim($userData['email'])))] : null,
                    'ph' => isset($userData['phone']) ? [hash('sha256', preg_replace('/\D+/', '', $userData['phone']))] : null,
                ]),
                'custom_data' => $customData,
            ]],
        ];

        $testCode = Setting::getValue('seo', 'capi_test_code');
        if ($testCode) {
            $payload['test_event_code'] = $testCode;
        }

        try {
            Http::withToken($token)
                ->timeout(5)
                ->post("https://graph.facebook.com/v19.0/{$pixelId}/events", $payload);
        } catch (\Throwable) {
            // Non-blocking for storefront.
        }
    }
}
