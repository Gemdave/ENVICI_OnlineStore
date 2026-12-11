<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Item;
use App\Models\QuoteRequest;
use App\Support\Audit;
use App\Support\DesignUploader;
use App\Support\RequestFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    // Show the cart, flagging items that are no longer available.
    public function index(Request $request)
    {
        $user = $request->user();
        $lines = CartItem::with(['item.substitutes', 'designFile'])->where('user_id', $user->id)->orderBy('id')->get();
        $revisingId = $user->customerProfile?->revising_request_id;

        return view('customer.cart', [
            'lines' => $lines,
            'blocked' => $lines->contains(fn ($line) => $line->item->hidden_from_customers),
            'types' => DesignUploader::allowedTypes(),
            'revising' => $revisingId ? QuoteRequest::find($revisingId) : null,
        ]);
    }

    // Add an item (with an optional print design) to the cart.
    public function add(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'design' => ['nullable', 'file'],
        ]);

        $item = Item::findOrFail($data['item_id']);
        abort_if($item->hidden_from_customers, 404);
        $user = $request->user();

        // Validate and store the design file when one was uploaded.
        $designId = null;
        if ($request->hasFile('design')) {
            if ($error = DesignUploader::validate($request->file('design'), DesignUploader::allowedTypes())) {
                return back()->withErrors(['design' => $error])->withInput();
            }
            $designId = DesignUploader::storeDesign($request->file('design'), $user)->id;
        }

        // Plain (no design) lines for the same item are merged into one.
        $existing = $designId
            ? null
            : CartItem::where('user_id', $user->id)->where('item_id', $item->id)->whereNull('design_file_id')->first();

        if ($existing) {
            $existing->increment('quantity', $data['quantity']);
        } else {
            CartItem::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'quantity' => $data['quantity'],
                'design_file_id' => $designId,
            ]);
        }

        return redirect()->route('customer.cart')->with('status', $item->name.' was added to your cart.');
    }

    // Change a cart line's quantity or design.
    public function update(Request $request, CartItem $cartItem)
    {
        abort_unless($this->mine($cartItem->user_id), 404);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'design' => ['nullable', 'file'],
        ]);

        if ($request->hasFile('design')) {
            if ($error = DesignUploader::validate($request->file('design'), DesignUploader::allowedTypes())) {
                return back()->withErrors(['design' => $error]);
            }
            $cartItem->design_file_id = DesignUploader::storeDesign($request->file('design'), $request->user())->id;
        } elseif ($request->boolean('remove_design')) {
            $cartItem->design_file_id = null;
        }

        $cartItem->quantity = $data['quantity'];
        $cartItem->save();

        return back()->with('status', 'Cart updated.');
    }

    // Remove a line from the cart.
    public function remove(CartItem $cartItem)
    {
        abort_unless($this->mine($cartItem->user_id), 404);
        $cartItem->delete();

        return back()->with('status', 'Item removed from your cart.');
    }

    // Swap an unavailable cart item for one of its substitutes.
    public function swap(Request $request, CartItem $cartItem)
    {
        abort_unless($this->mine($cartItem->user_id), 404);
        $data = $request->validate(['substitute_id' => ['required', 'integer']]);

        $substitute = $cartItem->item->substitutes()
            ->where('items.id', $data['substitute_id'])
            ->where('hidden_from_customers', false)
            ->firstOrFail();

        $cartItem->update(['item_id' => $substitute->id]);

        return back()->with('status', 'Swapped to '.$substitute->name.'.');
    }

    // Turn the cart into a quote request (or a re-request when revising an earlier one).
    public function submit(Request $request)
    {
        $user = $request->user();
        $lines = CartItem::with('item')->where('user_id', $user->id)->get();

        if ($lines->isEmpty()) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }
        if ($lines->contains(fn ($line) => $line->item->hidden_from_customers)) {
            return back()->withErrors(['cart' => 'Some items are no longer available. Swap or remove them first.']);
        }

        // When revising, the request being replaced must still be open and something must have changed.
        $profile = $user->customerProfile;
        $parent = null;
        if ($profile && $profile->revising_request_id) {
            $parent = QuoteRequest::with('lines')->find($profile->revising_request_id);
            if ($parent && (! $this->mine($parent->customer_id) || $parent->status !== 'quoted' || $parent->quotes()->where('status', 'accepted')->exists())) {
                $profile->update(['revising_request_id' => null]);

                return back()->withErrors(['cart' => 'That quote can no longer be changed. Your cart will now create a new request.']);
            }
            if ($parent && $this->signature($parent->lines) === $this->signature($lines)) {
                return back()->withErrors(['cart' => 'Nothing has changed. Change an item, quantity or design to get a new price, or the price stays the same.']);
            }
        }

        $rows = $lines->map(fn ($l) => [$l->item_id, $l->quantity, $l->design_file_id])->all();

        $newRequest = RequestFactory::create($user, $rows, $parent, 'revised');

        // Empty the cart and clear the revision marker.
        DB::transaction(function () use ($user, $profile) {
            CartItem::where('user_id', $user->id)->delete();
            $profile?->update(['revising_request_id' => null]);
        });

        Audit::log('request.submitted', $newRequest);

        return redirect()->route('customer.quotes.show', $newRequest)->with('status', 'Your quote request has been sent.');
    }

    // Abandon a re-request: empty the cart copy and clear the revision marker.
    public function cancelRevision(Request $request)
    {
        $user = $request->user();
        $revisingId = $user->customerProfile?->revising_request_id;

        CartItem::where('user_id', $user->id)->delete();
        $user->customerProfile?->update(['revising_request_id' => null]);

        return $revisingId
            ? redirect()->route('customer.quotes.show', $revisingId)->with('status', 'Re-request cancelled. Your original quote is unchanged.')
            : redirect()->route('customer.cart');
    }

    // Fingerprint of a set of lines (item, quantity, design) used to detect changes.
    private function signature($rows): array
    {
        return collect($rows)
            ->map(fn ($r) => $r->item_id.'|'.$r->quantity.'|'.($r->design_file_id ?? 0))
            ->sort()
            ->values()
            ->all();
    }
}
