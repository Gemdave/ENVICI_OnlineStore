<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['to_address', 'subject'];
}
