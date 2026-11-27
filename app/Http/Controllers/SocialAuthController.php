<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirect(string $provider): RedirectResponse
    {
        $this->assertProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        $this->assertProvider($provider);

        $socialUser = Socialite::driver($provider)->user();
        $idField = $provider.'_id';

        $user = User::query()->where($idField, $socialUser->getId())->first();

        if (! $user && $socialUser->getEmail()) {
            $user = User::query()->where('email', $socialUser->getEmail())->first();
            if ($user) {
                $user->update([$idField => $socialUser->getId()]);
            }
        }

        if (! $user) {
            $user = User::query()->create([
                'name' => $socialUser->getName() ?: 'Latapa Guest',
                'email' => $socialUser->getEmail() ?: $provider.'_'.$socialUser->getId().'@latapa.local',
                'password' => Str::password(32),
                $idField => $socialUser->getId(),
            ]);
        }

        Auth::login($user, true);

        return redirect()->intended(route('account.index'));
    }

    protected function assertProvider(string $provider): void
    {
        abort_unless(in_array($provider, ['google', 'facebook'], true), 404);

        $auth = Setting::group('auth');
        $enabled = $provider === 'google'
            ? ($auth['google_login'] ?? false)
            : ($auth['facebook_login'] ?? false);

        abort_unless($enabled, 404);
    }
}
