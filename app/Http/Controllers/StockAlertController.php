<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockAlertController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:120', 'required_without:phone'],
            'phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/', 'required_without:email'],
        ]);

        StockAlert::query()->updateOrCreate(
            [
                'product_id' => $product->id,
                'email' => $validated['email'] ?? null,
            ],
            [
                'phone' => $validated['phone'] ?? null,
                'notified' => false,
                'notified_at' => null,
            ]
        );

        return back()->with('status', 'We will notify you when this piece is back in stock.');
    }
}
