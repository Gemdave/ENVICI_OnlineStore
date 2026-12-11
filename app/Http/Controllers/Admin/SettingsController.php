<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\DesignUploader;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    // Show the settings form.
    public function edit()
    {
        return view('admin.settings', [
            'values' => [
                'company_name' => Setting::get('company_name'),
                'vat_pct' => Setting::int('vat_bp') / 100,
                'flag_threshold_pct' => Setting::int('flag_threshold_bp') / 100,
                'quote_default_days' => Setting::int('quote_default_days'),
                'lock_minutes' => Setting::int('lock_minutes'),
                'upload_max_mb' => round(Setting::int('upload_max_kb') / 1024, 1),
                'bank_name' => Setting::get('bank_name'),
                'bank_account_name' => Setting::get('bank_account_name'),
                'bank_account_number' => Setting::get('bank_account_number'),
                'bank_branch_code' => Setting::get('bank_branch_code'),
                'bank_account_type' => Setting::get('bank_account_type'),
            ],
            'supported' => array_keys(DesignUploader::SUPPORTED),
            'enabled' => DesignUploader::allowedTypes(),
        ]);
    }

    // Validate and store the settings.
    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:80'],
            'vat_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'flag_threshold_pct' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'quote_default_days' => ['required', 'integer', 'min:1', 'max:90'],
            'lock_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'upload_max_mb' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'upload_types' => ['required', 'array', 'min:1'],
            'upload_types.*' => [Rule::in(array_keys(DesignUploader::SUPPORTED))],
            'bank_name' => ['required', 'string', 'max:120'],
            'bank_account_name' => ['required', 'string', 'max:120'],
            'bank_account_number' => ['required', 'string', 'max:60'],
            'bank_branch_code' => ['required', 'string', 'max:60'],
            'bank_account_type' => ['required', 'string', 'max:60'],
        ]);

        Setting::set('company_name', $data['company_name']);
        Setting::set('vat_bp', (string) Money::pctToBp($data['vat_pct']));
        Setting::set('flag_threshold_bp', (string) Money::pctToBp($data['flag_threshold_pct']));
        Setting::set('quote_default_days', (string) $data['quote_default_days']);
        Setting::set('lock_minutes', (string) $data['lock_minutes']);
        Setting::set('upload_max_kb', (string) (int) round($data['upload_max_mb'] * 1024));
        Setting::set('allowed_upload_types', implode(',', $data['upload_types']));
        foreach (['bank_name', 'bank_account_name', 'bank_account_number', 'bank_branch_code', 'bank_account_type'] as $key) {
            Setting::set($key, $data[$key]);
        }

        Audit::log('settings.updated');

        return back()->with('status', 'Settings saved.');
    }
}
