<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Header menu, footer columns and footer contact lines, edited under Content → Footer and menus.
 *
 * @phpstan-type Link array{label: string, label_bn?: string|null, url: string}
 */
class SiteNavigation
{
    public const SETTING_GROUP = 'navigation';

    /**
     * Links shown under "Explore" in the site menu.
     *
     * @return list<Link>
     */
    public static function header(): array
    {
        $saved = Setting::getValue(self::SETTING_GROUP, 'header');

        return is_array($saved) ? self::cleanLinks($saved) : self::defaultHeader();
    }

    /**
     * @return array{tagline: string, tagline_bn: ?string, copyright: string, copyright_bn: ?string, show_collections: bool, collections_title: string, collections_title_bn: ?string, columns: list<array{title: string, title_bn: ?string, visible: bool, links: list<Link>}>, contact: array<string, mixed>}
     */
    public static function footer(): array
    {
        $saved = Setting::getValue(self::SETTING_GROUP, 'footer');
        $defaults = self::defaultFooter();

        if (! is_array($saved)) {
            return $defaults;
        }

        $footer = array_replace($defaults, $saved);
        $footer['contact'] = array_replace($defaults['contact'], is_array($saved['contact'] ?? null) ? $saved['contact'] : []);
        $footer['columns'] = collect(is_array($saved['columns'] ?? null) ? $saved['columns'] : $defaults['columns'])
            ->filter(fn (mixed $column): bool => is_array($column))
            ->map(fn (array $column): array => [
                'title' => (string) ($column['title'] ?? ''),
                'title_bn' => $column['title_bn'] ?? null,
                'visible' => (bool) ($column['visible'] ?? true),
                'links' => self::cleanLinks($column['links'] ?? []),
            ])
            ->values()
            ->all();

        return $footer;
    }

    /**
     * Contact lines enabled for the footer, with values from General settings.
     *
     * @return list<array{label: string, value: string, url: ?string}>
     */
    public static function contactLines(): array
    {
        $contact = self::footer()['contact'];
        $general = Setting::group('general');
        $lines = [];

        if ($contact['show_phone'] && filled($general['phone'] ?? null)) {
            $lines[] = ['label' => __('Phone'), 'value' => $general['phone'], 'url' => 'tel:'.preg_replace('/[^\d+]/', '', (string) $general['phone'])];
        }
        if ($contact['show_whatsapp'] && filled($general['whatsapp'] ?? null)) {
            $lines[] = ['label' => 'WhatsApp', 'value' => '+'.ltrim((string) $general['whatsapp'], '+'), 'url' => 'https://wa.me/'.preg_replace('/\D/', '', (string) $general['whatsapp'])];
        }
        if ($contact['show_email'] && filled($general['email'] ?? null)) {
            $lines[] = ['label' => __('Email'), 'value' => $general['email'], 'url' => 'mailto:'.$general['email']];
        }
        if ($contact['show_wholesale_email'] && filled($contact['wholesale_email'] ?? null)) {
            $lines[] = ['label' => __('Wholesale'), 'value' => $contact['wholesale_email'], 'url' => 'mailto:'.$contact['wholesale_email']];
        }
        if ($contact['show_hours'] && filled($general['hours'] ?? null)) {
            $lines[] = ['label' => __('Hours'), 'value' => $general['hours'], 'url' => null];
        }
        if ($contact['show_social']) {
            foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook'] as $key => $label) {
                if (filled($general[$key] ?? null)) {
                    $lines[] = ['label' => $label, 'value' => $label, 'url' => $general[$key]];
                }
            }
        }

