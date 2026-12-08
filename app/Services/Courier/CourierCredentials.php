<?php

namespace App\Services\Courier;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class CourierCredentials
{
    public const GROUP = 'courier_gateways';

    /** @var list<string> */
    public const SECRET_KEYS = [
        'pathao.client_secret',
        'pathao.password',
        'pathao.webhook_secret',
        'steadfast.api_key',
        'steadfast.secret_key',
        'steadfast.webhook_secret',
        'carrybee.client_secret',
        'carrybee.client_context',
        'carrybee.webhook_secret',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $stored = Setting::group(self::GROUP);
        $defaults = self::defaults();

        $merged = array_replace_recursive($defaults, self::flattenToNested($stored));

        return $merged;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'default_provider' => config('courier.default_provider', 'pathao'),
            'pathao' => [
                'enabled' => false,
                'client_id' => config('courier.pathao.client_id'),
                'client_secret' => config('courier.pathao.client_secret'),
                'username' => config('courier.pathao.username'),
                'password' => config('courier.pathao.password'),
                'store_id' => config('courier.pathao.store_id'),
                'environment' => config('courier.pathao.environment', 'sandbox'),
                'balance_path' => config('courier.pathao.balance_path'),
                'webhook_secret' => config('courier.pathao.webhook_secret'),
                'default_weight' => config('courier.pathao.default_weight', 0.5),
                'delivery_type' => config('courier.pathao.delivery_type', 48),
            ],
            'steadfast' => [
                'enabled' => false,
                'api_key' => config('courier.steadfast.api_key'),
                'secret_key' => config('courier.steadfast.secret_key'),
                'webhook_secret' => config('courier.steadfast.webhook_secret'),
                'delivery_type' => config('courier.steadfast.delivery_type', 0),
            ],
            'carrybee' => [
                'enabled' => false,
                'client_id' => config('courier.carrybee.client_id'),
                'client_secret' => config('courier.carrybee.client_secret'),
                'client_context' => config('courier.carrybee.client_context'),
                'store_id' => config('courier.carrybee.store_id'),
                'environment' => config('courier.carrybee.environment', 'sandbox'),
                'webhook_secret' => config('courier.carrybee.webhook_secret'),
                'default_weight_grams' => config('courier.carrybee.default_weight_grams', 500),
                'delivery_type' => config('courier.carrybee.delivery_type', 1),
                'product_type' => config('courier.carrybee.product_type', 1),
            ],
        ];
    }

    public static function get(string $dotKey, mixed $default = null): mixed
    {
        $all = self::all();
        $value = data_get($all, $dotKey, $default);

        if (in_array($dotKey, self::SECRET_KEYS, true) && is_string($value) && $value !== '') {
            return self::decryptIfNeeded($value);
        }

        // Nested secrets stored under pathao.client_secret etc. when reading via data_get from decrypted flatten
        if (is_string($value) && str_starts_with($value, 'encrypted:')) {
            return self::decryptIfNeeded($value);
        }

        return $value;
    }

    /**
     * Persist gateway settings. Blank secret fields keep the previous value.
     *
     * @param  array<string, mixed>  $data  Flat or nested form state
     */
    public static function save(array $data): void
    {
        $existing = Setting::group(self::GROUP);
        $flat = self::normalizeIncoming($data);

        foreach (self::SECRET_KEYS as $secretKey) {
            $incoming = $flat[$secretKey] ?? null;
            if ($incoming === null || $incoming === '') {
                if (array_key_exists($secretKey, $existing)) {
                    $flat[$secretKey] = $existing[$secretKey];
                } else {
                    unset($flat[$secretKey]);
                }
            } else {
                $flat[$secretKey] = self::encryptValue((string) $incoming);
            }
        }

        // Decrypt non-secret nested values already stored as plain; keep booleans/ints clean
        foreach ($flat as $key => $value) {
            Setting::setValue(self::GROUP, $key, $value);
        }
    }

    public static function pathaoBaseUrl(?string $environment = null): string
    {
        $env = $environment ?? (string) self::get('pathao.environment', 'sandbox');
        $urls = config('courier.pathao.base_urls', []);

        return $urls[$env] ?? $urls['sandbox'] ?? 'https://courier-api-sandbox.pathao.com';
    }

    public static function carrybeeBaseUrl(?string $environment = null): string
    {
        $env = $environment ?? (string) self::get('carrybee.environment', 'sandbox');
        $urls = config('courier.carrybee.base_urls', []);

        return $urls[$env] ?? $urls['sandbox'] ?? 'https://sandbox.carrybee.com';
    }

    public static function encryptValue(string $plain): string
    {
        return 'encrypted:'.Crypt::encryptString($plain);
    }

    public static function decryptIfNeeded(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (! str_starts_with($value, 'encrypted:')) {
            return $value;
        }

        try {
            return Crypt::decryptString(substr($value, strlen('encrypted:')));
        } catch (Throwable) {
            return null;
        }
    }

    public static function mask(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', max(0, $len - 4)).substr($value, -4);
    }

    public static function hasSecret(string $dotKey): bool
    {
        $stored = Setting::group(self::GROUP);
        if (! empty($stored[$dotKey])) {
            return true;
        }

        $fallback = data_get(self::defaults(), $dotKey);

        return is_string($fallback) && $fallback !== '';
    }

    /**
     * Form fill: secrets shown empty; flags indicate configured.
     *
     * @return array<string, mixed>
     */
    public static function formState(): array
    {
        $all = self::all();

        return [
            'default_provider' => $all['default_provider'] ?? 'pathao',
            'pathao_enabled' => (bool) data_get($all, 'pathao.enabled', false),
            'pathao_environment' => data_get($all, 'pathao.environment', 'sandbox'),
            'pathao_client_id' => data_get($all, 'pathao.client_id'),
            'pathao_client_secret' => '',
            'pathao_client_secret_set' => self::hasSecret('pathao.client_secret'),
            'pathao_username' => data_get($all, 'pathao.username'),
            'pathao_password' => '',
            'pathao_password_set' => self::hasSecret('pathao.password'),
            'pathao_store_id' => data_get($all, 'pathao.store_id'),
            'pathao_balance_path' => data_get($all, 'pathao.balance_path'),
            'pathao_webhook_secret' => '',
            'pathao_webhook_secret_set' => self::hasSecret('pathao.webhook_secret'),
            'pathao_default_weight' => data_get($all, 'pathao.default_weight', 0.5),
            'pathao_delivery_type' => data_get($all, 'pathao.delivery_type', 48),
            'steadfast_enabled' => (bool) data_get($all, 'steadfast.enabled', false),
            'steadfast_api_key' => '',
            'steadfast_api_key_set' => self::hasSecret('steadfast.api_key'),
            'steadfast_secret_key' => '',
            'steadfast_secret_key_set' => self::hasSecret('steadfast.secret_key'),
            'steadfast_webhook_secret' => '',
            'steadfast_webhook_secret_set' => self::hasSecret('steadfast.webhook_secret'),
            'steadfast_delivery_type' => data_get($all, 'steadfast.delivery_type', 0),
            'carrybee_enabled' => (bool) data_get($all, 'carrybee.enabled', false),
            'carrybee_environment' => data_get($all, 'carrybee.environment', 'sandbox'),
            'carrybee_client_id' => data_get($all, 'carrybee.client_id'),
            'carrybee_client_secret' => '',
            'carrybee_client_secret_set' => self::hasSecret('carrybee.client_secret'),
            'carrybee_client_context' => '',
            'carrybee_client_context_set' => self::hasSecret('carrybee.client_context'),
            'carrybee_store_id' => data_get($all, 'carrybee.store_id'),
            'carrybee_webhook_secret' => '',
            'carrybee_webhook_secret_set' => self::hasSecret('carrybee.webhook_secret'),
            'carrybee_default_weight_grams' => data_get($all, 'carrybee.default_weight_grams', 500),
            'carrybee_delivery_type' => data_get($all, 'carrybee.delivery_type', 1),
            'carrybee_product_type' => data_get($all, 'carrybee.product_type', 1),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function normalizeIncoming(array $data): array
    {
        // Accept flat form keys from ManageDeliveryGateways
        if (array_key_exists('pathao_enabled', $data) || array_key_exists('steadfast_enabled', $data) || array_key_exists('carrybee_enabled', $data)) {
            return [
                'default_provider' => $data['default_provider'] ?? 'pathao',
                'pathao.enabled' => (bool) ($data['pathao_enabled'] ?? false),
                'pathao.environment' => $data['pathao_environment'] ?? 'sandbox',
                'pathao.client_id' => $data['pathao_client_id'] ?? null,
                'pathao.client_secret' => $data['pathao_client_secret'] ?? null,
                'pathao.username' => $data['pathao_username'] ?? null,
                'pathao.password' => $data['pathao_password'] ?? null,
                'pathao.store_id' => $data['pathao_store_id'] ?? null,
                'pathao.balance_path' => $data['pathao_balance_path'] ?? null,
                'pathao.webhook_secret' => $data['pathao_webhook_secret'] ?? null,
                'pathao.default_weight' => (float) ($data['pathao_default_weight'] ?? 0.5),
                'pathao.delivery_type' => (int) ($data['pathao_delivery_type'] ?? 48),
                'steadfast.enabled' => (bool) ($data['steadfast_enabled'] ?? false),
                'steadfast.api_key' => $data['steadfast_api_key'] ?? null,
                'steadfast.secret_key' => $data['steadfast_secret_key'] ?? null,
                'steadfast.webhook_secret' => $data['steadfast_webhook_secret'] ?? null,
                'steadfast.delivery_type' => (int) ($data['steadfast_delivery_type'] ?? 0),
                'carrybee.enabled' => (bool) ($data['carrybee_enabled'] ?? false),
                'carrybee.environment' => $data['carrybee_environment'] ?? 'sandbox',
                'carrybee.client_id' => $data['carrybee_client_id'] ?? null,
                'carrybee.client_secret' => $data['carrybee_client_secret'] ?? null,
                'carrybee.client_context' => $data['carrybee_client_context'] ?? null,
                'carrybee.store_id' => $data['carrybee_store_id'] ?? null,
                'carrybee.webhook_secret' => $data['carrybee_webhook_secret'] ?? null,
                'carrybee.default_weight_grams' => (int) ($data['carrybee_default_weight_grams'] ?? 500),
                'carrybee.delivery_type' => (int) ($data['carrybee_delivery_type'] ?? 1),
                'carrybee.product_type' => (int) ($data['carrybee_product_type'] ?? 1),
            ];
        }

        // Already dotted / nested
        $flat = [];
        foreach ($data as $key => $value) {
            if (is_array($value) && ! array_is_list($value)) {
                foreach (self::dotFlatten($value, (string) $key) as $dot => $v) {
                    $flat[$dot] = $v;
                }
            } else {
                $flat[(string) $key] = $value;
            }
        }

        return $flat;
    }

    /**
     * @param  array<string, mixed>  $flat
     * @return array<string, mixed>
     */
    protected static function flattenToNested(array $flat): array
    {
        $nested = [];
        foreach ($flat as $key => $value) {
            if (in_array($key, self::SECRET_KEYS, true) && is_string($value)) {
                $value = self::decryptIfNeeded($value);
            } elseif (is_string($value) && str_starts_with($value, 'encrypted:')) {
                $value = self::decryptIfNeeded($value);
            }
            data_set($nested, $key, $value);
        }

        return $nested;
    }

    /**
     * @param  array<string, mixed>  $array
     * @return array<string, mixed>
     */
    protected static function dotFlatten(array $array, string $prefix): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $dot = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value) && ! array_is_list($value)) {
                $result = array_merge($result, self::dotFlatten($value, $dot));
            } else {
                $result[$dot] = $value;
            }
        }

        return $result;
    }
}
