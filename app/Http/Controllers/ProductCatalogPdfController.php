<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\MediaStorage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Same-origin PDF stream for the storefront catalog scroller (avoids R2 CORS / opaque CDN issues with PDF.js).
 */
class ProductCatalogPdfController extends Controller
{
    public function __invoke(Product $product): BinaryFileResponse|StreamedResponse
    {
        abort_unless(in_array($product->status, ['published', 'upcoming'], true), 404);
        if ($product->status === 'published' && $product->published_at !== null && $product->published_at->isFuture()) {
            abort(404);
        }

        $path = ltrim(trim((string) $product->catalog_pdf), '/');
        abort_if($path === '', 404);

        // Prefer the routed media disk; fall back so older rows without StoredFile still resolve.
        $diskName = $this->resolveDisk($path);
        abort_if($diskName === null, 404);

        $disk = Storage::disk($diskName);
        $filename = basename($path);
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            // Tell PDF.js not to expect byte-range; we may stream remote objects whole.
            'Accept-Ranges' => 'none',
        ];

        // Local files: BinaryFileResponse supports HTTP Range when clients ask anyway.
        if ($diskName === MediaStorage::SERVER) {
            $absolute = $disk->path($path);
            abort_unless(is_file($absolute), 404);
            unset($headers['Accept-Ranges']);

            return response()->file($absolute, $headers);
        }

        // Remote (R2): stream through the app so the browser stays same-origin.
        $stream = $disk->readStream($path);
        abort_if($stream === false || $stream === null, 404);

        $size = rescue(fn () => $disk->size($path), null, report: false);
        if (is_int($size) && $size > 0) {
            $headers['Content-Length'] = (string) $size;
        }

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, $headers);
    }

    protected function resolveDisk(string $path): ?string
    {
        $preferred = MediaStorage::diskNameFor($path);
        if (Storage::disk($preferred)->exists($path)) {
            return $preferred;
        }

        foreach ([MediaStorage::SERVER, MediaStorage::R2] as $disk) {
            if ($disk === $preferred) {
                continue;
            }
            if (rescue(fn () => Storage::disk($disk)->exists($path), false, report: false)) {
                return $disk;
            }
        }

        return null;
    }
}
