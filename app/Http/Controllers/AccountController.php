<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Measurement;
use App\Support\BangladeshDistricts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->string('tab', 'orders')->toString();

        return view('pages.account', [
            'user' => $user,
            'tab' => $tab,
            'orders' => $user->orders()->with('items')->latest()->get(),
            'addresses' => $user->addresses,
            'measurement' => $user->measurement,
            'wishlists' => $user->wishlists()->with('product.category')->latest()->get(),
            'districts' => BangladeshDistricts::all(),
            'editingAddress' => $request->filled('edit_address')
                ? $user->addresses()->whereKey($request->integer('edit_address'))->first()
                : null,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge([
            'phone' => filled($request->input('phone')) ? $request->input('phone') : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/', 'unique:users,phone,'.$user->id],
        ], [
            'phone.regex' => 'Enter a valid Bangladesh mobile number (01XXXXXXXXX).',
        ]);

        $user->update($validated);

        return redirect()->route('account.index', ['tab' => 'profile'])->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return redirect()->route('account.index', ['tab' => 'profile'])->with('status', 'Password updated.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $this->validateAddress($request);

        Address::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'is_dhaka_metro' => BangladeshDistricts::isDhakaMetro($validated['district']),
            'is_default' => $request->user()->addresses()->count() === 0,
        ]);

        return redirect()->route('account.index', ['tab' => 'addresses'])->with('status', 'Address saved.');
    }

    public function updateAddress(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($request, $address);
        $validated = $this->validateAddress($request);

        $address->update([
            ...$validated,
            'is_dhaka_metro' => BangladeshDistricts::isDhakaMetro($validated['district']),
        ]);

        return redirect()->route('account.index', ['tab' => 'addresses'])->with('status', 'Address updated.');
    }

    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($request, $address);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = $request->user()->addresses()->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return redirect()->route('account.index', ['tab' => 'addresses'])->with('status', 'Address removed.');
    }

    public function setDefaultAddress(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($request, $address);

        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return redirect()->route('account.index', ['tab' => 'addresses'])->with('status', 'Default address updated.');
    }

    public function storeMeasurements(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'profile_name' => ['required', 'string', 'max:80'],
            'chest' => ['nullable', 'numeric', 'min:0'],
            'waist' => ['nullable', 'numeric', 'min:0'],
            'hip' => ['nullable', 'numeric', 'min:0'],
            'kameez_length' => ['nullable', 'numeric', 'min:0'],
            'sleeve_length' => ['nullable', 'numeric', 'min:0'],
            'shoulder' => ['nullable', 'numeric', 'min:0'],
            'armhole' => ['nullable', 'numeric', 'min:0'],
            'trouser_length' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['required', 'in:inch,cm'],
        ]);

        Measurement::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return redirect()->route('account.index', ['tab' => 'measurements'])->with('status', 'Measurements saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'district' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
        ], [
            'phone.regex' => 'Enter a valid Bangladesh mobile number (01XXXXXXXXX).',
        ]);
    }

    private function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }
}
