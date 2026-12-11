<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteRequestLine extends Model
{
    protected $fillable = ['quote_request_id', 'item_id', 'item_name', 'item_description', 'quantity', 'design_file_id'];

    // The request this line belongs to.
    public function request(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class, 'quote_request_id');
    }

    // The live catalogue item (may since have been hidden).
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
