<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function success(Order $order): View|RedirectResponse
    {
        $tokenKey = 'order_placed_'.$order->number;

        if (! session()->pull($tokenKey)) {
            return redirect()
                ->route('orders.track', ['number' => $order->number, 'phone' => $order->phone])
                ->with('status', __('Enter your phone to view this order.'));
        }

        $order->load('items');

        return view('pages.order-success', [
            'order' => $order,
        ]);
    }

    public function trackForm(Request $request): View
    {
        return view('pages.track-order', [
            'order' => null,
            'error' => null,
            'number' => $request->query('number'),
            'phone' => $request->query('phone'),
        ]);
    }

    public function track(Request $request): View
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
        ], [
            'phone.regex' => 'Enter a valid Bangladesh mobile number (01XXXXXXXXX).',
        ]);

        $order = Order::query()
            ->with('items')
            ->where('number', strtoupper(trim($validated['number'])))
            ->where('phone', $validated['phone'])
            ->first();

        return view('pages.track-order', [
            'order' => $order,
            'error' => $order ? null : 'We could not find an order with that ID and phone number.',
            'number' => $validated['number'],
            'phone' => $validated['phone'],
        ]);
    }
}
