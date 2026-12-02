<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\StoredFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Uploads go to the active storage (server or Cloudflare R2); each file remembers where it went.
 * A file with no record predates the switch and is on the server.
 */
class MediaStorage
{
    public const SERVER = 'public';

    public const R2 = 'r2';

    public const SETTING_GROUP = 'storage';

    protected const R2_FILES_CACHE_KEY = 'media.has_r2_files';

    /** @var array<string, string> */
    protected static array $resolved = [];

    public static function active(): string
    {
        return Setting::getValue(self::SETTING_GROUP, 'active') === self::R2 ? self::R2 : self::SERVER;
    }

    public static function diskNameFor(string $path): string
    {
        $path = self::normalise($path);

        if (isset(self::$resolved[$path])) {
            return self::$resolved[$path];
        }

        if (! self::hasR2Files()) {
            return self::SERVER;
        }

        return self::$resolved[$path] = StoredFile::query()->where('path', $path)->value('disk') ?? self::SERVER;
    }

    public static function diskFor(string $path): Filesystem
    {
        return Storage::disk(self::diskNameFor($path));
    }

    /**
     * Skips the lookup query entirely until something has been saved on R2.
     */
    public static function hasR2Files(): bool
    {
        return Cache::rememberForever(self::R2_FILES_CACHE_KEY, fn (): bool => StoredFile::query()->where('disk', self::R2)->exists());
    }

    public static function record(string $path, string $disk, ?int $size = null, ?string $mimeType = null): void
    {
        $path = self::normalise($path);

        StoredFile::query()->updateOrCreate(['path' => $path], [
            'disk' => $disk,
            'size' => $size,
            'mime_type' => $mimeType,
            'uploaded_by' => auth()->id(),
        ]);

        self::$resolved[$path] = $disk;
        Cache::forget(self::R2_FILES_CACHE_KEY);
    }

    public static function forget(string $path): void
    {
        $path = self::normalise($path);

        StoredFile::query()->where('path', $path)->delete();
        unset(self::$resolved[$path]);
        Cache::forget(self::R2_FILES_CACHE_KEY);
    }

    public static function flushResolved(): void
    {
        self::$resolved = [];
        Cache::forget(self::R2_FILES_CACHE_KEY);
    }

    /**
     * A local file path for tools that cannot read remote files (the catalog PDF builder).
     * Remote files are copied to a temporary file the caller should delete.
     *
     * @return array{path: string, temporary: bool}|null
     */
    public static function localCopy(string $path): ?array
    {
        $disk = self::diskFor($path);

        if (self::diskNameFor($path) === self::SERVER) {
            $local = $disk->path($path);

            return is_file($local) ? ['path' => $local, 'temporary' => false] : null;
        }

        $contents = rescue(fn () => $disk->get($path), null, report: false);

        if (! is_string($contents)) {
            return null;
        }

        $temporary = sys_get_temp_dir().'/latafa-media-'.Str::random(12).'.'.pathinfo($path, PATHINFO_EXTENSION);
        file_put_contents($temporary, $contents);

        return ['path' => $temporary, 'temporary' => true];
    }

    /**
     * @return array{account_id: string, access_key_id: string, secret_access_key: ?string, bucket: string, endpoint: string, public_url: string, prefix: string}
     */
    public static function r2Settings(): array
    {
        $saved = Setting::group(self::SETTING_GROUP);

        return [
            'account_id' => (string) ($saved['r2_account_id'] ?? ''),
            'access_key_id' => (string) ($saved['r2_access_key_id'] ?? ''),
            'secret_access_key' => Setting::getSecret(self::SETTING_GROUP, 'r2_secret_access_key'),
            'bucket' => (string) ($saved['r2_bucket'] ?? ''),
            'endpoint' => (string) ($saved['r2_endpoint'] ?? ''),
            'public_url' => (string) ($saved['r2_public_url'] ?? ''),
            'prefix' => (string) ($saved['r2_prefix'] ?? ''),
        ];
    }

    public static function endpointFor(string $accountId): string
    {
        return $accountId === '' ? '' : 'https://'.$accountId.'.r2.cloudflarestorage.com';
    }

    /**
     * R2 has no per-object ACLs, so no visibility is configured for this disk.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function r2DiskConfig(array $settings): array
    {
        return [
            'driver' => 's3',
            'key' => $settings['access_key_id'] ?? '',
            'secret' => $settings['secret_access_key'] ?? '',
            'region' => 'auto',
            'bucket' => $settings['bucket'] ?? '',
            'endpoint' => ($settings['endpoint'] ?? '') ?: self::endpointFor((string) ($settings['account_id'] ?? '')),
            'url' => rtrim((string) ($settings['public_url'] ?? ''), '/'),
            'root' => trim((string) ($settings['prefix'] ?? ''), '/'),
            'use_path_style_endpoint' => true,
            'throw' => true,
            'report' => false,
        ];
    }

    /**
     * Identifies a set of R2 settings, so a passed connection test only unlocks the settings it ran with.
     *
     * @param  array<string, mixed>  $settings
     */
    public static function fingerprint(array $settings): string
    {
        $config = self::r2DiskConfig($settings);

        return hash('sha256', implode('|', [$config['key'], $config['secret'], $config['bucket'], $config['endpoint'], $config['url'], $config['root']]));
    }

    public static function isR2Verified(array $settings): bool
    {
        return hash_equals((string) Setting::getValue(self::SETTING_GROUP, 'r2_verified_fingerprint', ''), self::fingerprint($settings));
    }

    /**
     * @return array<string, array{files: int, bytes: int}>
     */
    public static function usage(): array
    {
        $usage = [self::SERVER => ['files' => 0, 'bytes' => 0], self::R2 => ['files' => 0, 'bytes' => 0]];

        foreach (StoredFile::query()->selectRaw('disk, count(*) as files, coalesce(sum(size), 0) as bytes')->groupBy('disk')->get() as $row) {
            $usage[$row->disk] = ['files' => (int) $row->getAttribute('files'), 'bytes' => (int) $row->getAttribute('bytes')];
        }

        return $usage;
    }

    protected static function normalise(string $path): string
    {
        return ltrim($path, '/');
    }
}
