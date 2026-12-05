<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StockAlertController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:120', 'required_without:phone'],
            'phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/', 'required_without:email'],
        ]);

        $email = isset($validated['email']) ? mb_strtolower(trim($validated['email'])) : null;
        $phone = $validated['phone'] ?? null;
        $user = Auth::user();

        $byPhone = $phone ? StockAlert::query()->where('product_id', $product->id)->where('phone', $phone)->first() : null;
        $byEmail = $email ? StockAlert::query()->where('product_id', $product->id)->where('email', $email)->first() : null;

        if ($byPhone && $byEmail && ! $byPhone->is($byEmail)) {
            $byEmail->delete();
            $byEmail = null;
        }

        $alert = $byPhone ?? $byEmail ?? new StockAlert(['product_id' => $product->id]);

        $waiting = $product->isUpcoming() || ! $product->in_stock;

        $alert->fill([
            'user_id' => $alert->user_id ?? $user?->id,
            'name' => $alert->name ?? $user?->name,
            'email' => $email ?? $alert->email,
            'phone' => $phone ?? $alert->phone,
            'locale' => app()->getLocale() === 'en' ? 'en' : 'bn',
            'status' => $waiting ? StockAlert::STATUS_WAITING : StockAlert::STATUS_READY,
            'notified' => false,
            'notified_at' => null,
            'done_at' => null,
            'unsubscribed_at' => null,
        ])->save();

        $message = $product->isUpcoming()
            ? __('We will notify you when this piece launches.')
            : __('We will notify you when this piece is back in stock.');

        return back()->with('status', $message);
    }

    public function unsubscribe(string $token): View
    {
        return view('pages.stock-alert-unsubscribe', [
            'alert' => StockAlert::query()->where('token', $token)->with('product')->firstOrFail(),
        ]);
    }

    public function confirmUnsubscribe(string $token): RedirectResponse
    {
        $alert = StockAlert::query()->where('token', $token)->firstOrFail();

        $alert->forceFill([
            'unsubscribed_at' => now(),
            'status' => $alert->phone ? $alert->status : StockAlert::STATUS_DONE,
            'done_at' => $alert->phone ? $alert->done_at : now(),
        ])->save();

        return redirect()->route('stock-alerts.unsubscribe', $token);
    }
}
