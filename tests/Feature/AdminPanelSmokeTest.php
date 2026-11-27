<?php

namespace Tests\Feature;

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
        $this->admin = User::query()->where('email', 'admin@latapa.com')->firstOrFail();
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
            '/admin/products/'.\App\Models\Product::query()->value('id').'/edit',
            '/admin/categories/'.\App\Models\Category::query()->value('id').'/edit',
            '/admin/fabrics/'.\App\Models\Fabric::query()->value('id').'/edit',
            '/admin/tags/'.\App\Models\Tag::query()->value('id').'/edit',
            '/admin/size-charts/'.\App\Models\SizeChart::query()->value('id').'/edit',
            '/admin/collections/'.\App\Models\Collection::query()->value('id').'/edit',
            '/admin/orders/'.\App\Models\Order::query()->value('id').'/edit',
            '/admin/coupons/'.\App\Models\Coupon::query()->value('id').'/edit',
            '/admin/customers/'.\App\Models\User::query()->whereNull('role')->value('id').'/edit',
            '/admin/contact-messages/'.\App\Models\ContactMessage::query()->value('id').'/edit',
            '/admin/pages/'.\App\Models\Page::query()->value('id').'/edit',
            '/admin/staff/'.$this->admin->id.'/edit',
            '/admin/redirects/'.\App\Models\Redirect::query()->value('id').'/edit',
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
