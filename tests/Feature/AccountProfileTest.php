<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old-'.uniqid().'@example.com',
            'phone' => '017'.random_int(10000000, 99999999),
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => 'New Name',
                'email' => $user->email,
                'phone' => $user->phone,
            ])
            ->assertRedirect(route('account.index', ['tab' => 'profile']));

        $this->assertSame('New Name', $user->fresh()->name);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('account.index', ['tab' => 'profile']));

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }
}
