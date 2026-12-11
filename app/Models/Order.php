<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['quote_id', 'customer_id', 'status', 'placed_at', 'placed_by'];

    // Customer-friendly names for each order status.
    public const STATUS_LABELS = [
        'awaiting_payment' => 'Awaiting payment',
        'payment_submitted' => 'Payment submitted',
        'payment_confirmed' => 'Payment confirmed',
        'ordered' => 'Ordered',
    ];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['placed_at' => 'datetime'];
    }

    // Payment reference the customer must use on their EFT, e.g. ENV-000012.
    protected function reference(): Attribute
    {
        return Attribute::get(fn () => 'ENV-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    // Readable status text.
    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    // The accepted quote this order comes from.
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    // The customer who placed the order.
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // Proofs of payment uploaded for this order.
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest('id');
    }
}
