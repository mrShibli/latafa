<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;

/**
 * Admin-managed SMTP + sender settings. When SMTP is enabled in Admin → Email,
 * these values override .env mail config at runtime (web and queue workers).
 */
final class MailSettings
{
    public const GROUP = 'mail';

    /**
     * Apply stored mail settings onto the live Laravel mail config.
     */
    public static function apply(): void
    {
        try {
            $mail = Setting::group(self::GROUP);
        } catch (QueryException) {
            return;
        }

        if (filled($mail['from_address'] ?? null)) {
            config(['mail.from.address' => $mail['from_address']]);
        }

        if (filled($mail['from_name'] ?? null)) {
            config(['mail.from.name' => $mail['from_name']]);
        }

        if (! self::bool($mail['smtp_enabled'] ?? false)) {
            return;
        }

        $host = trim((string) ($mail['smtp_host'] ?? ''));
        if ($host === '') {
            return;
        }

        $port = (int) ($mail['smtp_port'] ?? 587);
        $scheme = self::normalizeScheme($mail['smtp_scheme'] ?? 'auto', $port);

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.username' => filled($mail['smtp_username'] ?? null) ? (string) $mail['smtp_username'] : null,
            'mail.mailers.smtp.password' => Setting::getSecret(self::GROUP, 'smtp_password'),
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.timeout' => 30,
        ]);

        self::forgetCachedMailers();
    }

    public static function isDelivering(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null, ''], true);
    }

    public static function smtpEnabledInSettings(): bool
    {
        try {
            return self::bool(Setting::getValue(self::GROUP, 'smtp_enabled', false));
        } catch (QueryException) {
            return false;
        }
    }

    /**
     * @return array{mailer: string, host: string, delivering: bool, password_set: bool}
     */
    public static function status(): array
    {
        $host = (string) (config('mail.mailers.smtp.host') ?: '');
        $port = (string) (config('mail.mailers.smtp.port') ?: '');

        return [
            'mailer' => (string) config('mail.default'),
            'host' => $host !== '' ? $host.':'.$port : '—',
            'delivering' => self::isDelivering(),
            'password_set' => Setting::hasSecret(self::GROUP, 'smtp_password'),
        ];
    }

    public static function forgetCachedMailers(): void
    {
        if (! app()->bound('mail.manager')) {
            return;
        }

        Mail::purge('smtp');
        Mail::forgetMailers();
    }

    public static function normalizeScheme(mixed $scheme, int $port): ?string
    {
        $scheme = is_string($scheme) ? strtolower(trim($scheme)) : 'auto';

        return match ($scheme) {
            'smtps', 'ssl' => 'smtps',
            'smtp', 'tls', 'starttls' => null,
            default => $port === 465 ? 'smtps' : null,
        };
    }

    protected static function bool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
