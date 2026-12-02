<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageCheckoutSettings;
use App\Filament\Pages\ManageMetaPixel;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Support\OrderWorkflowActions;
use App\Filament\Widgets\DashboardStock;
use App\Filament\Widgets\DashboardToDo;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminOrganisationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_order_rows_show_only_the_next_step(): void
    {
        $order = Order::query()->firstOrFail();
        $order->update(['status' => 'pending_confirmation']);

        $this->assertSame('confirmOrder', OrderWorkflowActions::nextStep($order));

        Livewire::withQueryParams(['tab' => 'all'])
            ->test(ListOrders::class)
            ->assertActionVisible(TestAction::make('confirmOrder')->table($order))
            ->assertActionHidden(TestAction::make('markQualityChecked')->table($order))
            ->assertActionHidden(TestAction::make('assignCourier')->table($order));

        $order->update(['status' => 'processing']);
        $this->assertSame('markQualityChecked', OrderWorkflowActions::nextStep($order->refresh()));

        $order->update(['status' => 'delivered']);
        $this->assertNull(OrderWorkflowActions::nextStep($order->refresh()));
    }

    public function test_order_queue_tabs_filter_by_step(): void
    {
        $orders = Order::query()->take(2)->get();
        $orders[0]->update(['status' => 'pending_confirmation']);
        $orders[1]->update(['status' => 'quality_checked']);

        Livewire::withQueryParams(['tab' => 'to_confirm'])
            ->test(ListOrders::class)
            ->assertCanSeeTableRecords([$orders[0]])
            ->assertCanNotSeeTableRecords([$orders[1]]);
    }

    public function test_settings_pages_save_their_own_group(): void
    {
        Livewire::test(ManageCheckoutSettings::class)
            ->fillForm(['cod_threshold' => 7500])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(7500, (int) Setting::getValue('checkout', 'cod_threshold'));

        Livewire::test(ManageMetaPixel::class)
            ->fillForm(['pixel_id' => '123456789'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('123456789', Setting::getValue('seo', 'pixel_id'));

        Livewire::test(ManageSettings::class)
            ->fillForm(['brand_name' => 'Latafa Atelier'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Latafa Atelier', Setting::getValue('general', 'brand_name'));
        $this->assertSame(7500, (int) Setting::getValue('checkout', 'cod_threshold'));
        $this->assertSame('123456789', Setting::getValue('seo', 'pixel_id'));
    }

    public function test_dashboard_numbers_link_to_their_lists(): void
    {
        Livewire::test(DashboardToDo::class)
            ->assertSee('To confirm')
            ->assertSee('tab=to_confirm', escape: false)
            ->assertSee('tab=new', escape: false);

        Livewire::test(DashboardStock::class)
            ->assertSee('Out of stock')
            ->assertSee('out_of_stock', escape: false);
    }
}
