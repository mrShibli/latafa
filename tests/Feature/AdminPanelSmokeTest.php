<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Collection;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Fabric;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\SizeChart;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();
    }

    public function test_all_admin_index_pages_load(): void
    {
        $paths = [
            '/admin',
            '/admin/products',
            '/admin/categories',
            '/admin/fabrics',
            '/admin/tags',
            '/admin/size-charts',
            '/admin/collections',
            '/admin/stock-movements',
            '/admin/stock-alerts',
            '/admin/orders',
            '/admin/coupons',
            '/admin/customers',
            '/admin/contact-messages',
            '/admin/pages',
            '/admin/staff',
            '/admin/activity-logs',
            '/admin/redirects',
            '/admin/manage-settings',
            '/admin/sitemap-tools',
            '/admin/delivery-gateways',
            '/admin/settings/checkout',
            '/admin/marketing/seo',
            '/admin/seo-audit',
            '/admin/marketing/meta-pixel',
            '/admin/content/footer-and-menus',
            '/admin/system/storage',
            '/admin/profile',
        ];

        foreach ($paths as $path) {
            $response = $this->actingAs($this->admin)->get($path);
            $this->assertTrue(
                $response->isSuccessful(),
                "Failed: {$path} returned ".$response->status()
            );
            $this->assertStringNotContainsString(
                'Navigation group',
                $response->getContent(),
                "Icon conflict still present on {$path}"
            );
        }
    }

    public function test_admin_create_pages_load(): void
    {
        $paths = [
            '/admin/products/create',
            '/admin/categories/create',
            '/admin/fabrics/create',
            '/admin/tags/create',
            '/admin/size-charts/create',
            '/admin/collections/create',
            '/admin/coupons/create',
            '/admin/pages/create',
            '/admin/staff/create',
            '/admin/redirects/create',
            '/admin/orders/create',
        ];

        foreach ($paths as $path) {
            $response = $this->actingAs($this->admin)->get($path);
            $this->assertTrue(
                $response->isSuccessful(),
                "Create failed: {$path} returned ".$response->status()
            );
        }
    }

    public function test_admin_edit_pages_load_for_seeded_records(): void
    {
        $checks = [
            '/admin/products/'.Product::query()->value('id').'/edit',
            '/admin/categories/'.Category::query()->value('id').'/edit',
            '/admin/fabrics/'.Fabric::query()->value('id').'/edit',
            '/admin/tags/'.Tag::query()->value('id').'/edit',
            '/admin/size-charts/'.SizeChart::query()->value('id').'/edit',
            '/admin/collections/'.Collection::query()->value('id').'/edit',
            '/admin/orders/'.Order::query()->value('id').'/edit',
            '/admin/coupons/'.Coupon::query()->value('id').'/edit',
            '/admin/customers/'.User::query()->whereNull('role')->value('id').'/edit',
            '/admin/contact-messages/'.ContactMessage::query()->value('id'),
            '/admin/pages/'.Page::query()->value('id').'/edit',
            '/admin/staff/'.$this->admin->id.'/edit',
            '/admin/redirects/'.Redirect::query()->value('id').'/edit',
        ];

        foreach ($checks as $path) {
            $response = $this->actingAs($this->admin)->get($path);
            $this->assertTrue(
                $response->isSuccessful(),
                "Edit failed: {$path} returned ".$response->status()
            );
        }
    }
}