        return $lines;
    }

    /**
     * @return list<Link>
     */
    public static function defaultHeader(): array
    {
        $links = [
            ['label' => 'Search', 'label_bn' => 'সার্চ', 'url' => '/search'],
            ['label' => 'Size Guide', 'label_bn' => 'সাইজ গাইড', 'url' => '/size-guide'],
            ['label' => 'Track Order', 'label_bn' => 'অর্ডার ট্র্যাক', 'url' => '/track-order'],
            ['label' => 'Wholesale', 'label_bn' => 'হোলসেল', 'url' => '/wholesale'],
        ];

        foreach (self::legacyMenus('header') as $item) {
            $links[] = $item;
        }

        return self::unique($links);
    }

    /**
     * Matches the footer the site showed before menus moved here, without the duplicated Wholesale link.
     *
     * @return array<string, mixed>
     */
    public static function defaultFooter(): array
    {
        $general = Setting::group('general');
        $clientCare = self::legacyMenus('footer') ?: [
            ['label' => 'Size Guide', 'url' => '/size-guide'],
            ['label' => 'Track Order', 'url' => '/track-order'],
            ['label' => 'FAQ', 'url' => '/faq'],
            ['label' => 'Contact', 'url' => '/contact'],
            ['label' => 'About', 'url' => '/about'],
        ];
        $clientCare[] = ['label' => 'Wholesale', 'url' => '/wholesale'];

        $bangla = ['Size Guide' => 'সাইজ গাইড', 'Track Order' => 'অর্ডার ট্র্যাক', 'FAQ' => 'প্রশ্নোত্তর', 'Contact' => 'যোগাযোগ', 'About' => 'আমাদের সম্পর্কে', 'Wholesale' => 'হোলসেল'];
        $clientCare = array_map(fn (array $link): array => $link + ['label_bn' => $bangla[$link['label']] ?? null], self::unique($clientCare));

        return [
            'tagline' => 'Design, fabric, and fair price in balance. Built around your taste, fit, and expectation.',
            'tagline_bn' => 'ডিজাইন, ফ্যাব্রিক আর ন্যায্য দামের ভারসাম্য। আপনার রুচি, সাইজ আর প্রত্যাশা মাথায় রেখেই তৈরি।',
            'copyright' => (string) ($general['copyright'] ?? ('© '.date('Y').' Latafa. All rights reserved.')),
            'copyright_bn' => null,
            'show_collections' => true,
            'collections_title' => 'Collections',
            'collections_title_bn' => 'কালেকশন',
            'columns' => [
                ['title' => 'Client Care', 'title_bn' => 'ক্লায়েন্ট কেয়ার', 'visible' => true, 'links' => $clientCare],
                ['title' => 'Policies', 'title_bn' => 'পলিসি', 'visible' => true, 'links' => [
                    ['label' => 'Delivery & Returns', 'label_bn' => 'ডেলিভারি ও রিটার্ন', 'url' => '/policies/delivery-returns'],
                    ['label' => 'Privacy', 'label_bn' => 'প্রাইভেসি', 'url' => '/policies/privacy'],
                    ['label' => 'Terms', 'label_bn' => 'শর্তাবলি', 'url' => '/policies/terms'],
                ]],
            ],
            'contact' => [
                'show_phone' => false,
                'show_whatsapp' => false,
                'show_email' => true,
                'show_wholesale_email' => true,
                'show_hours' => false,
                'show_social' => false,
                'wholesale_email' => 'wholesale@latafa.com',
            ],
        ];
    }

    /**
     * @return list<Link>
     */
    protected static function legacyMenus(string $location): array
    {
        return collect(Setting::getValue('general', 'menus') ?? [])
            ->filter(fn (mixed $item): bool => is_array($item) && ($item['location'] ?? 'footer') === $location && filled($item['url'] ?? null))
            ->map(fn (array $item): array => ['label' => (string) ($item['label'] ?? $item['url']), 'url' => (string) $item['url']])
            ->values()
            ->all();
    }

    /**
     * @param  list<Link>  $links
     * @return list<Link>
     */
    protected static function unique(array $links): array
    {
        return collect($links)->unique(fn (array $link): string => rtrim($link['url'], '/') ?: '/')->values()->all();
    }

    /**
     * @return list<Link>
     */
    protected static function cleanLinks(mixed $links): array
    {
        return collect(is_array($links) ? $links : [])
            ->filter(fn (mixed $link): bool => is_array($link) && filled($link['url'] ?? null) && filled($link['label'] ?? null))
            ->map(fn (array $link): array => ['label' => (string) $link['label'], 'label_bn' => $link['label_bn'] ?? null, 'url' => (string) $link['url']])
            ->values()
            ->all();
    }
}
