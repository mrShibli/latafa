<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;

/**
 * Pages on the storefront an editor can link to from sections, menus and the footer.
 */
class SiteLinks
{
    /**
     * @return array<string, string> url => label
     */
    public static function options(): array
    {
        $links = [
            '/' => 'Home',
            '/about' => 'About',
            '/contact' => 'Contact',
            '/faq' => 'FAQ',
            '/wholesale' => 'Wholesale',
            '/size-guide' => 'Size guide',
            '/track-order' => 'Track order',
            '/search' => 'Search',
            '/policies/delivery-returns' => 'Policy · Delivery & returns',
            '/policies/privacy' => 'Policy · Privacy',
            '/policies/terms' => 'Policy · Terms',
        ];

        foreach (Category::query()->orderBy('name')->get(['name', 'slug']) as $category) {
            $links['/collections/'.$category->slug] = 'Category · '.$category->name;
        }

        foreach (Collection::query()->orderBy('name')->get(['name', 'slug']) as $collection) {
            $links['/edits/'.$collection->slug] = 'Edit · '.$collection->name;
        }

        foreach (Product::query()->visibleOnStorefront()->orderBy('name')->get(['name', 'slug']) as $product) {
            $links['/products/'.$product->slug] = 'Product · '.$product->name;
        }

        foreach (Page::query()->orderBy('title')->get(['title', 'slug']) as $page) {
            if (! SectionCatalog::isSystemPage($page->slug)) {
                $links['/pages/'.$page->slug] = 'Page · '.$page->title;
            }
        }

        return $links;
    }
}
