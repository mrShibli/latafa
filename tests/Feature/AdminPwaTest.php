<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_manifest_and_service_worker_are_public(): void
    {
        $this->get('/admin/manifest.webmanifest')
            ->assertOk()
            ->assertSee('Latafa Admin', false);

        $this->get('/admin/sw.js')
            ->assertOk()
            ->assertSee('latafa-admin-shell', false);

        $this->get('/admin/offline.html')
            ->assertOk()
            ->assertSee('You are offline', false);

        $this->get('/admin/icons/icon-192.png')->assertOk();
        $this->get('/admin/icons/icon-512.png')->assertOk();
    }

    public function test_admin_panel_registers_pwa_assets_for_staff(): void
    {
        $staff = User::query()->where('email', 'admin@latafa.com')->firstOrFail();

        $html = $this->actingAs($staff)
            ->get('/admin')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('manifest.webmanifest', $html);
        $this->assertTrue(
            str_contains($html, 'serviceWorker') || str_contains($html, 'sw.js'),
            'Expected service worker registration script in admin HTML'
        );
        $this->assertStringContainsString('latafa-pwa-install', $html);
    }
}
