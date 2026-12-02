<?php

namespace App\Services;

use App\Models\Product;
use App\Support\MediaStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogPdfService
{
    /**
     * Build a catalog PDF from image paths and store it on the media disk.
     *
     * @param  array<int, string>  $imagePaths
     */
    public function buildFromImages(Product $product, array $imagePaths): ?string
    {
        $resolved = [];
        $temporary = [];

        try {
            foreach ($imagePaths as $path) {
                $local = $this->localFile((string) $path);
                if ($local !== null) {
                    $resolved[(string) $path] = $local['path'];
                    if ($local['temporary']) {
                        $temporary[] = $local['path'];
                    }
                }
            }

            return $resolved === [] ? null : $this->render($product, $resolved);
        } finally {
            foreach ($temporary as $file) {
                @unlink($file);
            }
        }
    }

    /**
     * @param  array<string, string>  $resolved  stored path => local file
     */
    protected function render(Product $product, array $resolved): ?string
    {
        $relative = $this->generatedPathFor($product, $resolved);
        $disk = Storage::disk('media');

        if ($disk->exists($relative)) {
            $this->deletePreviousGenerated($product, $relative);

            return $relative;
        }

        $pages = '';
        $count = count($resolved);
        foreach (array_values($resolved) as $i => $absolute) {
            $dataUri = $this->toDataUri($absolute);
            if (! $dataUri) {
                continue;
            }
            $break = $i < $count - 1 ? 'page-break-after: always;' : '';
            $pages .= '<div style="'.$break.' margin:0; padding:0;">'
                .'<img src="'.$dataUri.'" style="width:100%; height:auto; display:block;">'
                .'</div>';
        }

        if ($pages === '') {
            return null;
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            @page { margin: 0; }
            body { margin: 0; padding: 0; }
            img { max-width: 100%; }
        </style></head><body>'.$pages.'</body></html>';

        $disk->put($relative, Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output());

        $this->deletePreviousGenerated($product, $relative);

        return $relative;
    }

    /**
     * Same source images always map to the same file, so re-saving a product does not pile up PDFs.
     *
     * @param  array<string, string>  $resolved  stored path => local file
     */
    public function generatedPathFor(Product $product, array $resolved): string
    {
        $fingerprint = collect($resolved)
            ->map(fn (string $local, string $path): string => $path.'|'.(@filesize($local) ?: 0))
            ->implode(';');

        return 'catalogs/'.$this->generatedPrefix($product).substr(md5($fingerprint), 0, 10).'.pdf';
    }

    public function generatedPrefix(Product $product): string
    {
        return $product->sku.'-'.Str::slug($product->name).'-';
    }

    /**
     * Remove generated catalog PDFs in `catalogs/` that no product references.
     *
     * @return list<string> Paths that were (or would be) deleted.
     */
    public function pruneOrphans(bool $dryRun = false): array
    {
        $disk = Storage::disk('media');
        $referenced = Product::withTrashed()
            ->whereNotNull('catalog_pdf')
            ->pluck('catalog_pdf')
            ->map(fn (string $path): string => ltrim(preg_replace('#^/?storage/#', '', $path), '/'))
            ->flip();

        $orphans = collect($disk->files('catalogs'))
            ->filter(fn (string $path): bool => str_ends_with(strtolower($path), '.pdf') && ! $referenced->has($path))
            ->values()
            ->all();

        if (! $dryRun && $orphans !== []) {
            $disk->delete($orphans);
        }

        return $orphans;
    }

    protected function deletePreviousGenerated(Product $product, string $keep): void
    {
        $previous = $product->getOriginal('catalog_pdf') ?: $product->catalog_pdf;

        if (! $previous || $previous === $keep) {
            return;
        }

        $isGeneratedForThisProduct = str_starts_with($previous, 'catalogs/'.$this->generatedPrefix($product))
            || str_starts_with($previous, 'catalogs/'.$product->sku.'-');

        if ($isGeneratedForThisProduct) {
            Storage::disk('media')->delete($previous);
        }
    }

    public function buildFromCover(Product $product): ?string
    {
        $cover = $product->cover_image ?: $product->primary_image;
        if (! $cover) {
            return null;
        }

        return $this->buildFromImages($product, [$cover]);
    }

    /**
     * @return array{path: string, temporary: bool}|null
     */
    protected function localFile(string $path): ?array
    {
        $path = trim($path);
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return null;
        }

        if (str_starts_with($path, '/')) {
            $public = public_path(ltrim($path, '/'));

            return is_file($public) ? ['path' => $public, 'temporary' => false] : null;
        }

        return MediaStorage::localCopy($path);
    }

    public function publicUrl(?string $path): ?string
    {
        return media_url($path);
    }

    protected function toDataUri(string $absolute): ?string
    {
        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => null,
        };

        if (! $mime) {
            return null;
        }

        // DomPDF has limited webp support — convert webp/png to jpeg when needed.
        if (in_array($ext, ['webp', 'png', 'gif'], true) && function_exists('imagecreatefromstring')) {
            $raw = file_get_contents($absolute);
            $img = @imagecreatefromstring($raw);
            if ($img) {
                ob_start();
                imagejpeg($img, null, 90);
                $jpeg = ob_get_clean();
                imagedestroy($img);
                if ($jpeg) {
                    return 'data:image/jpeg;base64,'.base64_encode($jpeg);
                }
            }
        }

        $contents = file_get_contents($absolute);

        return $contents === false ? null : 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
