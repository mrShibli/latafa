<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SeoAuditCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_seo_audit_writes_a_report(): void
    {
        $before = collect(File::files(base_path('seo/reports')))
            ->map(fn ($file) => $file->getFilename())
            ->all();

        $this->artisan('seo:audit', ['--write' => true])
            ->assertSuccessful();

        $after = collect(File::files(base_path('seo/reports')))
            ->map(fn ($file) => $file->getFilename())
            ->diff($before)
            ->values();

        $this->assertNotEmpty($after);
        $report = base_path('seo/reports/'.$after->first());
        $this->assertFileExists($report);
        $this->assertStringContainsString('# SEO audit', File::get($report));

        File::delete($report);
    }

    public function test_not_found_paths_are_recorded(): void
    {
        $this->get('/this-path-does-not-exist-xyz')->assertNotFound();

        $this->assertDatabaseHas('not_found_hits', [
            'path' => '/this-path-does-not-exist-xyz',
        ]);
    }
}
