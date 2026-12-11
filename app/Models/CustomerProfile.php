<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerProfile extends Model
{
    protected $fillable = ['user_id', 'allocated_employee_id', 'phone', 'revising_request_id'];

    // The customer this profile belongs to.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // The employee this customer is allocated to (null when unallocated).
    public function allocatedEmployee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_employee_id');
    }
}
