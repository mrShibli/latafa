<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Filament\Pages\ManageStorage;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\CatalogPdfService;
use App\Services\R2ConnectionTester;
use App\Support\MediaStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_files_stay_reachable_after_switching_storage_both_ways(): void
    {
        $media = Storage::disk('media');

        $media->put('products/on-server.jpg', 'server');
        Storage::disk('public')->assertExists('products/on-server.jpg');

        $this->useStorage(MediaStorage::R2);
        $media->put('products/on-r2.jpg', 'r2');
        Storage::disk('r2')->assertExists('products/on-r2.jpg');
        Storage::disk('public')->assertMissing('products/on-r2.jpg');

        $this->assertSame('server', $media->get('products/on-server.jpg'));
        $this->assertStringContainsString('/storage/products/on-server.jpg', media_url('products/on-server.jpg'));
        $this->assertSame('https://media.example.test/products/on-r2.jpg', media_url('products/on-r2.jpg'));

        $this->useStorage(MediaStorage::SERVER);
        $media->put('products/back-on-server.jpg', 'again');
        Storage::disk('public')->assertExists('products/back-on-server.jpg');
        $this->assertSame('r2', $media->get('products/on-r2.jpg'));
        $this->assertSame('https://media.example.test/products/on-r2.jpg', media_url('products/on-r2.jpg'));
    }

    public function test_files_from_before_tracking_are_read_from_the_server(): void
    {
        Storage::disk('public')->put('products/legacy.jpg', 'old');
        $this->useStorage(MediaStorage::R2);
        Storage::disk('media')->put('products/new.jpg', 'new');

        $this->assertSame('old', Storage::disk('media')->get('products/legacy.jpg'));
        $this->assertStringContainsString('/storage/products/legacy.jpg', media_url('products/legacy.jpg'));
    }

    public function test_delete_removes_the_file_from_the_storage_it_is_on(): void
    {
        $media = Storage::disk('media');
        $media->put('products/server.jpg', 'a');
        $this->useStorage(MediaStorage::R2);
        $media->put('products/r2.jpg', 'b');

        $media->delete(['products/server.jpg', 'products/r2.jpg']);

        Storage::disk('public')->assertMissing('products/server.jpg');
        Storage::disk('r2')->assertMissing('products/r2.jpg');
        $this->assertSame(0, StoredFile::query()->count());
    }

    public function test_removing_a_product_image_deletes_it_unless_another_product_uses_it(): void
    {
        $this->seed();
        $this->useStorage(MediaStorage::R2);
        Storage::disk('media')->put('products/shared.jpg', 'shared');
        Storage::disk('media')->put('products/only-mine.jpg', 'mine');

        [$product, $other] = Product::query()->take(2)->get()->all();
        $product->update(['gallery' => ['products/shared.jpg', 'products/only-mine.jpg']]);
        $other->update(['gallery' => ['products/shared.jpg']]);

        $product->update(['gallery' => []]);

        Storage::disk('r2')->assertExists('products/shared.jpg');
        Storage::disk('r2')->assertMissing('products/only-mine.jpg');
    }

    public function test_catalog_pdf_builds_from_images_stored_on_r2(): void
    {
        $this->seed();
        $this->useStorage(MediaStorage::R2);
        Storage::disk('media')->put('products/catalog-pages/page.jpg', UploadedFile::fake()->image('page.jpg', 40, 40)->getContent());
        $product = Product::query()->firstOrFail();
        $product->update(['catalog_pdf' => null]);

        $pdf = app(CatalogPdfService::class)->buildFromImages($product->fresh(), ['products/catalog-pages/page.jpg']);

        $this->assertNotNull($pdf);
        Storage::disk('r2')->assertExists($pdf);
    }

    public function test_admin_upload_fields_save_to_the_active_storage(): void
    {
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
        $this->useStorage(MediaStorage::R2);

        Livewire::test(ManageSettings::class)
            ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 120, 40)])
            ->call('save')
            ->assertHasNoFormErrors();

        $logo = (string) Setting::getValue('general', 'logo');
        $this->assertStringStartsWith('brand/', $logo);
        Storage::disk('r2')->assertExists($logo);
        $this->assertSame(MediaStorage::R2, StoredFile::query()->where('path', $logo)->value('disk'));
    }

    public function test_uploaded_logo_and_favicon_appear_on_the_storefront(): void
    {
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'logo' => UploadedFile::fake()->image('logo.png', 120, 40),
                'favicon' => UploadedFile::fake()->image('favicon.png', 32, 32),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $logo = (string) Setting::getValue('general', 'logo');
        $favicon = (string) Setting::getValue('general', 'favicon');
        $logoUrl = media_url($logo);
        $faviconUrl = media_url($favicon);

        $home = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString($logoUrl, $home);
        $this->assertStringContainsString('rel="apple-touch-icon"', $home);
        $this->assertStringContainsString($faviconUrl, $home);
        $this->assertStringNotContainsString('>LATAFA</a>', $home);
    }

    public function test_r2_cannot_be_switched_on_until_the_connection_test_passes(): void
    {
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
        $this->useFakeR2ForConnectionTests();
        Http::fake(['media.example.test/*' => Http::response('Not found', 404)]);

        $page = Livewire::test(ManageStorage::class)
            ->fillForm($this->r2Form())
            ->call('testConnection');

        $this->assertFalse(collect($page->get('testSteps'))->firstWhere('label', 'Open its public URL')['passed']);

        $page->call('save')->assertHasErrors(['data.active']);
        $this->assertSame(MediaStorage::SERVER, MediaStorage::active());
    }

    public function test_r2_can_be_switched_on_after_a_passing_connection_test(): void
    {
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
        $this->useFakeR2ForConnectionTests();
        Http::fake(fn (Request $request) => Http::response(
            Storage::disk('r2')->get(ltrim((string) parse_url($request->url(), PHP_URL_PATH), '/')) ?? '',
        ));

        Livewire::test(ManageStorage::class)
            ->fillForm($this->r2Form())
            ->call('testConnection')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(MediaStorage::R2, MediaStorage::active());
        $this->assertSame('r2-secret', Setting::getSecret(MediaStorage::SETTING_GROUP, 'r2_secret_access_key'));
        $this->assertSame([], Storage::disk('r2')->allFiles('latafa-connection-test'));
    }

    protected function useStorage(string $disk): void
    {
        Setting::setValue(MediaStorage::SETTING_GROUP, 'active', $disk);
    }

    protected function useFakeR2ForConnectionTests(): void
    {
        $this->app->instance(R2ConnectionTester::class, new class extends R2ConnectionTester
        {
            protected function disk(array $settings): Filesystem
            {
                return Storage::disk('r2');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function r2Form(): array
    {
        return [
            'active' => MediaStorage::R2,
            'r2_account_id' => 'abc123',
            'r2_access_key_id' => 'key-id',
            'r2_secret_access_key' => 'r2-secret',
            'r2_bucket' => 'latafa',
            'r2_public_url' => 'https://media.example.test',
        ];
    }
}
