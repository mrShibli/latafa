<?php

namespace App\Support;

use App\Models\StoredFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;
use League\MimeTypeDetection\ExtensionMimeTypeDetector;

/**
 * Backs the `media` disk: writes go to the active storage, everything else goes to the storage the file was saved on.
 */
class MediaRoutingAdapter implements FilesystemAdapter
{
    public function fileExists(string $path): bool
    {
        return $this->operatorFor($path)->fileExists($path);
    }

    public function directoryExists(string $path): bool
    {
        return $this->operator(MediaStorage::SERVER)->directoryExists($path)
            || StoredFile::query()->where('path', 'like', rtrim($path, '/').'/%')->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $disk = MediaStorage::active();
        $this->operator($disk)->write($path, $contents, $this->writeOptions($disk, $config));

        MediaStorage::record($path, $disk, strlen($contents), $this->detectMimeType($path, $config));
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $disk = MediaStorage::active();
        $operator = $this->operator($disk);
        $operator->writeStream($path, $contents, $this->writeOptions($disk, $config));

        MediaStorage::record($path, $disk, rescue(fn (): int => $operator->fileSize($path), null, report: false), $this->detectMimeType($path, $config));
    }

    public function read(string $path): string
    {
        return $this->operatorFor($path)->read($path);
    }

    public function readStream(string $path)
    {
        return $this->operatorFor($path)->readStream($path);
    }

    public function delete(string $path): void
    {
        $this->operatorFor($path)->delete($path);

        MediaStorage::forget($path);
    }

    public function deleteDirectory(string $path): void
    {
        $this->operator(MediaStorage::SERVER)->deleteDirectory($path);

        if (MediaStorage::hasR2Files()) {
            $this->operator(MediaStorage::R2)->deleteDirectory($path);
        }

        StoredFile::query()->where('path', 'like', rtrim($path, '/').'/%')->delete();
        MediaStorage::flushResolved();
    }

    public function createDirectory(string $path, Config $config): void
    {
        $disk = MediaStorage::active();
        $this->operator($disk)->createDirectory($path, $this->writeOptions($disk, $config));
    }

    public function setVisibility(string $path, string $visibility): void
    {
        if (MediaStorage::diskNameFor($path) === MediaStorage::R2) {
            return;
        }

        $this->operatorFor($path)->setVisibility($path, $visibility);
    }

    public function visibility(string $path): FileAttributes
    {
        $visibility = MediaStorage::diskNameFor($path) === MediaStorage::R2
            ? 'public'
            : $this->operatorFor($path)->visibility($path);

        return new FileAttributes($path, null, $visibility);
    }

    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path, mimeType: $this->operatorFor($path)->mimeType($path));
    }

    public function lastModified(string $path): FileAttributes
    {
        return new FileAttributes($path, lastModified: $this->operatorFor($path)->lastModified($path));
    }

    public function fileSize(string $path): FileAttributes
    {
        return new FileAttributes($path, $this->operatorFor($path)->fileSize($path));
    }

    public function listContents(string $path, bool $deep): iterable
    {
        yield from $this->operator(MediaStorage::SERVER)->listContents($path, $deep);

        $directory = trim($path, '/');
        $remote = StoredFile::query()
            ->where('disk', MediaStorage::R2)
            ->when($directory !== '', fn ($query) => $query->where('path', 'like', $directory.'/%'))
            ->get(['path', 'size']);

        foreach ($remote as $file) {
            if ($deep || dirname($file->path) === ($directory === '' ? '.' : $directory)) {
                yield new FileAttributes($file->path, $file->size);
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $disk = MediaStorage::diskNameFor($source);
        $this->operator($disk)->move($source, $destination, $this->writeOptions($disk, $config));

        $record = StoredFile::query()->where('path', ltrim($source, '/'))->first();
        MediaStorage::forget($source);
        MediaStorage::record($destination, $disk, $record?->size, $record?->mime_type);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $disk = MediaStorage::diskNameFor($source);
        $this->operator($disk)->copy($source, $destination, $this->writeOptions($disk, $config));

        $record = StoredFile::query()->where('path', ltrim($source, '/'))->first();
        MediaStorage::record($destination, $disk, $record?->size, $record?->mime_type);
    }

    protected function operatorFor(string $path): FilesystemOperator
    {
        return $this->operator(MediaStorage::diskNameFor($path));
    }

    protected function operator(string $disk): FilesystemOperator
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $filesystem */
        $filesystem = Storage::disk($disk);

        return $filesystem->getDriver();
    }

    /**
     * @return array<string, mixed>
     */
    protected function writeOptions(string $disk, Config $config): array
    {
        $options = $config->toArray();

        if ($disk === MediaStorage::R2) {
            unset($options[Config::OPTION_VISIBILITY], $options[Config::OPTION_DIRECTORY_VISIBILITY]);
        }

        return $options;
    }

    protected function detectMimeType(string $path, Config $config): ?string
    {
        return $config->get('mimetype') ?: (new ExtensionMimeTypeDetector)->detectMimeTypeFromPath($path);
    }
}
