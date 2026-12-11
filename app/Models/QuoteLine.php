<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteLine extends Model
{
    protected $fillable = [
        'quote_id', 'item_id', 'item_name', 'item_description', 'quantity', 'base_unit_cents',
        'commission_bp_applied', 'unit_price_cents', 'line_total_cents', 'is_overridden',
        'override_reason', 'design_file_id',
    ];

    // Internal pricing details are kept out of any serialised output.
    protected $hidden = ['base_unit_cents', 'commission_bp_applied'];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['is_overridden' => 'boolean'];
    }

    // Quote lines are a permanent record and can never be updated.
    protected static function booted(): void
    {
        static::updating(function () {
            throw new \LogicException('Quote lines cannot be edited after they are created.');
        });
    }

    // The quote this line belongs to.
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    // The print design attached to this line, if any.
    public function designFile(): BelongsTo
    {
        return $this->belongsTo(DesignFile::class);
    }
}
