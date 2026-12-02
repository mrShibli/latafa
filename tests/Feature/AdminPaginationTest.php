<?php

namespace Tests\Feature;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Http\Middleware\ResetStoredTablePageSize;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
    }

    public function test_admin_tables_show_twenty_rows_per_page_with_size_choices(): void
    {
        foreach (range(1, 25) as $index) {
            ContactMessage::query()->create(['name' => "Sender {$index}", 'contact' => "sender{$index}@example.com", 'message' => 'Hello', 'status' => 'new']);
        }

        $component = Livewire::withQueryParams(['tab' => 'all'])->test(ListContactMessages::class)
            ->assertSet('tableRecordsPerPage', 20)
            ->assertCountTableRecords(ContactMessage::query()->count());

        $table = $component->instance()->getTable();
        $this->assertSame([10, 20, 50, 100], $table->getPaginationPageOptions());
        $this->assertTrue($table->hasExtremePaginationLinks());
        $this->assertCount(20, $component->instance()->getTableRecords());

        $component->call('gotoPage', 2, $component->instance()->getTablePaginationPageName());
        $this->assertCount(ContactMessage::query()->count() - 20, $component->instance()->getTableRecords());
    }

    public function test_a_page_size_saved_before_the_new_default_is_reset_once(): void
    {
        $perPageKey = 'filament.tables.'.hash('sha256', ListOrders::class).'.per_page';

        $this->withSession([$perPageKey => 10])
            ->get(route('filament.admin.resources.orders.index'))
            ->assertOk()
            ->assertSessionMissing($perPageKey)
            ->assertSessionHas(ResetStoredTablePageSize::SESSION_KEY, ResetStoredTablePageSize::VERSION);

        $this->withSession([$perPageKey => 50, ResetStoredTablePageSize::SESSION_KEY => ResetStoredTablePageSize::VERSION])
            ->get(route('filament.admin.resources.orders.index'))
            ->assertSessionHas($perPageKey, 50);
    }
}
