<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageEmailSettings;
use App\Filament\Widgets\StatsOverview;
use App\Mail\TemplatedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class EnvironmentSetupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_placing_an_order_queues_the_branded_confirmation_email(): void
    {
        Mail::fake();
        Setting::setValue('notifications', 'notify_order_placed', 'Hi {{customer_name}}, order {{order_number}} received.');
        $product = Product::query()->published()->firstOrFail();
        $product->update(['track_inventory' => true, 'stock_qty' => 5]);

        $this->withSession(['cart' => [
            $product->id.'-unstitched' => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price_bdt,
                'image' => $product->primary_image,
                'stitching' => 'unstitched',
                'size' => null,
                'quantity' => 1,
            ],
        ]])->post(route('checkout.store'), [
            'customer_name' => 'Mail Tester',
            'phone' => '01712345678',
            'email' => 'buyer@example.com',
            'district' => 'Gazipur',
            'address' => 'House 1',
        ])->assertRedirect();

        $order = Order::query()->where('customer_name', 'Mail Tester')->firstOrFail();

        Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('buyer@example.com')
            && str_contains($mail->body, 'Hi Mail Tester, order '.$order->number)
            && $mail->afterCommit === true);
    }

    public function test_admin_sender_settings_are_saved_and_applied_to_outgoing_mail(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        Livewire::test(ManageEmailSettings::class)
            ->fillForm([
                'from_name' => 'Latafa Orders',
                'from_address' => 'orders@latafa.test',
                'reply_to' => 'care@latafa.test',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        config(['mail.from.address' => 'hello@example.com', 'mail.from.name' => 'Default']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('orders@latafa.test', config('mail.from.address'));
        $this->assertSame('Latafa Orders', config('mail.from.name'));
        $this->assertSame('care@latafa.test', (new TemplatedMail('Subject', 'Body'))->envelope()->replyTo[0]->address);
    }

    public function test_admin_smtp_settings_override_env_mailer_when_enabled(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        config([
            'mail.default' => 'log',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 2525,
        ]);

        Livewire::test(ManageEmailSettings::class)
            ->fillForm([
                'smtp_enabled' => true,
                'smtp_host' => 'smtp.example.test',
                'smtp_port' => 465,
                'smtp_scheme' => 'smtps',
                'smtp_username' => 'orders@latafa.test',
                'smtp_password' => 'secret-pass',
                'from_name' => 'Latafa',
                'from_address' => 'orders@latafa.test',
                'notify_order_placed' => 'Order {{order_number}} placed for {{customer_name}}.',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.test', config('mail.mailers.smtp.host'));
        $this->assertSame(465, (int) config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('orders@latafa.test', config('mail.mailers.smtp.username'));
        $this->assertSame('secret-pass', config('mail.mailers.smtp.password'));
        $this->assertSame(
            'Order {{order_number}} placed for {{customer_name}}.',
            Setting::getValue('notifications', 'notify_order_placed')
        );

        config(['mail.default' => 'log']);
        (new AppServiceProvider($this->app))->boot();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('secret-pass', config('mail.mailers.smtp.password'));
    }

    public function test_send_test_email_action_sends_immediately_to_the_given_address(): void
    {
        Mail::fake();
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        Livewire::test(ManageEmailSettings::class)
            ->callAction('sendTest', ['to' => 'owner@example.com'])
            ->assertNotified();

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('owner@example.com'));
    }

    public function test_dashboard_revenue_excludes_cancelled_and_returned_orders(): void
    {
        Order::query()->delete();
        $this->createOrder('LTF-REV-1', 1200, 'delivered');
        $this->createOrder('LTF-REV-2', 5000, 'cancelled');
        $this->createOrder('LTF-REV-3', 7000, 'returned');

        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        Livewire::test(StatsOverview::class)
            ->assertSee('BDT 1,200')
            ->assertDontSee('BDT 13,200')
            ->assertDontSee('BDT 6,200');
    }

    public function test_app_runs_on_dhaka_time(): void
    {
        $this->assertSame('Asia/Dhaka', config('app.timezone'));
        $this->assertSame('Asia/Dhaka', now()->timezoneName);
    }

    protected function createOrder(string $number, int $total, string $status): void
    {
        Order::query()->create([
            'number' => $number,
            'customer_name' => 'Revenue Tester',
            'phone' => '01712345678',
            'district' => 'Dhaka',
            'is_dhaka_metro' => true,
            'address' => 'House 1',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'subtotal_bdt' => $total,
            'shipping_bdt' => 0,
            'discount_bdt' => 0,
            'total_bdt' => $total,
            'status' => $status,
        ]);
    }
}
