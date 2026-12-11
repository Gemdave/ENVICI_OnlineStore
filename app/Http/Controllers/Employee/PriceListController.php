<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;

class PriceListController extends Controller
{
    // Show the current site prices for items visible to employees.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $items = Item::visibleToEmployees()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->get();

        return view('employee.pricelist', compact('items', 'q'));
    }
}
