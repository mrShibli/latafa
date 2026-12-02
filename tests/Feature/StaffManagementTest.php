<?php

namespace Tests\Feature;

use App\Filament\Pages\InventoryOverview;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Models\Product;
use App\Models\StaffRole;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();
    }

    public function test_inactive_staff_cannot_open_the_admin(): void
    {
        $manager = User::factory()->create(['role' => 'order_manager', 'is_active' => false]);

        $this->actingAs($manager)->get('/admin')->assertForbidden();

        $manager->update(['is_active' => true]);
        $this->actingAs($manager)->get('/admin')->assertOk();
    }

    public function test_signing_in_records_last_login_and_count(): void
    {
        $this->assertSame(0, $this->admin->login_count);

        Auth::login($this->admin);
        Auth::login($this->admin);

        $this->admin->refresh();
        $this->assertSame(2, $this->admin->login_count);
        $this->assertNotNull($this->admin->last_login_at);
    }

    public function test_new_staff_needs_a_strong_confirmed_password(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateStaff::class)
            ->fillForm(['name' => 'New Staff', 'email' => 'new@latafa.com', 'role' => 'order_manager', 'password' => 'short', 'password_confirmation' => 'short'])
            ->call('create')
            ->assertHasFormErrors(['password']);

        Livewire::test(CreateStaff::class)
            ->fillForm(['name' => 'New Staff', 'email' => 'new@latafa.com', 'role' => 'order_manager', 'password' => 'strong-pass-123', 'password_confirmation' => 'different-123'])
            ->call('create')
            ->assertHasFormErrors(['password']);

        Livewire::test(CreateStaff::class)
            ->fillForm(['name' => 'New Staff', 'email' => 'new@latafa.com', 'role' => 'order_manager', 'password' => 'strong-pass-123', 'password_confirmation' => 'strong-pass-123'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(User::query()->where('email', 'new@latafa.com')->sole()->is_active);
    }

    public function test_staff_cannot_demote_or_deactivate_themselves(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditStaff::class, ['record' => $this->admin->getRouteKey()])
            ->fillForm(['role' => 'order_manager', 'is_active' => false])
            ->call('save');

        $this->admin->refresh();
        $this->assertSame('super_admin', $this->admin->role);
        $this->assertTrue($this->admin->is_active);

        Livewire::test(ListStaff::class)
            ->assertActionHidden(TestAction::make('delete')->table($this->admin))
            ->assertActionHidden(TestAction::make('toggleActive')->table($this->admin));
    }

    public function test_the_last_active_super_admin_cannot_be_demoted_or_deleted(): void
    {
        StaffRole::query()->create(['name' => 'Owner', 'slug' => 'owner', 'permissions' => ['system']]);
        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner);

        Livewire::test(EditStaff::class, ['record' => $this->admin->getRouteKey()])
            ->fillForm(['role' => 'order_manager'])
            ->call('save')
            ->assertHasFormErrors(['role']);
        $this->assertSame('super_admin', $this->admin->refresh()->role);

        Livewire::test(ListStaff::class)
            ->assertActionHidden(TestAction::make('delete')->table($this->admin))
            ->callAction(TestAction::make('toggleActive')->table($this->admin));
        $this->assertTrue($this->admin->refresh()->is_active);

        $second = User::factory()->create(['role' => 'super_admin']);
        Livewire::test(ListStaff::class)->callAction(TestAction::make('toggleActive')->table($second));
        $this->assertFalse($second->refresh()->is_active);
    }

    public function test_order_manager_sees_inventory_but_cannot_change_stock(): void
    {
        $manager = User::query()->where('role', 'order_manager')->firstOrFail();

        $this->actingAs($manager)->get(InventoryOverview::getUrl())->assertOk();
        $this->actingAs($manager)->get('/admin/contact-messages')->assertOk();
        $this->actingAs($manager)->get('/admin/staff')->assertForbidden();
        $this->actingAs($manager)->get('/admin/activity-logs')->assertForbidden();

        $this->actingAs($manager);
        Livewire::test(InventoryOverview::class)
            ->assertActionHidden(TestAction::make('stockIn')->table(Product::query()->firstOrFail()));
    }

    public function test_content_editor_cannot_open_the_inbox(): void
    {
        $editor = User::query()->where('role', 'content_editor')->firstOrFail();

        $this->actingAs($editor)->get('/admin/contact-messages')->assertForbidden();
    }

    public function test_customers_list_exports_csv(): void
    {
        User::factory()->create(['name' => 'Export Me', 'role' => null]);
        $this->actingAs($this->admin);

        Livewire::test(ListCustomers::class)
            ->callAction(TestAction::make('exportCsv')->table())
            ->assertFileDownloaded('customers-'.now()->format('Y-m-d').'.csv');
    }

    public function test_staff_can_open_their_profile_with_two_step_sign_in(): void
    {
        $this->actingAs($this->admin)->get('/admin/profile')->assertOk()->assertSee('Email verification codes');
    }
}
