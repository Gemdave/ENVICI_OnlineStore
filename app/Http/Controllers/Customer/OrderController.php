<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Support\DesignUploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // List the customer's orders.
    public function index(Request $request)
    {
        $orders = Order::with('quote')->where('customer_id', $request->user()->id)->latest('id')->paginate(15);

        return view('customer.orders.index', compact('orders'));
    }

    // Show payment details, the itemized quote and any proofs of payment.
    public function show(Order $order)
    {
        abort_unless($this->mine($order->customer_id), 404);
        $order->load(['quote.lines', 'quote.request', 'proofs']);

        return view('customer.orders.show', compact('order'));
    }

    // Upload proof of payment; staff are then asked to verify it.
    public function proof(Request $request, Order $order)
    {
        abort_unless($this->mine($order->customer_id), 404);

        if ($order->status !== 'awaiting_payment') {
            return back()->withErrors(['proof' => 'Proof of payment cannot be uploaded for this order right now.']);
        }

        $request->validate(['proof' => ['required', 'file']]);
        $file = $request->file('proof');

        if ($error = DesignUploader::validate($file, DesignUploader::PROOF_TYPES)) {
            return back()->withErrors(['proof' => $error]);
        }

        DB::transaction(function () use ($order, $file) {
            PaymentProof::create([
                'order_id' => $order->id,
                'path' => $file->store('proofs/'.$order->id, 'local'),
                'original_name' => $file->getClientOriginalName(),
                'mime' => (string) $file->getMimeType(),
                'status' => 'pending',
            ]);
            $order->update(['status' => 'payment_submitted']);
        });

        return redirect()->route('customer.orders.show', $order)->with('status', 'Proof of payment received. We will confirm it shortly.');
    }
}
