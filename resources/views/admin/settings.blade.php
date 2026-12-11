@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<h1>Settings</h1>
<form method="post" action="{{ route('admin.settings.update') }}" class="stack" style="max-width:40rem">
  @csrf
  @method('PUT')

  <div class="card stack">
    <h2 style="margin:0">Business</h2>
    <label>Company name <input type="text" name="company_name" value="{{ old('company_name', $values['company_name']) }}" required></label>
    <label>VAT rate (%) <input type="number" step="0.01" min="0" max="100" name="vat_pct" value="{{ old('vat_pct', $values['vat_pct']) }}" required></label>
  </div>

  <div class="card stack">
    <h2 style="margin:0">Quotes</h2>
    <label>Default quote validity (days) <input type="number" min="1" max="90" name="quote_default_days" value="{{ old('quote_default_days', $values['quote_default_days']) }}" required></label>
    <label>Commission flag threshold (%) <span class="hint">Commission employees who enter a higher rate are flagged on the admin dashboard. Quotes are never blocked.</span>
      <input type="number" step="0.01" min="0" name="flag_threshold_pct" value="{{ old('flag_threshold_pct', $values['flag_threshold_pct']) }}" required>
    </label>
    <label>Quote lock timeout (minutes) <span class="hint">How long an employee can hold a request before others may take it over.</span>
      <input type="number" min="5" max="1440" name="lock_minutes" value="{{ old('lock_minutes', $values['lock_minutes']) }}" required>
    </label>
  </div>

  <div class="card stack">
    <h2 style="margin:0">Design uploads</h2>
    <fieldset>
      <legend><strong>Accepted file types</strong></legend>
      @foreach ($supported as $type)
        <label class="check"><input type="checkbox" name="upload_types[]" value="{{ $type }}" @checked(in_array($type, (array) old('upload_types', $enabled), true))> {{ strtoupper($type) }}@if ($type === 'pptx') <span class="hint">(slides have no preview; staff download and check the file)</span>@endif</label>
      @endforeach
    </fieldset>
    <label>Maximum file size (MB) <input type="number" step="0.1" min="0.1" max="100" name="upload_max_mb" value="{{ old('upload_max_mb', $values['upload_max_mb']) }}" required></label>
  </div>

  <div class="card stack">
    <h2 style="margin:0">EFT bank details</h2>
    <label>Bank <input type="text" name="bank_name" value="{{ old('bank_name', $values['bank_name']) }}" required></label>
    <label>Account name <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $values['bank_account_name']) }}" required></label>
    <label>Account number <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $values['bank_account_number']) }}" required></label>
    <label>Branch code <input type="text" name="bank_branch_code" value="{{ old('bank_branch_code', $values['bank_branch_code']) }}" required></label>
    <label>Account type <input type="text" name="bank_account_type" value="{{ old('bank_account_type', $values['bank_account_type']) }}" required></label>
  </div>

  <div class="actions"><button class="btn primary">Save settings</button></div>
</form>
@endsection
