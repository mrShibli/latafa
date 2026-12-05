<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\StockAlerts\Pages\ListStockAlerts;
use App\Mail\TemplatedMail;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\StockAlertNotifier;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class StockAlertWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        StockAlert::query()->delete();

        $this->admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();
        $this->product = Product::query()->published()->firstOrFail();
        $this->product->update(['track_inventory' => true, 'stock_qty' => 0, 'name_bn' => 'নূর লন']);
    }

    public function test_phone_only_customers_for_one_product_are_all_kept(): void
    {
        $this->post(route('stock-alerts.store', $this->product), ['phone' => '01711111111'])->assertSessionHasNoErrors();
        $this->post(route('stock-alerts.store', $this->product), ['phone' => '01822222222'])->assertSessionHasNoErrors();
        $this->post(route('stock-alerts.store', $this->product), ['phone' => '01711111111'])->assertSessionHasNoErrors();

        $this->assertSame(
            ['01711111111', '01822222222'],
            StockAlert::query()->where('product_id', $this->product->id)->orderBy('phone')->pluck('phone')->all()
        );
        $this->assertSame(StockAlert::STATUS_WAITING, StockAlert::query()->firstOrFail()->status);
    }

    public function test_restock_moves_waiting_alerts_to_ready_without_emailing(): void
    {
        Mail::fake();
        $withEmail = $this->alert(['email' => 'buyer@example.com', 'phone' => '01711111111', 'name' => 'Ayesha', 'locale' => 'en']);
        $phoneOnly = $this->alert(['phone' => '01822222222']);

        app(InventoryService::class)->stockIn($this->product, 5, null, 'Restock');

        Mail::assertNothingSent();
        $this->assertSame(StockAlert::STATUS_READY, $withEmail->fresh()->status);
        $this->assertNull($withEmail->fresh()->email_sent_at);
        $this->assertSame(StockAlert::STATUS_READY, $phoneOnly->fresh()->status);
    }

    public function test_staff_send_email_sends_immediately(): void
    {
        Mail::fake();
        $alert = $this->alert(['email' => 'buyer@example.com', 'name' => 'Ayesha', 'locale' => 'en']);

        app(InventoryService::class)->stockIn($this->product, 5, null, 'Restock');

        Mail::assertNothingSent();
        $this->assertSame(StockAlert::STATUS_READY, $alert->fresh()->status);

        $this->actingAs($this->admin);
        $this->assertTrue(app(StockAlertNotifier::class)->sendEmail($alert->fresh()->load('product')));

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('buyer@example.com')
            && $mail->mailSubject === $this->product->name.' is back in stock'
            && str_contains($mail->body, 'Hi Ayesha')
            && str_contains((string) $mail->footerNote, route('stock-alerts.unsubscribe', $alert->token)));
        $this->assertSame(StockAlert::STATUS_DONE, $alert->fresh()->status);
        $this->assertSame($this->admin->id, $alert->fresh()->handled_by);

        $ready = $this->alert(['email' => 'second@example.com', 'status' => StockAlert::STATUS_READY]);
        Livewire::test(ListStockAlerts::class)
            ->set('activeTab', StockAlert::STATUS_READY)
            ->callAction(TestAction::make('sendEmail')->table($ready))
            ->assertNotified();
        $this->assertSame(StockAlert::STATUS_DONE, $ready->fresh()->status);
    }

    public function test_templates_render_placeholders_in_the_customers_language(): void
    {
        $notifier = app(StockAlertNotifier::class);
        $bangla = $this->alert(['phone' => '01711111111', 'name' => 'রিনা', 'locale' => 'bn']);

        $message = $notifier->render($bangla, 'whatsapp');
        $this->assertStringContainsString('রিনা', $message);
        $this->assertStringContainsString('নূর লন', $message);
        $this->assertStringContainsString(route('products.show', $this->product), $message);
        $this->assertStringContainsString(number_format($this->product->price_bdt), $message);

        Setting::setValue('stock_alerts', 'whatsapp_en', '{{brand_name}}: {{product_name}} for {{customer_name}}');
        Setting::setValue('general', 'brand_name', 'Latafa');
        $english = $this->alert(['phone' => '01822222222', 'locale' => 'en']);

        $this->assertSame('Latafa: '.$this->product->name.' for there', $notifier->render($english, 'whatsapp'));
        $this->assertStringStartsWith('https://wa.me/8801822222222?text=', (string) $notifier->whatsappUrl($english));
    }

    public function test_mark_done_records_who_and_when(): void
    {
        $alert = $this->alert(['phone' => '01711111111', 'status' => StockAlert::STATUS_READY]);
        $this->actingAs($this->admin);

        Livewire::test(ListStockAlerts::class)
            ->callAction(TestAction::make('markDone')->table($alert));

        $alert->refresh();
        $this->assertSame(StockAlert::STATUS_DONE, $alert->status);
        $this->assertSame($this->admin->id, $alert->handled_by);
        $this->assertNotNull($alert->done_at);
        $this->assertNotNull($alert->whatsapp_done_at);
    }

    public function test_unsubscribe_needs_a_confirm_click_and_stops_emails(): void
    {
        Mail::fake();
        $alert = $this->alert(['email' => 'buyer@example.com']);

        $this->get(route('stock-alerts.unsubscribe', $alert->token))->assertOk()->assertSee('Unsubscribe');
        $this->assertNull($alert->fresh()->unsubscribed_at);

        $this->post(route('stock-alerts.unsubscribe.confirm', $alert->token))->assertRedirect();
        $this->assertNotNull($alert->fresh()->unsubscribed_at);

        app(InventoryService::class)->stockIn($this->product, 2, null, 'Restock');
        Mail::assertNothingSent();
    }

    public function test_staff_can_add_an_alert_for_a_phone_call_customer(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListStockAlerts::class)
            ->callAction('create', ['product_id' => $this->product->id, 'name' => 'Phone caller', 'phone' => '01933333333', 'locale' => 'bn'])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $this->product->id,
            'phone' => '01933333333',
            'source' => 'staff',
            'status' => StockAlert::STATUS_WAITING,
        ]);
    }

    public function test_customers_list_filters_customers_waiting_for_restock(): void
    {
        $waiting = User::query()->create(['name' => 'Waiting Buyer', 'email' => 'wait@example.com', 'phone' => '01755555555', 'password' => 'secret-password']);
        $other = User::query()->create(['name' => 'Other Buyer', 'email' => 'other@example.com', 'phone' => '01766666666', 'password' => 'secret-password']);
        $this->alert(['phone' => '01755555555']);
        $this->actingAs($this->admin);

        Livewire::test(ListCustomers::class)
            ->filterTable('waiting_for_restock')
            ->assertCanSeeTableRecords([$waiting])
            ->assertCanNotSeeTableRecords([$other]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function alert(array $attributes): StockAlert
    {
        return StockAlert::query()->create(['product_id' => $this->product->id, ...$attributes]);
    }
}
