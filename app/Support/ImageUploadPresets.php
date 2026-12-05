<?php

namespace App\Support;

use Filament\Forms\Components\FileUpload;

/**
 * Recommended sizes + forced crop/preview boxes for admin image uploads.
 * Any uploaded image is cropped to the target ratio (centre) and shown in a matching panel.
 */
class ImageUploadPresets
{
    /**
     * Product cover / primary / hover / gallery — portrait storefront cards.
     */
    public static function productPortrait(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return self::configure(
            $upload,
            ratio: '2:3',
            width: 1600,
            height: 2400,
            previewHeight: '320px',
            hint: $hint ?? ImageUploadHints::productCover(),
            openEditor: ! $upload->isMultiple(),
        );
    }

    /**
     * Catalog lookbook pages (A4-friendly portrait).
     */
    public static function catalogPage(FileUpload $upload): FileUpload
    {
        return self::configure(
            $upload,
            ratio: '2:3',
            width: 1200,
            height: 1800,
            previewHeight: '280px',
            hint: ImageUploadHints::catalogPages(),
            openEditor: false,
        );
    }

    /**
     * Category tile / thumbnail.
     */
    public static function categoryTile(FileUpload $upload): FileUpload
    {
        return self::configure(
            $upload,
            ratio: '2:3',
            width: 800,
            height: 1200,
            previewHeight: '240px',
            hint: ImageUploadHints::categoryTile(),
        );
    }

    /**
     * Wide banners, collection heroes, homepage heroes.
     */
    public static function landscape(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return self::configure(
            $upload,
            ratio: '16:9',
            width: 1920,
            height: 1080,
            previewHeight: '200px',
            hint: $hint ?? ImageUploadHints::hero(),
        );
    }

    /**
     * Open Graph / social share images (~1.91:1).
     */
    public static function openGraph(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return self::configure(
            $upload,
            ratio: '1200:630',
            width: 1200,
            height: 630,
            previewHeight: '180px',
            hint: $hint ?? ImageUploadHints::openGraph(),
        );
    }

    /**
     * Site / organization logo — wide lockup (contain, not hard-cropped).
     */
    public static function logo(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return $upload
            ->image()
            ->imageEditor()
            ->imageEditorAspectRatioOptions(['4:1', '1:1', null])
            ->panelAspectRatio('4:1')
            ->imagePreviewHeight('80px')
            ->imageResizeMode('contain')
            ->imageResizeTargetWidth('800')
            ->imageResizeTargetHeight('200')
            ->imageResizeUpscale(false)
            ->helperText($hint ?? ImageUploadHints::logo());
    }

    /**
     * Favicon / square marks.
     */
    public static function square(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return self::configure(
            $upload,
            ratio: '1:1',
            width: 512,
            height: 512,
            previewHeight: '160px',
            hint: $hint ?? ImageUploadHints::favicon(),
        );
    }

    /**
     * Generic page / section images (default landscape box).
     */
    public static function pageContent(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return self::configure(
            $upload,
            ratio: '16:9',
            width: 1600,
            height: 900,
            previewHeight: '200px',
            hint: $hint ?? ImageUploadHints::pageContent(),
        );
    }

    protected static function configure(
        FileUpload $upload,
        string $ratio,
        int $width,
        int $height,
        string $previewHeight,
        string $hint,
        bool $openEditor = true,
        string $resizeMode = 'cover',
    ): FileUpload {
        $upload
            ->image()
            ->imageEditor()
            ->imageAspectRatio($ratio)
            ->automaticallyCropImagesToAspectRatio()
            ->imageEditorAspectRatioOptions([$ratio, null])
            ->panelAspectRatio($ratio)
            ->imagePreviewHeight($previewHeight)
            ->imageResizeMode($resizeMode)
            ->imageResizeTargetWidth((string) $width)
            ->imageResizeTargetHeight((string) $height)
            ->imageResizeUpscale(false)
            ->helperText($hint);

        if ($openEditor && ! $upload->isMultiple()) {
            $upload->automaticallyOpenImageEditorForAspectRatio();
        }

        return $upload;
    }
}
