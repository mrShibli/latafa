<?php

namespace App\Support;

class ImageUploadHints
{
    public static function logo(): string
    {
        return 'Best size: 800×200 px · Ratio 4:1 (horizontal PNG, transparent). Preview crops to this box (centre). Light/white logo reads best on the burgundy top bar.';
    }

    public static function favicon(): string
    {
        return 'Best size: 512×512 px · Ratio 1:1 (PNG). Preview is a square crop centred on your image.';
    }

    public static function openGraph(): string
    {
        return 'Best size: 1200×630 px · Ratio ~1.91:1 (Open Graph / social share). Any upload is cropped to this box.';
    }

    public static function defaultOpenGraph(): string
    {
        return 'Fallback share image when a page has no custom image. Best size: 1200×630 px · Ratio ~1.91:1.';
    }

    public static function organizationLogo(): string
    {
        return 'Organization JSON-LD logo (falls back to site logo). Best size: 800×200 px · Ratio 4:1, or square 512×512.';
    }

    public static function hero(): string
    {
        return 'Best size: 1920×1080 px · Ratio 16:9 (full-bleed hero). Upload any size — we crop to the centre of a 16:9 box.';
    }

    public static function productCover(): string
    {
        return 'Best size: 1600×2400 px (min 800×1200) · Ratio 2:3. Used on product cards. Wrong-size uploads open a crop editor so the middle of the photo fills the box.';
    }

    public static function productPrimary(): string
    {
        return 'Fallback when cover is empty. Best size: 1600×2400 px (min 800×1200) · Ratio 2:3 — same framing as cover.';
    }

    public static function productHover(): string
    {
        return 'Swaps on card hover. Best size: 1600×2400 px · Ratio 2:3 — match cover framing.';
    }

    public static function productGallery(): string
    {
        return 'Extra product shots. Uploaded in original aspect ratio (portrait, square, or wide) without forced cropping.';
    }

    public static function catalogPages(): string
    {
        return 'Lookbook pages for product page & catalog PDF. Uploaded in original aspect ratio without forced cropping.';
    }

    public static function categoryTile(): string
    {
        return 'Category tile / thumbnail. Best size: 800×1200 px · Ratio 2:3. Cropped to a centred portrait box.';
    }

    public static function categoryBanner(): string
    {
        return 'Wide banner / SEO fallback. Best size: 1920×1080 px · Ratio 16:9.';
    }

    public static function collectionHero(): string
    {
        return 'Collection / edit hero & share image. Best size: 1920×1080 px · Ratio 16:9.';
    }

    public static function pageContent(): string
    {
        return 'Best size: 1600×900 px · Ratio 16:9. Any image is cropped to fit this landscape preview box.';
    }

    public static function dualSplit(): string
    {
        return 'Best size: 1200×1500 px (4:5 portrait) or 1200×1200 px (1:1). Use the crop editor if needed.';
    }

    public static function wideBanner(): string
    {
        return 'Wide slim banner. Best size: 1920×720 px (21:9 or 16:6). Add a mobile image for clean phone framing.';
    }

    public static function editorialPortrait(): string
    {
        return 'Editorial card image. Best size: 900×1200 px (3:4 portrait).';
    }

    public static function homeHeroJson(): string
    {
        return 'JSON object. Home hero example: {"eyebrow":"…","title":"Latafa","subtitle":"…","cta_label":"Explore","cta_url":"/collections/festive-edit","image":"/storage/…/hero.webp"}. Hero image best size: 1920×1080 px · Ratio 16:9.';
    }
}
