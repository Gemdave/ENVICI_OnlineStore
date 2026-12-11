<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionFlag;
use App\Models\PriceMismatchFlag;
use App\Support\Audit;
use Illuminate\Http\Request;

class FlagController extends Controller
{
    // Show abnormal commission / override flags and supplier price mismatch notes.
    public function index()
    {
        $commission = CommissionFlag::with(['quote.request.customer', 'employee'])
            ->orderBy('reviewed')->latest('id')->paginate(15, ['*'], 'cpage');
        $mismatch = PriceMismatchFlag::with(['item', 'employee', 'request'])
            ->orderBy('resolved')->latest('id')->paginate(15, ['*'], 'mpage');

        return view('admin.flags', compact('commission', 'mismatch'));
    }

    // Mark a commission or override flag as reviewed.
    public function review(Request $request, CommissionFlag $flag)
    {
        $flag->update(['reviewed' => true, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        Audit::log('flag.reviewed', $flag);

        return back()->with('status', 'Flag marked as reviewed.');
    }

    // Mark a supplier price mismatch as resolved (after the site price was checked).
    public function resolve(Request $request, PriceMismatchFlag $flag)
    {
        $flag->update(['resolved' => true, 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);
        Audit::log('mismatch.resolved', $flag);

        return back()->with('status', 'Price mismatch marked as resolved.');
    }
}
