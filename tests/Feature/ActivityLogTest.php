<?php

namespace Tests\Feature;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\RelationManagers\TimelineRelationManager;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\Courier\CourierCredentials;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();
        ActivityLog::query()->delete();
    }

    public function test_staff_changes_are_recorded_with_old_and_new_values(): void
    {
        $product = Product::query()->firstOrFail();
        $oldPrice = $product->price_bdt;
        $this->actingAs($this->admin);

        $product->update(['price_bdt' => $oldPrice + 100]);

        $log = ActivityLog::query()->where('action', 'products.product_updated')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('products', $log->module);
        $this->assertSame(['price_bdt' => $oldPrice], $log->properties['old']);
        $this->assertSame(['price_bdt' => $oldPrice + 100], $log->properties['new']);
        $this->assertStringContainsString($product->name, $log->description);
    }

    public function test_secrets_and_passwords_are_masked(): void
    {
        $this->actingAs($this->admin);

        CourierCredentials::save(['pathao_enabled' => true, 'pathao_client_secret' => 'very-secret-value', 'steadfast_enabled' => false]);
        $this->admin->update(['password' => 'a-new-password-123']);

        $logs = ActivityLog::query()->get();
        $this->assertNotEmpty($logs->where('module', 'delivery'));
        foreach ($logs as $log) {
            $this->assertStringNotContainsString('very-secret-value', json_encode($log->properties));
            $this->assertStringNotContainsString('encrypted:', json_encode($log->properties));
        }
        $passwordLog = $logs->firstWhere('action', 'staff.user_updated');
        $this->assertSame(ActivityLog::MASK, $passwordLog->properties['new']['password']);
    }

    public function test_switching_logging_off_stops_recording_but_the_switch_itself_is_recorded(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListActivityLogs::class)
            ->callAction('loggingSettings', ['enabled' => false, 'retention_days' => 90])
            ->assertHasNoFormErrors();

        $switchLog = ActivityLog::query()->where('module', 'activity')->where('description', 'like', '%activity.enabled%')->sole();
        $this->assertSame($this->admin->id, $switchLog->user_id);
        $this->assertFalse($switchLog->properties['new']['value']);

        $before = ActivityLog::query()->count();
        Product::query()->firstOrFail()->update(['price_bdt' => 9999]);
        $this->assertSame($before, ActivityLog::query()->count());
    }

    public function test_per_staff_switch_is_respected_and_its_change_is_recorded(): void
    {
        $manager = User::query()->where('role', 'order_manager')->firstOrFail();
        $this->actingAs($this->admin);
        $manager->update(['activity_log_enabled' => false]);

        $this->assertDatabaseHas('activity_logs', ['action' => 'staff.user_updated', 'subject_id' => $manager->id, 'user_id' => $this->admin->id]);

        $this->actingAs($manager->fresh());
        $before = ActivityLog::query()->count();
        Order::query()->firstOrFail()->update(['staff_notes' => 'Called customer']);
        $this->assertSame($before, ActivityLog::query()->count());
    }

    public function test_only_super_admin_sees_logging_settings(): void
    {
        $manager = User::query()->where('role', 'order_manager')->firstOrFail();

        $this->actingAs($manager)->get('/admin/activity-logs')->assertForbidden();

        $this->actingAs($this->admin);
        Livewire::test(ListActivityLogs::class)->assertActionVisible('loggingSettings');
    }

    public function test_login_logout_and_failed_login_are_recorded_for_staff(): void
    {
        Auth::attempt(['email' => $this->admin->email, 'password' => 'wrong-password']);
        Auth::login($this->admin);
        Auth::logout();

        $this->assertSame(
            ['auth.login_failed', 'auth.login', 'auth.logout'],
            ActivityLog::query()->orderBy('id')->pluck('action')->all(),
        );
        $this->assertSame($this->admin->email, ActivityLog::query()->where('action', 'auth.login_failed')->value('properties')['email']);
    }

    public function test_customer_account_changes_are_not_staff_activity(): void
    {
        $customer = User::factory()->create(['role' => null]);
        $this->actingAs($customer);

        $customer->update(['name' => 'New Name']);

        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_viewer_filters_by_feature_and_exports_csv(): void
    {
        $this->actingAs($this->admin);
        $product = Product::query()->firstOrFail();
        $product->update(['price_bdt' => 1234]);
        Order::query()->firstOrFail()->update(['staff_notes' => 'Packed']);
        $productLog = ActivityLog::query()->where('module', 'products')->sole();
        $orderLog = ActivityLog::query()->where('module', 'orders')->sole();

        Livewire::test(ListActivityLogs::class)
            ->filterTable('module', ['products'])
            ->assertCanSeeTableRecords([$productLog])
            ->assertCanNotSeeTableRecords([$orderLog])
            ->callAction(TestAction::make('exportCsv')->table())
            ->assertFileDownloaded('activity-log-'.now()->format('Y-m-d').'.csv');
    }

    public function test_order_timeline_includes_order_line_changes(): void
    {
        $order = Order::query()->has('items')->firstOrFail();
        $this->actingAs($this->admin);
        $order->update(['staff_notes' => 'VIP']);
        $order->items()->firstOrFail()->update(['size' => 'XL']);

        $logs = ActivityLog::query()->get();

        Livewire::test(TimelineRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])
            ->assertCanSeeTableRecords($logs);
    }

    public function test_old_entries_are_pruned_after_the_retention_period(): void
    {
        Setting::setValue('activity', 'retention_days', 30);
        ActivityLog::record('orders.test_old', force: true);
        ActivityLog::record('orders.test_new', force: true);
        ActivityLog::query()->where('action', 'orders.test_old')->update(['created_at' => now()->subDays(31)]);

        $this->artisan('model:prune', ['--model' => [ActivityLog::class]])->assertSuccessful();

        $this->assertSame(['orders.test_new'], ActivityLog::query()->pluck('action')->all());
    }
}
