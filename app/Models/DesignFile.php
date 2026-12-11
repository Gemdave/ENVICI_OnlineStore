<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DesignFile extends Model
{
    protected $fillable = ['user_id', 'path', 'original_name', 'mime', 'size_bytes'];

    // True when the browser can show the file as a picture.
    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
