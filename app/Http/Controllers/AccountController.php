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
            'orders' => $user->orders()->with('items')->get(),
            'addresses' => $user->addresses,
            'measurement' => $user->measurement,
            'wishlists' => $user->wishlists()->with('product.category')->latest()->get(),
            'districts' => BangladeshDistricts::all(),
        ]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'district' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
        ]);

        Address::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'is_dhaka_metro' => BangladeshDistricts::isDhakaMetro($validated['district']),
            'is_default' => $request->user()->addresses()->count() === 0,
        ]);

        return redirect()->route('account.index', ['tab' => 'addresses'])->with('status', 'Address saved.');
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
}
