<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\CommissionFlag;
use App\Models\Order;
use App\Models\PriceMismatchFlag;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsDemoData;
use Tests\TestCase;

class QuoteRulesTest extends TestCase
{
    use RefreshDatabase, BuildsDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    // Once sent, a quote's prices can never be edited.
    public function test_sent_quote_cannot_be_edited(): void
    {
        $quote = $this->makeQuote($this->makeCustomer(), $this->makeEmployee(), $this->makeItem());

        $this->expectException(\LogicException::class);
        $quote->update(['total_cents' => 1]);
    }

    // Quote lines are a permanent record.
    public function test_quote_lines_cannot_be_edited(): void
    {
        $quote = $this->makeQuote($this->makeCustomer(), $this->makeEmployee(), $this->makeItem());

        $this->expectException(\LogicException::class);
        QuoteLine::where('quote_id', $quote->id)->firstOrFail()->update(['unit_price_cents' => 1]);
    }

    // Only the lock holder can quote, and a second employee cannot take a lock that is in use.
    public function test_quote_lock_rules(): void
    {
        $alice = $this->makeEmployee();
        $bob = $this->makeEmployee();
        $request = $this->makeRequest($this->makeCustomer(), $this->makeItem());

        // Quoting without the lock does nothing.
        $this->actingAs($alice)->post(route('employee.requests.quote', $request), $this->quotePayload($request))->assertSessionHasErrors('quote');
        $this->assertSame(0, Quote::count());

        // Alice takes the lock; Bob cannot.
        $this->post(route('employee.requests.start', $request));
        $this->actingAs($bob)->post(route('employee.requests.start', $request))->assertSessionHasErrors('request');
        $this->assertSame($alice->id, (int) $request->fresh()->locked_by);

        // Bob also cannot send a quote while Alice holds the lock.
        $this->post(route('employee.requests.quote', $request), $this->quotePayload($request))->assertSessionHasErrors('quote');
        $this->assertSame(0, Quote::count());
    }

    // Non-commission employees always use their fixed rate, whatever the form says.
    public function test_non_commission_employee_uses_fixed_rate(): void
    {
        $employee = $this->makeEmployee('non_commission', 1200, 500);
        $request = $this->makeRequest($this->makeCustomer(), $this->makeItem(['base_price_cents' => 100000]));

        $this->actingAs($employee)->post(route('employee.requests.start', $request));
        $this->post(route('employee.requests.quote', $request), $this->quotePayload($request, ['commission_pct' => '5000']))->assertRedirect();

        $quote = Quote::firstOrFail();
        $this->assertSame(1200, (int) $quote->commission_bp);
        $this->assertSame(112000, (int) $quote->lines()->first()->unit_price_cents);
        $this->assertSame(0, CommissionFlag::count());
    }

    // An extreme commission is allowed but flagged for the admin.
    public function test_extreme_commission_is_flagged_not_blocked(): void
    {
        $employee = $this->makeEmployee('commission');
        $request = $this->makeRequest($this->makeCustomer(), $this->makeItem(['base_price_cents' => 10000]));

        $this->actingAs($employee)->post(route('employee.requests.start', $request));
        $this->post(route('employee.requests.quote', $request), $this->quotePayload($request, ['commission_pct' => '2000']))->assertRedirect();

        $this->assertSame(210000, (int) Quote::firstOrFail()->lines()->first()->unit_price_cents);
        $flag = CommissionFlag::firstOrFail();
        $this->assertSame('commission', $flag->reason);
        $this->assertSame(200000, (int) $flag->commission_bp);
    }

    // An overridden price skips commission and is flagged.
    public function test_override_skips_commission_and_is_flagged(): void
    {
        $employee = $this->makeEmployee('commission');
        $request = $this->makeRequest($this->makeCustomer(), $this->makeItem(['base_price_cents' => 100000]));

        $this->actingAs($employee)->post(route('employee.requests.start', $request));
        $this->post(route('employee.requests.quote', $request), $this->quotePayload($request, [], ['override' => '900.00', 'override_reason' => 'Loyal customer']))->assertRedirect();

        $line = Quote::firstOrFail()->lines()->first();
        $this->assertTrue((bool) $line->is_overridden);
        $this->assertSame(90000, (int) $line->unit_price_cents);
        $this->assertSame(0, (int) $line->commission_bp_applied);
        $this->assertSame('override', CommissionFlag::firstOrFail()->reason);
    }

