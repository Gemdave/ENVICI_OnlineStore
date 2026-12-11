<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProof extends Model
{
    protected $fillable = ['order_id', 'path', 'original_name', 'mime', 'status', 'reject_reason', 'verified_by', 'verified_at'];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    // The order this proof is for.
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // The staff member who confirmed or rejected it.
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
