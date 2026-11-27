<?php

namespace App\Services;

use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogPdfService
{
    /**
     * Build a catalog PDF from image paths and store it on the public disk.
     *
     * @param  array<int, string>  $imagePaths
     */
    public function buildFromImages(Product $product, array $imagePaths): ?string
    {
        $resolved = [];

        foreach ($imagePaths as $path) {
            $absolute = $this->absolutePath((string) $path);
            if ($absolute && is_file($absolute)) {
                $resolved[] = $absolute;
            }
        }

        if ($resolved === []) {
            return null;
        }

        $pages = '';
        foreach ($resolved as $i => $absolute) {
            $dataUri = $this->toDataUri($absolute);
            if (! $dataUri) {
                continue;
            }
            $break = $i < count($resolved) - 1 ? 'page-break-after: always;' : '';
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

        $relative = 'catalogs/'.$product->sku.'-'.Str::slug($product->name).'-'.now()->format('YmdHis').'.pdf';
        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        Storage::disk('public')->put($relative, $pdf->output());

        return $relative;
    }

    public function buildFromCover(Product $product): ?string
    {
        $cover = $product->cover_image ?: $product->primary_image;
        if (! $cover) {
            return null;
        }

        return $this->buildFromImages($product, [$cover]);
    }

    public function absolutePath(string $path): ?string
    {
        $path = trim($path);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return null;
        }

        if (str_starts_with($path, '/images/')) {
            $public = public_path(ltrim($path, '/'));

            return is_file($public) ? $public : null;
        }

        if (str_starts_with($path, '/storage/')) {
            $public = public_path(ltrim($path, '/'));

            return is_file($public) ? $public : null;
        }

        $storage = Storage::disk('public')->path($path);
        if (is_file($storage)) {
            return $storage;
        }

        $public = public_path(ltrim($path, '/'));

        return is_file($public) ? $public : null;
    }

    public function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Root-relative paths work on any host (latafa.test / localhost).
        if (str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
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
