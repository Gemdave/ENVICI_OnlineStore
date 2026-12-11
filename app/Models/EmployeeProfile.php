<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeProfile extends Model
{
    protected $fillable = ['user_id', 'employee_type', 'fixed_commission_bp', 'admin_fee_bp'];

    // The user this profile belongs to.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Commission employees type their own commission; others use the fixed rate.
    public function isCommission(): bool
    {
        return $this->employee_type === 'commission';
    }
}
