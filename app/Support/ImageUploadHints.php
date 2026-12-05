<?php

namespace App\Support;

class ImageUploadHints
{
    public static function logo(): string
    {
        return 'Recommended: 800×200 px · Ratio 4:1 (horizontal PNG, transparent background). Shown at ~36–44px tall in the header — keep the mark readable at that size. On the burgundy top bar a light/white logo reads best.';
    }

    public static function favicon(): string
    {
        return 'Recommended: 512×512 px · Ratio 1:1 (PNG). Browsers scale this down for tabs.';
    }

    public static function openGraph(): string
    {
        return 'Recommended: 1200×630 px · Ratio ~1.91:1 (Open Graph / social share).';
    }

    public static function defaultOpenGraph(): string
    {
        return 'Fallback Open Graph image when a page has no custom image. Recommended: 1200×630 px · Ratio ~1.91:1.';
    }

    public static function hero(): string
    {
        return 'Recommended: 1920×1080 px · Ratio 16:9 (full-bleed homepage hero).';
    }

    public static function productCover(): string
    {
        return 'Shows in product list preview and cards. Recommended: 1600×2400 px (min 800×1200) · Ratio 2:3.';
    }

    public static function productPrimary(): string
    {
        return 'Fallback when cover is empty. Recommended: 1600×2400 px (min 800×1200) · Ratio 2:3.';
    }

    public static function productHover(): string
    {
        return 'Swaps on card hover. Recommended: 1600×2400 px (min 800×1200) · Ratio 2:3 — same framing as cover.';
    }

    public static function productGallery(): string
    {
        return 'Extra product shots. Recommended: 1600×2400 px (min 800×1200) · Ratio 2:3 each.';
    }

    public static function catalogPages(): string
    {
        return 'Lookbook pages become the catalog PDF / PDP preview. Recommended: 1200×1800 px · Ratio 2:3 (A4-friendly portrait).';
    }

    public static function categoryTile(): string
    {
        return 'Category tile / thumbnail. Recommended: 800×1200 px · Ratio 2:3.';
    }

    public static function categoryBanner(): string
    {
        return 'Wide banner / SEO fallback. Recommended: 1920×1080 px · Ratio 16:9.';
    }

    public static function collectionHero(): string
    {
        return 'Edit / collection hero & share image. Recommended: 1920×1080 px · Ratio 16:9.';
    }

    public static function homeHeroJson(): string
    {
        return 'JSON object. Home hero example: {"eyebrow":"…","title":"Latafa","subtitle":"…","cta_label":"Explore","cta_url":"/collections/festive-edit","image":"/storage/…/hero.webp"}. Hero image recommended: 1920×1080 px · Ratio 16:9.';
    }
}