    // A supplier price mismatch is noted for the admin and never blocks the quote.
    public function test_price_mismatch_is_noted_without_blocking(): void
    {
        $employee = $this->makeEmployee();
        $request = $this->makeRequest($this->makeCustomer(), $this->makeItem());

        $this->actingAs($employee)->post(route('employee.requests.start', $request));
        $this->post(route('employee.requests.quote', $request), $this->quotePayload($request, [], ['supplier_price' => '1100.00', 'mismatch_note' => 'Supplier raised the price']))->assertRedirect();

        $this->assertSame(1, Quote::count());
        $this->assertSame(110000, (int) PriceMismatchFlag::firstOrFail()->supplier_price_cents);
    }

    // Re-requesting needs a real change; with one, the old request and quote are superseded.
    public function test_re_request_needs_a_change(): void
    {
        $customer = $this->makeCustomer();
        $quote = $this->makeQuote($customer, $this->makeEmployee(), $this->makeItem(), 1);

        $this->actingAs($customer)->post(route('customer.quotes.revise', $quote))->assertRedirect(route('customer.cart'));
        $this->assertSame(1, CartItem::count());

        // Unchanged cart: refused.
        $this->post(route('customer.cart.submit'))->assertSessionHasErrors('cart');
        $this->assertSame(1, QuoteRequest::count());

        // Change the quantity: accepted as a new request.
        $this->put(route('customer.cart.update', CartItem::firstOrFail()), ['quantity' => 5]);
        $this->post(route('customer.cart.submit'))->assertSessionHasNoErrors();

        $this->assertSame(2, QuoteRequest::count());
        $old = $quote->request->fresh();
        $this->assertSame('closed', $old->status);
        $this->assertSame('revised', $old->close_reason);
        $this->assertSame('superseded', $quote->fresh()->status);
        $this->assertSame($old->id, (int) QuoteRequest::latest('id')->first()->parent_request_id);
    }

    // Declining closes the matter for good.
    public function test_declined_quote_cannot_be_accepted(): void
    {
        $customer = $this->makeCustomer();
        $quote = $this->makeQuote($customer, $this->makeEmployee(), $this->makeItem());

        $this->actingAs($customer)->post(route('customer.quotes.decline', $quote))->assertRedirect();
        $this->assertSame('declined', $quote->fresh()->status);

        $this->post(route('customer.quotes.accept', $quote))->assertSessionHasErrors('quote');
        $this->assertSame(0, Order::count());
    }

    // A quote past its validity date expires and cannot be accepted.
    public function test_expired_quote_cannot_be_accepted(): void
    {
        $customer = $this->makeCustomer();
        $quote = $this->makeQuote($customer, $this->makeEmployee(), $this->makeItem());
        Quote::where('id', $quote->id)->update(['valid_until' => now()->subHour()]);

        $this->actingAs($customer)->post(route('customer.quotes.accept', $quote))->assertSessionHasErrors('quote');

        $this->assertSame('expired', $quote->fresh()->status);
        $this->assertSame(0, Order::count());
    }

    // Removing an item after a quote is sent does not affect that quote.
    public function test_hiding_an_item_does_not_affect_sent_quotes(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeItem();
        $quote = $this->makeQuote($customer, $this->makeEmployee(), $item);

        $item->update(['hidden_from_customers' => true]);

        $this->actingAs($customer)->post(route('customer.quotes.accept', $quote))->assertRedirect();
        $this->assertSame(1, Order::count());
    }

    // An item hidden before the quote is sent blocks the quote; the customer is asked to choose a substitute.
    public function test_unavailable_item_flow(): void
    {
        $customer = $this->makeCustomer();
        $employee = $this->makeEmployee();
        $gone = $this->makeItem(['name' => 'Retired mug']);
        $substitute = $this->makeItem(['name' => 'New mug']);
        $gone->substitutes()->attach($substitute->id);
        $request = $this->makeRequest($customer, $gone, 3);

        $gone->update(['hidden_from_customers' => true]);

        // The employee cannot send a quote, but can send the request back.
        $this->actingAs($employee)->post(route('employee.requests.start', $request));
        $this->post(route('employee.requests.quote', $request), $this->quotePayload($request))->assertSessionHasErrors('quote');
        $this->assertSame(0, Quote::count());

        $this->post(route('employee.requests.unavailable', $request), ['message' => 'Sorry, please pick a substitute.'])->assertRedirect();
        $this->assertSame('action_needed', $request->fresh()->status);

        // The customer swaps to the substitute and a new request is created.
        $line = $request->lines()->first();
        $this->actingAs($customer)->post(route('customer.quotes.resolve', $request), ['choice' => [$line->id => $substitute->id]])->assertRedirect();

        $new = QuoteRequest::latest('id')->first();
        $this->assertNotSame($request->id, $new->id);
        $this->assertSame($request->id, (int) $new->parent_request_id);
        $this->assertSame('New mug', $new->lines()->first()->item_name);
        $this->assertSame(3, (int) $new->lines()->first()->quantity);
        $this->assertSame('substituted', $request->fresh()->close_reason);
    }
}
