<?php

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use League\Flysystem\Filesystem;

/**
 * The `media` disk every upload field uses. Addresses come from the storage each file was saved on.
 */
class MediaDisk extends FilesystemAdapter
{
    /**
     * @param  array<string, mixed>  $config
     */
    public static function make(array $config): self
    {
        $adapter = new MediaRoutingAdapter;

        return new self(new Filesystem($adapter, ['visibility' => $config['visibility'] ?? 'public']), $adapter, $config);
    }

    public function url($path)
    {
        return MediaStorage::diskFor($path)->url(ltrim($path, '/'));
    }

    public function path($path)
    {
        return MediaStorage::diskFor($path)->path(ltrim($path, '/'));
    }

    public function providesTemporaryUrls()
    {
        return false;
    }
}
