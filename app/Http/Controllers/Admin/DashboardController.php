<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionFlag;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\PriceMismatchFlag;
use App\Models\Quote;
use App\Models\QuoteRequest;

class DashboardController extends Controller
{
    // Show headline counts and the newest unreviewed flags.
    public function index()
    {
        return view('admin.dashboard', [
            'openRequests' => QuoteRequest::where('status', 'requested')->count(),
            'awaitingCustomer' => Quote::where('status', 'sent')->count(),
            'proofs' => PaymentProof::where('status', 'pending')->count(),
            'ready' => Order::where('status', 'payment_confirmed')->count(),
            'commissionFlags' => CommissionFlag::where('reviewed', false)->count(),
            'mismatchFlags' => PriceMismatchFlag::where('resolved', false)->count(),
            'latestFlags' => CommissionFlag::with(['employee', 'quote'])->where('reviewed', false)->latest('id')->limit(5)->get(),
        ]);
    }
}
