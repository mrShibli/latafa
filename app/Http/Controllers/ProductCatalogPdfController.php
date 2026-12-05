<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\MediaStorage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Same-origin PDF stream for the storefront catalog scroller (avoids R2 CORS / opaque CDN issues with PDF.js).
 */
class ProductCatalogPdfController extends Controller
{
    public function __invoke(Product $product): Response|StreamedResponse
    {
        abort_unless(in_array($product->status, ['published', 'upcoming'], true), 404);
        if ($product->status === 'published' && $product->published_at !== null && $product->published_at->isFuture()) {
            abort(404);
        }

        $path = trim((string) $product->catalog_pdf);
        abort_if($path === '', 404);

        $diskName = MediaStorage::diskNameFor($path);
        $disk = Storage::disk($diskName);

        abort_unless($disk->exists($path), 404);

        $filename = basename($path);
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Local files: BinaryFileResponse supports HTTP Range (PDF.js progressive fetch).
        if ($diskName === MediaStorage::SERVER) {
            $absolute = $disk->path($path);
            abort_unless(is_file($absolute), 404);

            return response()->file($absolute, $headers);
        }

        // Remote (R2): stream through the app so the browser stays same-origin.
        $stream = $disk->readStream($path);
        abort_if($stream === false || $stream === null, 404);

        $size = $disk->size($path);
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
}
