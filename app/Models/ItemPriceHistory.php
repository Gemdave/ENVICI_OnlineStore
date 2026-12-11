<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPriceHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['item_id', 'old_cents', 'new_cents', 'changed_by'];

    // The admin who changed the price.
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
