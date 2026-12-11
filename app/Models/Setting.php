<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['name', 'value'];

    // Values used until an admin saves a setting.
    public const DEFAULTS = [
        'company_name' => 'ENVICI',
        'vat_bp' => '1500',
        'flag_threshold_bp' => '5000',
        'quote_default_days' => '7',
        'lock_minutes' => '60',
        'allowed_upload_types' => 'png',
        'upload_max_kb' => '10240',
        'bank_name' => 'Demo Bank (placeholder)',
        'bank_account_name' => 'ENVICI (Pty) Ltd',
        'bank_account_number' => '0000000000',
        'bank_branch_code' => '000000',
        'bank_account_type' => 'Business cheque',
    ];

    // Read a setting, falling back to its default.
    public static function get(string $name, ?string $default = null): ?string
    {
        $row = static::where('name', $name)->first();

        return $row?->value ?? ($default ?? (self::DEFAULTS[$name] ?? null));
    }

    // Read a setting as a whole number.
    public static function int(string $name): int
    {
        return (int) static::get($name);
    }

    // Create or update a setting.
    public static function set(string $name, string $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
