<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\DesignUploader;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    // List the items customers can order (no prices are ever shown here).
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $items = Item::visibleToCustomers()
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%");
            }))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('customer.catalogue.index', compact('items', 'q'));
    }

    // Show one item with its description and the add-to-cart form.
    public function show(Item $item)
    {
        abort_if($item->hidden_from_customers, 404);

        return view('customer.catalogue.show', ['item' => $item, 'types' => DesignUploader::allowedTypes()]);
    }
}
