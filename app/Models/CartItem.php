<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'item_id', 'quantity', 'design_file_id'];

    // The catalogue item in this cart line.
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // The print design attached to this line, if any.
    public function designFile(): BelongsTo
    {
        return $this->belongsTo(DesignFile::class);
    }
}
