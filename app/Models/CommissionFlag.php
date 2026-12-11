<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionFlag extends Model
{
    protected $fillable = ['quote_id', 'employee_id', 'reason', 'commission_bp', 'threshold_bp', 'reviewed', 'reviewed_by', 'reviewed_at'];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['reviewed' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    // The flagged quote.
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    // The employee who sent it.
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }
}
