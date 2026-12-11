<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Quote;
use App\Models\QuoteRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsDemoData;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase, BuildsDemoData;

    // The whole journey: cart, request, quote, accept, pay, verify, place the order.
    public function test_full_workflow_from_cart_to_placed_order(): void
    {
        Storage::fake('local');
        Mail::fake();

        $customer = $this->makeCustomer();
        $employee = $this->makeEmployee('commission', 0, 500);
        $item = $this->makeItem(['base_price_cents' => 100000]);

        // Customer adds two units to the cart and requests a quote.
        $this->actingAs($customer)->post(route('customer.cart.add'), ['item_id' => $item->id, 'quantity' => 2])
            ->assertRedirect(route('customer.cart'));
        $this->post(route('customer.cart.submit'))->assertRedirect();

        $request = QuoteRequest::firstOrFail();
        $this->assertSame('requested', $request->status);
        $this->assertSame(0, $customer->fresh()->customerProfile->revising_request_id ?? 0);

        // Employee takes the lock and sends a quote with 10% commission.
        $this->actingAs($employee)->post(route('employee.requests.start', $request))->assertRedirect();
        $this->post(route('employee.requests.quote', $request), $this->quotePayload($request))->assertRedirect();

        $quote = Quote::firstOrFail();
        $this->assertSame(220000, (int) $quote->subtotal_cents);
        $this->assertSame(11000, (int) $quote->admin_fee_cents);
        $this->assertSame(34650, (int) $quote->vat_cents);
        $this->assertSame(265650, (int) $quote->total_cents);
        $this->assertSame('quoted', $request->fresh()->status);

        // Customer accepts and uploads proof of payment.
        $this->actingAs($customer)->post(route('customer.quotes.accept', $quote))->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame('awaiting_payment', $order->status);

        $this->post(route('customer.orders.proof', $order), [
            'proof' => UploadedFile::fake()->createWithContent('proof.png', $this->tinyPng()),
        ])->assertRedirect();
        $this->assertSame('payment_submitted', $order->fresh()->status);

        // Employee confirms the payment, then marks the order as placed.
        $proof = PaymentProof::firstOrFail();
        $this->actingAs($employee)->post(route('staff.proofs.confirm', $proof))->assertRedirect();
        $this->assertSame('payment_confirmed', $order->fresh()->status);

        $this->post(route('staff.orders.placed', $order))->assertRedirect();
        $this->assertSame('ordered', $order->fresh()->status);
    }

    // A rejected proof sends the order back to "awaiting payment" so a new one can be uploaded.
    public function test_rejected_proof_returns_order_to_awaiting_payment(): void
    {
        Storage::fake('local');
        Mail::fake();

        $customer = $this->makeCustomer();
        $employee = $this->makeEmployee();
        $quote = $this->makeQuote($customer, $employee, $this->makeItem());

        $this->actingAs($customer)->post(route('customer.quotes.accept', $quote));
        $order = Order::firstOrFail();
        $this->post(route('customer.orders.proof', $order), ['proof' => UploadedFile::fake()->createWithContent('p.png', $this->tinyPng())]);

        $this->actingAs($employee)->post(route('staff.proofs.reject', PaymentProof::firstOrFail()), ['reason' => 'Amount is wrong'])->assertRedirect();

        $this->assertSame('awaiting_payment', $order->fresh()->status);
        $this->assertSame('rejected', PaymentProof::firstOrFail()->status);
    }

    // Only PNG designs are accepted until an admin switches other types on.
    public function test_only_png_designs_are_accepted_by_default(): void
    {
        Storage::fake('local');

        $customer = $this->makeCustomer();
        $item = $this->makeItem();

        $this->actingAs($customer)->post(route('customer.cart.add'), [
            'item_id' => $item->id, 'quantity' => 1,
            'design' => UploadedFile::fake()->createWithContent('design.pdf', '%PDF-1.4 test'),
        ])->assertSessionHasErrors('design');

        $this->post(route('customer.cart.add'), [
            'item_id' => $item->id, 'quantity' => 1,
            'design' => UploadedFile::fake()->createWithContent('design.png', $this->tinyPng()),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('design_files', 1);
    }
}
