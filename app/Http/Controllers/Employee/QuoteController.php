<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use Illuminate\Http\Request;

class QuoteController extends Controller
{
    // List the quotes I have sent.
    public function index(Request $request)
    {
        $quotes = Quote::with(['request.customer', 'order'])
            ->where('employee_id', $request->user()->id)
            ->latest('id')
            ->paginate(20);

        return view('employee.quotes.index', compact('quotes'));
    }

    // Show one of my quotes with its internal pricing breakdown.
    public function show(Quote $quote)
    {
        abort_unless($this->mine($quote->employee_id), 404);
        $quote->load(['lines', 'request.customer', 'order', 'flags']);

        return view('employee.quotes.show', compact('quote'));
    }
}
