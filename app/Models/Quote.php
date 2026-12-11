<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quote extends Model
{
    protected $fillable = [
        'quote_request_id', 'employee_id', 'status', 'commission_bp', 'admin_fee_bp', 'vat_bp',
        'valid_until', 'subtotal_cents', 'admin_fee_cents', 'vat_cents', 'total_cents', 'sent_at', 'decided_at',
    ];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['valid_until' => 'datetime', 'sent_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    // Once sent, a quote's prices can never change; only its status may.
    protected static function booted(): void
    {
        static::updating(function (Quote $quote) {
            $locked = [
                'quote_request_id', 'employee_id', 'commission_bp', 'admin_fee_bp', 'vat_bp',
                'valid_until', 'subtotal_cents', 'admin_fee_cents', 'vat_cents', 'total_cents', 'sent_at',
            ];
            foreach ($locked as $field) {
                if ($quote->isDirty($field)) {
                    throw new \LogicException("A sent quote cannot be edited ({$field}). Create a new quote instead.");
                }
            }
        });
    }

    // Quote number shown to people, e.g. Q-000012.
    protected function reference(): Attribute
    {
        return Attribute::get(fn () => 'Q-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    // The request this quote answers.
    public function request(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class, 'quote_request_id');
    }

    // The employee who sent the quote.
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    // The priced lines.
    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class);
    }

    // The order created when the customer accepted.
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    // Flags raised about this quote (abnormal commission, overrides).
    public function flags(): HasMany
    {
        return $this->hasMany(CommissionFlag::class);
    }
}
