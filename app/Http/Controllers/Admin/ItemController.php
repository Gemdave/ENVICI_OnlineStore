<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemPriceHistory;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    // List all items (including hidden ones) with a simple search.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $items = Item::when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.items.index', compact('items', 'q'));
    }

    // Show the empty item form.
    public function create()
    {
        return view('admin.items.form', [
            'item' => new Item(['hidden_from_customers' => false, 'hidden_from_employees' => false]),
            'others' => Item::orderBy('name')->get(),
            'chosen' => [],
        ]);
    }

    // Add a new item to the site.
    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $item = Item::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'base_price_cents' => Money::toCents($data['price']),
            'hidden_from_customers' => $request->boolean('hidden_from_customers'),
            'hidden_from_employees' => $request->boolean('hidden_from_employees'),
        ]);
        $item->substitutes()->sync($this->substituteIds($data, $item));
        Audit::log('item.created', $item);

        return redirect()->route('admin.items.edit', $item)->with('status', 'Item added.');
    }

    // Show the edit form with substitutes and price history.
    public function edit(Item $item)
    {
        return view('admin.items.form', [
            'item' => $item->load('priceHistory.changer'),
            'others' => Item::where('id', '!=', $item->id)->orderBy('name')->get(),
            'chosen' => $item->substitutes()->pluck('items.id')->all(),
        ]);
    }

    // Save changes: details, price (logged), visibility ("remove" is only a hide) and substitutes.
    public function update(Request $request, Item $item)
    {
        $data = $request->validate($this->rules());
        $newPrice = Money::toCents($data['price']);

        // Keep a record of every price change.
        if ($newPrice !== (int) $item->base_price_cents) {
            ItemPriceHistory::create([
                'item_id' => $item->id,
                'old_cents' => $item->base_price_cents,
                'new_cents' => $newPrice,
                'changed_by' => $request->user()->id,
            ]);
        }

        $item->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'base_price_cents' => $newPrice,
            'hidden_from_customers' => $request->boolean('hidden_from_customers'),
            'hidden_from_employees' => $request->boolean('hidden_from_employees'),
        ]);
        $item->substitutes()->sync($this->substituteIds($data, $item));
        Audit::log('item.updated', $item);

        return redirect()->route('admin.items.edit', $item)->with('status', 'Item saved.');
    }

    // Validation rules shared by create and update.
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'substitutes' => ['nullable', 'array'],
            'substitutes.*' => ['integer', 'exists:items,id'],
        ];
    }

    // The chosen substitutes, never including the item itself.
    private function substituteIds(array $data, Item $item): array
    {
        return array_values(array_diff(array_map('intval', $data['substitutes'] ?? []), [$item->id]));
    }
}
