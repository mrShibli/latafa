<?php

namespace Tests;

use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('r2', ['url' => 'https://media.example.test']);
        MediaStorage::flushResolved();
    }
}
