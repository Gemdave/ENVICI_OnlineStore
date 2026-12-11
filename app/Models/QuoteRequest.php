<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuoteRequest extends Model
{
    protected $fillable = [
        'customer_id', 'parent_request_id', 'status', 'locked_by', 'locked_at',
        'submitted_at', 'unavailable_note', 'close_reason',
    ];

    // Why a closed request was closed, in customer-friendly words.
    public const CLOSE_LABELS = [
        'revised' => 'Replaced by a new request',
        'substituted' => 'Replaced by an updated request',
        'cancelled' => 'Cancelled',
    ];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['locked_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    // The customer who made the request.
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // The earlier request this one replaces.
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_request_id');
    }

    // The items requested.
    public function lines(): HasMany
    {
        return $this->hasMany(QuoteRequestLine::class);
    }

    // Quotes sent in reply to this request.
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    // The employee currently quoting this request.
    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    // True while an employee holds a lock that has not gone stale.
    public function hasActiveLock(): bool
    {
        return $this->locked_by
            && $this->locked_at
            && $this->locked_at->gt(now()->subMinutes(Setting::int('lock_minutes')));
    }

    // True when the given user holds the active lock.
    public function isLockedBy(User $user): bool
    {
        return $this->hasActiveLock() && (int) $this->locked_by === (int) $user->id;
    }

    // The employee this request's customer is allocated to, or null.
    public function allocatedEmployeeId(): ?int
    {
        $id = $this->customer?->customerProfile?->allocated_employee_id;

        return $id ? (int) $id : null;
    }

    // Lines whose item has been hidden from customers (needs a substitute).
    public function unavailableLines()
    {
        return $this->lines->filter(fn ($line) => $line->item && $line->item->hidden_from_customers);
    }

    // The most recent quote sent for this request.
    public function latestQuote(): ?Quote
    {
        return $this->quotes->sortByDesc('id')->first();
    }

    // Label and colour class shown on status badges.
    public function displayStatus(): array
    {
        switch ($this->status) {
            case 'requested':
                return $this->hasActiveLock() ? ['Being quoted', 'info'] : ['Awaiting quote', 'info'];
            case 'action_needed':
                return ['Action needed: item unavailable', 'warn'];
            case 'closed':
                return [self::CLOSE_LABELS[$this->close_reason] ?? 'Closed', 'muted'];
        }

        $quote = $this->latestQuote();
        if (! $quote) {
            return ['Quoted', 'info'];
        }

        if ($quote->status === 'accepted') {
            $order = $quote->order;

            return $order
                ? [Order::STATUS_LABELS[$order->status], $order->status === 'ordered' ? 'ok' : 'info']
                : ['Accepted', 'ok'];
        }

        return match ($quote->status) {
            'sent' => ['Quote ready', 'ok'],
            'declined' => ['Declined', 'muted'],
            'expired' => ['Quote expired', 'warn'],
            default => ['Quoted', 'info'],
        };
    }
}
