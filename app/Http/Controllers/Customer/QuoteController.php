<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Support\Audit;
use App\Support\RequestFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuoteController extends Controller
{
    // List the customer's quote requests with their current status.
    public function index(Request $request)
    {
        $requests = QuoteRequest::with(['lines', 'quotes.order'])
            ->where('customer_id', $request->user()->id)
            ->latest('id')
            ->paginate(15);

        return view('customer.quotes.index', compact('requests'));
    }

    // Show one request with its quote, the actions allowed right now and earlier versions.
    public function show(QuoteRequest $quoteRequest)
    {
        abort_unless($this->mine($quoteRequest->customer_id), 404);
        $quoteRequest->load(['lines.item.substitutes', 'lines.designFile', 'quotes.lines', 'quotes.order']);

        // Walk back through the chain of requests this one replaced.
        $history = [];
        $parent = $quoteRequest->parent;
        while ($parent && count($history) < 20) {
            $history[] = $parent;
            $parent = $parent->parent;
        }

        return view('customer.quotes.show', [
            'req' => $quoteRequest,
            'quote' => $quoteRequest->latestQuote(),
            'history' => $history,
            'child' => QuoteRequest::where('parent_request_id', $quoteRequest->id)->first(),
        ]);
    }

    // Accept a quote: it becomes an order waiting for payment.
    public function accept(Quote $quote)
    {
        $quote->load('request');
        abort_unless($this->mine($quote->request->customer_id), 404);

        if ($quote->status === 'sent' && $quote->valid_until->isPast()) {
            $quote->update(['status' => 'expired']);
        }
        if ($quote->status !== 'sent') {
            return back()->withErrors(['quote' => 'This quote can no longer be accepted.']);
        }

        $order = DB::transaction(function () use ($quote) {
            $changed = Quote::where('id', $quote->id)->where('status', 'sent')->update(['status' => 'accepted', 'decided_at' => now()]);
            if (! $changed) {
                return null;
            }

            return Order::create([
                'quote_id' => $quote->id,
                'customer_id' => $quote->request->customer_id,
                'status' => 'awaiting_payment',
            ]);
        });

        if (! $order) {
            return back()->withErrors(['quote' => 'This quote can no longer be accepted.']);
        }

        Audit::log('quote.accepted', $quote);

        return redirect()->route('customer.orders.show', $order)
            ->with('status', 'Quote accepted. Please pay by EFT and upload your proof of payment.');
    }

    // Decline a quote: the matter is closed.
    public function decline(Quote $quote)
    {
        $quote->load('request');
        abort_unless($this->mine($quote->request->customer_id), 404);

        $changed = Quote::where('id', $quote->id)->whereIn('status', ['sent', 'expired'])->update(['status' => 'declined', 'decided_at' => now()]);
        if (! $changed) {
            return back()->withErrors(['quote' => 'This quote can no longer be declined.']);
        }

        Audit::log('quote.declined', $quote);

        return redirect()->route('customer.quotes.show', $quote->request)->with('status', 'You declined this quote. The matter is now closed.');
    }

    // Start a re-request: copy the order into the cart so it can be changed.
    public function revise(Request $request, Quote $quote)
    {
        $quote->load('request.lines');
        $req = $quote->request;
        abort_unless($this->mine($req->customer_id), 404);

        if ($req->status !== 'quoted' || ! in_array($quote->status, ['sent', 'expired'], true)) {
            return back()->withErrors(['quote' => 'This quote can no longer be changed.']);
        }

        $user = $request->user();
        DB::transaction(function () use ($user, $req) {
            CartItem::where('user_id', $user->id)->delete();
            foreach ($req->lines as $line) {
                CartItem::create([
                    'user_id' => $user->id,
                    'item_id' => $line->item_id,
                    'quantity' => $line->quantity,
                    'design_file_id' => $line->design_file_id,
                ]);
            }
            $user->customerProfile->update(['revising_request_id' => $req->id]);
        });

        return redirect()->route('customer.cart')
            ->with('status', 'Your order is in the cart. Change an item, quantity or design, then request a new quote.');
    }

    // Replace or remove unavailable items, producing a fresh request.
    public function resolve(Request $request, QuoteRequest $quoteRequest)
    {
        abort_unless($this->mine($quoteRequest->customer_id), 404);
        if ($quoteRequest->status !== 'action_needed') {
            return back()->withErrors(['choice' => 'This request does not need any changes.']);
        }

        $quoteRequest->load('lines.item.substitutes');
        $choices = (array) $request->input('choice', []);
        $rows = [];

        foreach ($quoteRequest->lines as $line) {
            // Available items carry over unchanged.
            if (! $line->item->hidden_from_customers) {
                $rows[] = [$line->item_id, $line->quantity, $line->design_file_id];
                continue;
            }

            // Unavailable items must be removed or replaced by a visible substitute.
            $choice = $choices[$line->id] ?? null;
            if ($choice === 'remove') {
                continue;
            }
            $substitute = $line->item->substitutes->first(
                fn ($s) => (string) $s->id === (string) $choice && ! $s->hidden_from_customers
            );
            if (! $substitute) {
                return back()->withErrors(['choice' => 'Choose a substitute or remove each unavailable item.'])->withInput();
            }
            $rows[] = [$substitute->id, $line->quantity, $line->design_file_id];
        }

        if (! $rows) {
            return back()->withErrors(['choice' => 'Nothing would be left in your request. Cancel it instead.']);
        }

        $new = RequestFactory::create($request->user(), $rows, $quoteRequest, 'substituted');
        Audit::log('request.resolved', $new, ['replaces' => $quoteRequest->id]);

        return redirect()->route('customer.quotes.show', $new)->with('status', 'Thank you. Your updated request has been sent.');
    }

    // Cancel a request that has not been quoted yet.
    public function cancel(QuoteRequest $quoteRequest)
    {
        abort_unless($this->mine($quoteRequest->customer_id), 404);

        if (! in_array($quoteRequest->status, ['requested', 'action_needed'], true)) {
            return back()->withErrors(['request' => 'This request can no longer be cancelled.']);
        }

        $quoteRequest->update(['status' => 'closed', 'close_reason' => 'cancelled', 'locked_by' => null, 'locked_at' => null]);
        Audit::log('request.cancelled', $quoteRequest);

        return redirect()->route('customer.quotes')->with('status', 'Request cancelled.');
    }
}
