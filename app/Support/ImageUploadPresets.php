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
        // Multi-image fields need a grid — panelAspectRatio on the dropzone becomes a giant empty column.
        if ($upload->isMultiple()) {
            return $upload
                ->image()
                ->imageEditor()
                ->imageAspectRatio('2:3')
                ->imageEditorAspectRatioOptions(['2:3', null])
                ->panelLayout('grid')
                ->imagePreviewHeight('160px')
                ->imageResizeMode('cover')
                ->imageResizeTargetWidth('1600')
                ->imageResizeTargetHeight('2400')
                ->imageResizeUpscale(false)
                ->helperText($hint ?? ImageUploadHints::productCover());
        }

        return self::configure(
            $upload,
            ratio: '2:3',
            width: 1600,
            height: 2400,
            previewHeight: '320px',
            hint: $hint ?? ImageUploadHints::productCover(),
            openEditor: true,
        );
    }

    /**
     * Catalog lookbook pages (A4-friendly portrait).
     * Uses a grid panel — never panelAspectRatio on the whole dropzone (that makes a huge empty tall box for multi-upload).
     */
    public static function catalogPage(FileUpload $upload): FileUpload
    {
        return $upload
            ->image()
            ->imageEditor()
            ->imageAspectRatio('2:3')
            ->imageEditorAspectRatioOptions(['2:3', null])
            ->panelLayout('grid')
            ->imagePreviewHeight('160px')
            ->imageResizeMode('cover')
            ->imageResizeTargetWidth('1200')
            ->imageResizeTargetHeight('1800')
            ->imageResizeUpscale(false)
            ->helperText(ImageUploadHints::catalogPages());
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

    /**
     * Dual promo split cards (4:5 portrait, flexible editor ratios).
     */
    public static function dualSplit(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return $upload
            ->image()
            ->imageEditor()
            ->imageEditorAspectRatioOptions(['4:5', '1:1', '3:4', '4:3', null])
            ->panelAspectRatio('4:5')
            ->imagePreviewHeight('220px')
            ->imageResizeMode('cover')
            ->imageResizeTargetWidth('1200')
            ->imageResizeTargetHeight('1500')
            ->imageResizeUpscale(false)
            ->helperText($hint ?? ImageUploadHints::dualSplit());
    }

    /**
     * Wide low-height campaign strips (21:9 / 16:6 panoramic).
     */
    public static function wideBanner(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return $upload
            ->image()
            ->imageEditor()
            ->imageEditorAspectRatioOptions(['21:9', '16:5', '16:9', null])
            ->panelAspectRatio('21:9')
            ->imagePreviewHeight('150px')
            ->imageResizeMode('cover')
            ->imageResizeTargetWidth('1920')
            ->imageResizeTargetHeight('820')
            ->imageResizeUpscale(false)
            ->helperText($hint ?? ImageUploadHints::wideBanner());
    }

    /**
     * Collection / lookbook grid portrait tiles (3:4).
     */
    public static function editorialPortrait(FileUpload $upload, ?string $hint = null): FileUpload
    {
        return $upload
            ->image()
            ->imageEditor()
            ->imageEditorAspectRatioOptions(['3:4', '4:5', '1:1', '4:3', null])
            ->panelAspectRatio('3:4')
            ->imagePreviewHeight('220px')
            ->imageResizeMode('cover')
            ->imageResizeTargetWidth('1200')
            ->imageResizeTargetHeight('1600')
            ->imageResizeUpscale(false)
            ->helperText($hint ?? ImageUploadHints::editorialPortrait());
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
