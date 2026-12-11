<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\PaymentProof;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    // List proofs of payment waiting to be checked.
    public function index()
    {
        $proofs = PaymentProof::with(['order.customer', 'order.quote'])->where('status', 'pending')->orderBy('id')->get();

        return view('staff.payments', compact('proofs'));
    }

    // Confirm a proof: the order is ready to be placed with the supplier.
    public function confirm(Request $request, PaymentProof $proof)
    {
        $done = DB::transaction(function () use ($request, $proof) {
            $locked = PaymentProof::with('order')->lockForUpdate()->find($proof->id);
            if (! $locked || $locked->status !== 'pending') {
                return false;
            }
            $locked->update(['status' => 'confirmed', 'verified_by' => $request->user()->id, 'verified_at' => now()]);
            $locked->order->update(['status' => 'payment_confirmed']);

            return true;
        });

        if (! $done) {
            return back()->withErrors(['proof' => 'This proof has already been handled.']);
        }

        $proof->load('order.customer', 'order.quote');
        Audit::log('payment.confirmed', $proof->order);
        Notifier::send(
            $proof->order->customer,
            'Payment confirmed for order '.$proof->order->reference,
            ['We have received your payment of '.Money::fmt($proof->order->quote->total_cents).'.', 'We will now place your order with our suppliers and let you know once it is done.'],
            'View your order',
            route('customer.orders.show', $proof->order)
        );

        return back()->with('status', 'Payment confirmed.');
    }

    // Reject a proof: the customer is asked to upload a new one.
    public function reject(Request $request, PaymentProof $proof)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $done = DB::transaction(function () use ($request, $proof, $data) {
            $locked = PaymentProof::with('order')->lockForUpdate()->find($proof->id);
            if (! $locked || $locked->status !== 'pending') {
                return false;
            }
            $locked->update([
                'status' => 'rejected',
                'reject_reason' => $data['reason'],
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);
            $locked->order->update(['status' => 'awaiting_payment']);

            return true;
        });

        if (! $done) {
            return back()->withErrors(['proof' => 'This proof has already been handled.']);
        }

        $proof->load('order.customer');
        Audit::log('payment.rejected', $proof->order, ['reason' => $data['reason']]);
        Notifier::send(
            $proof->order->customer,
            'Please upload your proof of payment again ('.$proof->order->reference.')',
            ['We could not accept your proof of payment.', 'Reason: '.$data['reason']],
            'Upload a new proof',
            route('customer.orders.show', $proof->order)
        );

        return back()->with('status', 'Proof rejected and the customer has been asked to upload a new one.');
    }
}
