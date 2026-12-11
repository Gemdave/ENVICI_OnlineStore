<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Audit;
use App\Support\Notifier;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // Orders with confirmed payment that still need to be placed with the supplier.
    public function ready()
    {
        $orders = Order::with(['customer', 'quote.lines'])->where('status', 'payment_confirmed')->orderBy('id')->get();
        $recent = Order::with(['customer', 'quote'])->where('status', 'ordered')->latest('placed_at')->limit(10)->get();

        return view('staff.ready', compact('orders', 'recent'));
    }

    // Mark an order as placed with the supplier and tell the customer.
    public function placed(Request $request, Order $order)
    {
        $changed = Order::where('id', $order->id)->where('status', 'payment_confirmed')
            ->update(['status' => 'ordered', 'placed_at' => now(), 'placed_by' => $request->user()->id]);

        if (! $changed) {
            return back()->withErrors(['order' => 'This order is not waiting to be placed.']);
        }

        $order->load('customer');
        Audit::log('order.placed', $order);
        Notifier::send(
            $order->customer,
            'Your order '.$order->reference.' has been placed',
            ['Your order has been placed with our suppliers.', 'Thank you for your business.'],
            'View your order',
            route('customer.orders.show', $order)
        );

        return back()->with('status', 'Order marked as placed and the customer has been notified.');
    }
}
