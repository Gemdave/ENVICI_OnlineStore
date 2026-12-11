<?php

namespace App\Providers;

use App\Models\MailLog;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\CommissionFlag;
use App\Models\PriceMismatchFlag;
use App\Models\QuoteRequest;
use App\Models\CartItem;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Nothing to register.
    public function register(): void
    {
    }

    // Pagination style, email logging and navigation badge counts.
    public function boot(): void
    {
        // Use the project's own pagination markup.
        Paginator::defaultView('pagination.simple');

        // Blade helpers: @money(cents) prints "R 1,234.56" and @pct(basisPoints) prints "15%".
        Blade::directive('money', fn ($expression) => "<?php echo e(\\App\\Support\\Money::fmt({$expression})); ?>");
        Blade::directive('pct', fn ($expression) => "<?php echo e(\\App\\Support\\Money::bpFmt({$expression})); ?>");

        // Log every email that leaves the system (recipient and subject).
        Event::listen(MessageSent::class, function (MessageSent $event) {
            try {
                $message = $event->sent->getOriginalMessage();
                foreach ($message->getTo() as $address) {
                    MailLog::create(['to_address' => $address->getAddress(), 'subject' => (string) $message->getSubject()]);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        });

        // Counts shown as badges in the sidebar, worked out per role.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $counts = [];

            if ($user && $user->role === 'customer') {
                $counts['cart'] = CartItem::where('user_id', $user->id)->count();
                $counts['action'] = QuoteRequest::where('customer_id', $user->id)->where('status', 'action_needed')->count();
            }

            if ($user && in_array($user->role, ['employee', 'admin'], true)) {
                $counts['proofs'] = PaymentProof::where('status', 'pending')->count();
                $counts['ready'] = Order::where('status', 'payment_confirmed')->count();
            }

            if ($user && $user->role === 'employee') {
                $open = QuoteRequest::where('status', 'requested');
                $counts['allocated'] = (clone $open)->whereHas('customer.customerProfile', fn ($q) => $q->where('allocated_employee_id', $user->id))->count();
                $counts['unallocated'] = (clone $open)->whereHas('customer.customerProfile', fn ($q) => $q->whereNull('allocated_employee_id'))->count();
            }

            if ($user && $user->role === 'admin') {
                $counts['flags'] = CommissionFlag::where('reviewed', false)->count() + PriceMismatchFlag::where('resolved', false)->count();
            }

            $view->with('navCounts', $counts);
        });
    }
}
