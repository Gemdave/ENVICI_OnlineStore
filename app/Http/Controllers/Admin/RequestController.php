<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use App\Support\Audit;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    // Read-only list of every quote request, filterable by status.
    public function index(Request $request)
    {
        $status = (string) $request->query('status', '');

        $requests = QuoteRequest::with(['customer', 'lines', 'quotes.order'])
            ->when(in_array($status, ['requested', 'action_needed', 'quoted', 'closed'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.requests.index', compact('requests', 'status'));
    }

    // Show one request with its quotes, order and the chain of requests it replaced or was replaced by.
    public function show(QuoteRequest $quoteRequest)
    {
        $quoteRequest->load(['customer.customerProfile.allocatedEmployee', 'lines.designFile', 'quotes.lines', 'quotes.employee', 'quotes.order.proofs', 'lockedBy', 'parent']);

        return view('admin.requests.show', [
            'req' => $quoteRequest,
            'children' => QuoteRequest::where('parent_request_id', $quoteRequest->id)->get(),
        ]);
    }

    // Release another employee's lock on a request.
    public function release(QuoteRequest $quoteRequest)
    {
        $quoteRequest->update(['locked_by' => null, 'locked_at' => null]);
        Audit::log('request.lock_released', $quoteRequest);

        return back()->with('status', 'Lock released.');
    }
}
