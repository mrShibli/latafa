<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\MediaStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Uploads a small file to R2, reads it back, opens its public address and deletes it.
 */
class R2ConnectionTester
{
    /**
     * @param  array<string, mixed>  $settings
     * @return array{passed: bool, steps: list<array{label: string, passed: bool, message: string}>}
     */
    public function run(array $settings): array
    {
        $steps = [];
        $missing = collect(['access_key_id' => 'Access Key ID', 'secret_access_key' => 'Secret Access Key', 'bucket' => 'Bucket name', 'public_url' => 'Public URL'])
            ->filter(fn (string $label, string $key): bool => blank($settings[$key] ?? null))
            ->values();

        if (blank($settings['endpoint'] ?? null) && blank($settings['account_id'] ?? null)) {
            $missing->push('Account ID or Endpoint URL');
        }

        if ($missing->isNotEmpty()) {
            return $this->finish($settings, [['label' => 'Settings', 'passed' => false, 'message' => 'Missing: '.$missing->implode(', ')]]);
        }

        $path = 'latafa-connection-test/'.Str::uuid().'.txt';
        $token = 'latafa-'.Str::random(24);

        try {
            $disk = $this->disk($settings);
        } catch (Throwable $exception) {
            return $this->finish($settings, [['label' => 'Connect', 'passed' => false, 'message' => $this->reason($exception)]]);
        }

        $checks = [
            'Upload a test file' => fn (): bool => (bool) $disk->put($path, $token),
            'Read it back' => fn (): bool => $disk->get($path) === $token,
            'Open its public URL' => function () use ($settings, $path, $token): bool {
                $response = Http::timeout(10)->get($this->publicUrl($settings, $path));

                return $response->successful() && trim($response->body()) === $token;
            },
            'Delete it' => fn (): bool => (bool) $disk->delete($path),
        ];

        foreach ($checks as $label => $check) {
            try {
                $passed = $check();
                $steps[] = ['label' => $label, 'passed' => $passed, 'message' => $passed ? 'OK' : 'Did not return the expected result'];
            } catch (Throwable $exception) {
                $passed = false;
                $steps[] = ['label' => $label, 'passed' => false, 'message' => $this->reason($exception)];
            }

            if (! $passed) {
                rescue(fn () => $disk->delete($path), report: false);
                break;
            }
        }

        return $this->finish($settings, $steps);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function publicUrl(array $settings, string $path): string
    {
        $prefix = trim((string) ($settings['prefix'] ?? ''), '/');

        return rtrim((string) $settings['public_url'], '/').'/'.ltrim(($prefix !== '' ? $prefix.'/' : '').$path, '/');
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function disk(array $settings): Filesystem
    {
        return Storage::build(MediaStorage::r2DiskConfig($settings));
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  list<array{label: string, passed: bool, message: string}>  $steps
     * @return array{passed: bool, steps: list<array{label: string, passed: bool, message: string}>}
     */
    protected function finish(array $settings, array $steps): array
    {
        $passed = $steps !== [] && collect($steps)->every(fn (array $step): bool => $step['passed']) && count($steps) === 4;

        Setting::setMany(MediaStorage::SETTING_GROUP, [
            'r2_verified_fingerprint' => $passed ? MediaStorage::fingerprint($settings) : null,
            'r2_last_test_at' => now()->toDateTimeString(),
            'r2_last_test_passed' => $passed,
        ]);

        return ['passed' => $passed, 'steps' => $steps];
    }

    protected function reason(Throwable $exception): string
    {
        $previous = $exception->getPrevious();

        return Str::limit(($previous?->getMessage() ?: $exception->getMessage()) ?: class_basename($exception), 240);
    }
}
