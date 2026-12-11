<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\CommissionFlag;
use App\Models\PriceMismatchFlag;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use App\Support\PricingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequestController extends Controller
{
    // List open requests in two groups: customers allocated to me, and unallocated customers.
    public function index(Request $request)
    {
        $user = $request->user();
        $open = fn () => QuoteRequest::with(['customer', 'lines', 'lockedBy'])->where('status', 'requested')->orderBy('submitted_at');

        $allocated = $open()->whereHas('customer.customerProfile', fn ($q) => $q->where('allocated_employee_id', $user->id))->get();
        $unallocated = $open()->whereHas('customer.customerProfile', fn ($q) => $q->whereNull('allocated_employee_id'))->get();
        $tab = $request->query('tab') === 'unallocated' ? 'unallocated' : 'allocated';

        return view('employee.requests.index', compact('allocated', 'unallocated', 'tab'));
    }

    // Show a request: read-only until I start quoting, then the quote builder.
    public function show(Request $request, QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        abort_unless($user->employeeProfile, 403, 'Your employee profile is not set up. Ask an admin.');
        $quoteRequest->load(['customer.customerProfile', 'lines.item.substitutes', 'lines.designFile', 'lockedBy', 'parent']);
        abort_unless($this->canAccess($user, $quoteRequest), 403);

        $unavailable = $quoteRequest->unavailableLines();
        $names = $unavailable->map(fn ($line) => $line->item_name)->implode(', ');
        $apology = "Hi {$quoteRequest->customer->name},\n\nWe are sorry, but {$names} is no longer available. "
            ."Please open your request and choose one of the suggested substitute items (or remove the item) and we will send you a new quote as soon as possible.\n\nKind regards,\n{$user->name}";

        return view('employee.requests.show', [
            'req' => $quoteRequest,
            'profile' => $user->employeeProfile,
            'holdsLock' => $quoteRequest->status === 'requested' && $quoteRequest->isLockedBy($user),
            'lockedByOther' => $quoteRequest->hasActiveLock() && ! $quoteRequest->isLockedBy($user),
            'hasUnavailable' => $unavailable->isNotEmpty(),
            'apology' => $apology,
            'defaultDays' => Setting::int('quote_default_days'),
            'vatBp' => Setting::int('vat_bp'),
        ]);
    }

    // Take the temporary lock so only I can quote this request (the customer is not claimed).
    public function start(Request $request, QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $quoteRequest->load('customer.customerProfile');
        abort_unless($this->canAccess($user, $quoteRequest), 403);

        // One atomic update: succeeds only when the request is free, mine, or the lock has gone stale.
        $cutoff = now()->subMinutes(Setting::int('lock_minutes'));
        $locked = QuoteRequest::where('id', $quoteRequest->id)
            ->where('status', 'requested')
            ->where(function ($q) use ($user, $cutoff) {
                $q->whereNull('locked_by')->orWhere('locked_by', $user->id)->orWhere('locked_at', '<', $cutoff);
            })
            ->update(['locked_by' => $user->id, 'locked_at' => now()]);

        if (! $locked) {
            return redirect()->route('employee.requests.show', $quoteRequest)
                ->withErrors(['request' => 'Someone else is already quoting this request.']);
        }

        return redirect()->route('employee.requests.show', $quoteRequest);
    }

    // Give up my lock without sending anything.
    public function release(Request $request, QuoteRequest $quoteRequest)
    {
        if ($quoteRequest->isLockedBy($request->user())) {
            $quoteRequest->update(['locked_by' => null, 'locked_at' => null]);
        }

        return redirect()->route('employee.requests');
    }

    // Price the request and send the quote to the customer.
    public function quote(Request $request, QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $profile = $user->employeeProfile;
        abort_unless($profile, 403, 'Your employee profile is not set up. Ask an admin.');

        $quoteRequest->load(['customer.customerProfile', 'lines.item']);
        abort_unless($this->canAccess($user, $quoteRequest), 403);

        if ($quoteRequest->status !== 'requested' || ! $quoteRequest->isLockedBy($user)) {
            return redirect()->route('employee.requests.show', $quoteRequest)->withErrors(['quote' => 'Start quoting this request first.']);
        }
        if ($quoteRequest->unavailableLines()->isNotEmpty()) {
            return back()->withErrors(['quote' => 'Some items are no longer available. Ask the customer to choose substitutes instead.']);
        }

        $request->validate([
            'commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:90'],
            'lines' => ['required', 'array'],
            'lines.*.override' => ['nullable', 'numeric', 'min:0'],
            'lines.*.override_reason' => ['nullable', 'string', 'max:255'],
            'lines.*.supplier_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.mismatch_note' => ['nullable', 'string', 'max:500'],
        ]);

        // Commission employees type their own percentage; others always use their fixed rate.
        $commissionBp = $profile->isCommission()
            ? Money::pctToBp($request->input('commission_pct', 0))
            : (int) $profile->fixed_commission_bp;

        // Build the pricing input from the current site prices (never from the browser).
        $input = [];
        foreach ($quoteRequest->lines as $line) {
            $override = $request->input("lines.{$line->id}.override");
            $input[$line->id] = [
                'base' => (int) $line->item->base_price_cents,
                'qty' => (int) $line->quantity,
                'override' => ($override === null || $override === '') ? null : Money::toCents($override),
            ];
        }

        $adminFeeBp = (int) $profile->admin_fee_bp;
        $vatBp = Setting::int('vat_bp');
        $calc = PricingCalculator::calculate($input, $commissionBp, $adminFeeBp, $vatBp);
        $threshold = Setting::int('flag_threshold_bp');

        $quote = DB::transaction(function () use ($request, $user, $profile, $quoteRequest, $calc, $commissionBp, $adminFeeBp, $vatBp, $threshold) {
            // The quote itself: sent immediately and never edited afterwards.
            $quote = Quote::create([
                'quote_request_id' => $quoteRequest->id,
                'employee_id' => $user->id,
                'status' => 'sent',
                'commission_bp' => $commissionBp,
                'admin_fee_bp' => $adminFeeBp,
                'vat_bp' => $vatBp,
                'valid_until' => now()->addDays((int) $request->input('valid_days')),
                'subtotal_cents' => $calc['subtotal'],
                'admin_fee_cents' => $calc['admin_fee'],
                'vat_cents' => $calc['vat'],
                'total_cents' => $calc['total'],
                'sent_at' => now(),
            ]);

            $anyOverride = false;
            foreach ($quoteRequest->lines as $line) {
                $priced = $calc['lines'][$line->id];
                $anyOverride = $anyOverride || $priced['overridden'];

                QuoteLine::create([
                    'quote_id' => $quote->id,
                    'item_id' => $line->item_id,
                    'item_name' => $line->item_name,
                    'item_description' => $line->item_description,
                    'quantity' => $line->quantity,
                    'base_unit_cents' => $line->item->base_price_cents,
                    'commission_bp_applied' => $priced['overridden'] ? 0 : $commissionBp,
                    'unit_price_cents' => $priced['unit'],
                    'line_total_cents' => $priced['total'],
                    'is_overridden' => $priced['overridden'],
                    'override_reason' => $request->input("lines.{$line->id}.override_reason"),
                    'design_file_id' => $line->design_file_id,
                ]);

                // A supplier price mismatch is only noted for the admin; it never blocks the quote.
                $supplier = $request->input("lines.{$line->id}.supplier_price");
                $note = $request->input("lines.{$line->id}.mismatch_note");
                if (($supplier !== null && $supplier !== '') || ($note !== null && $note !== '')) {
                    PriceMismatchFlag::create([
                        'item_id' => $line->item_id,
                        'quote_request_id' => $quoteRequest->id,
                        'quote_id' => $quote->id,
                        'employee_id' => $user->id,
                        'catalogue_price_cents' => $line->item->base_price_cents,
                        'supplier_price_cents' => ($supplier === null || $supplier === '') ? null : Money::toCents($supplier),
                        'note' => $note,
                    ]);
                }
            }

            // Flag abnormal commission and any price overrides for the admin dashboard.
            if ($profile->isCommission() && $commissionBp > $threshold) {
                CommissionFlag::create([
                    'quote_id' => $quote->id, 'employee_id' => $user->id, 'reason' => 'commission',
                    'commission_bp' => $commissionBp, 'threshold_bp' => $threshold,
                ]);
            }
            if ($anyOverride) {
                CommissionFlag::create([
                    'quote_id' => $quote->id, 'employee_id' => $user->id, 'reason' => 'override',
                    'commission_bp' => $commissionBp, 'threshold_bp' => $threshold,
                ]);
            }

            // The request is answered and the lock released.
            $quoteRequest->update(['status' => 'quoted', 'locked_by' => null, 'locked_at' => null]);

            return $quote;
        });

        Audit::log('quote.sent', $quote, ['total_cents' => $quote->total_cents, 'commission_bp' => $commissionBp]);

        Notifier::send(
            $quoteRequest->customer,
            'Your quote is ready ('.$quote->reference.')',
            ['Your quote total is '.Money::fmt($quote->total_cents).'.', 'It is valid until '.$quote->valid_until->format('j F Y, H:i').'.'],
            'View your quote',
            route('customer.quotes.show', $quoteRequest)
        );

        return redirect()->route('employee.quotes.show', $quote)->with('status', 'Quote sent to '.$quoteRequest->customer->name.'.');
    }

    // Send the request back to the customer because an item has been removed from the site.
    public function unavailable(Request $request, QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $quoteRequest->load(['customer.customerProfile', 'lines.item']);
        abort_unless($this->canAccess($user, $quoteRequest), 403);

        if ($quoteRequest->status !== 'requested' || ! $quoteRequest->isLockedBy($user)) {
            return redirect()->route('employee.requests.show', $quoteRequest)->withErrors(['request' => 'Start quoting this request first.']);
        }
        if ($quoteRequest->unavailableLines()->isEmpty()) {
            return back()->withErrors(['message' => 'All items on this request are still available.']);
        }

        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        $quoteRequest->update([
            'status' => 'action_needed',
            'unavailable_note' => $data['message'],
            'locked_by' => null,
            'locked_at' => null,
        ]);
        Audit::log('request.sent_back', $quoteRequest);

        Notifier::send(
            $quoteRequest->customer,
            'Action needed on your quote request #'.$quoteRequest->id,
            explode("\n", $data['message']),
            'Choose a substitute',
            route('customer.quotes.show', $quoteRequest)
        );

        return redirect()->route('employee.requests')->with('status', 'The customer has been asked to choose a substitute.');
    }

    // Employees see their own allocated customers and all unallocated ones.
    private function canAccess(User $user, QuoteRequest $request): bool
    {
        $allocated = $request->allocatedEmployeeId();

        return $allocated === null || $allocated === (int) $user->id;
    }
}
