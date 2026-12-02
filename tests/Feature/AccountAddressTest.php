<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_create_update_default_and_delete_address(): void
    {
        $phone = '017'.random_int(10000000, 99999999);
        $user = User::factory()->create([
            'phone' => $phone,
        ]);

        $this->actingAs($user)
            ->post(route('account.addresses.store'), [
                'label' => 'Home',
                'recipient_name' => 'Test User',
                'phone' => $phone,
                'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
                'address' => 'House 1',
            ])
            ->assertRedirect(route('account.index', ['tab' => 'addresses']));

        $address = Address::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($address->is_default);

        $this->actingAs($user)
            ->post(route('account.addresses.store'), [
                'label' => 'Office',
                'recipient_name' => 'Test User',
                'phone' => $phone,
                'district' => 'Gazipur',
                'address' => 'Office 2',
            ])
            ->assertRedirect(route('account.index', ['tab' => 'addresses']));

        $office = Address::query()->where('user_id', $user->id)->where('label', 'Office')->firstOrFail();

        $this->actingAs($user)
            ->post(route('account.addresses.default', $office))
            ->assertRedirect(route('account.index', ['tab' => 'addresses']));

        $this->assertTrue($office->fresh()->is_default);
        $this->assertFalse($address->fresh()->is_default);

        $this->actingAs($user)
            ->put(route('account.addresses.update', $office), [
                'label' => 'Work',
                'recipient_name' => 'Test User',
                'phone' => $phone,
                'district' => 'Gazipur',
                'address' => 'Office 3',
            ])
            ->assertRedirect(route('account.index', ['tab' => 'addresses']));

        $this->assertSame('Work', $office->fresh()->label);

        $this->actingAs($user)
            ->delete(route('account.addresses.destroy', $office))
            ->assertRedirect(route('account.index', ['tab' => 'addresses']));

        $this->assertNull(Address::query()->find($office->id));
        $this->assertTrue($address->fresh()->is_default);
    }
}
