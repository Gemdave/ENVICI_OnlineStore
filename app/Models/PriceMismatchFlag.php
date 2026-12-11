<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceMismatchFlag extends Model
{
    protected $fillable = [
        'item_id', 'quote_request_id', 'quote_id', 'employee_id', 'catalogue_price_cents',
        'supplier_price_cents', 'note', 'resolved', 'resolved_by', 'resolved_at',
    ];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['resolved' => 'boolean', 'resolved_at' => 'datetime'];
    }

    // The item whose site price looks wrong.
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // The employee who raised the flag.
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    // The request the employee was quoting.
    public function request(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class, 'quote_request_id');
    }
}
