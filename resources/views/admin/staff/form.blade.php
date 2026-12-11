@extends('layouts.app')
@section('title', $staff->exists ? 'Edit staff member' : 'Add staff member')
@section('content')
<p><a href="{{ route('admin.staff') }}">Back to staff</a></p>
<h1>{{ $staff->exists ? 'Edit '.$staff->name : 'Add a staff member' }}</h1>

<form method="post" action="{{ $staff->exists ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" class="card stack" style="max-width:36rem">
  @csrf
  @if ($staff->exists) @method('PUT') @endif
  <label>Full name <input type="text" name="name" value="{{ old('name', $staff->name) }}" required></label>
  <label>Email address <input type="email" name="email" value="{{ old('email', $staff->email) }}" required></label>
  <label>{{ $staff->exists ? 'New password' : 'Password' }} <span class="hint">{{ $staff->exists ? 'Leave blank to keep the current password.' : 'At least 8 characters.' }}</span>
    <input type="password" name="password" autocomplete="new-password" {{ $staff->exists ? '' : 'required' }}>
  </label>

  @if ($staff->exists)
    <p><strong>Role:</strong> {{ ucfirst($staff->role) }}</p>
  @else
    <label>Role
      <select name="role">
        <option value="employee" @selected(old('role', $staff->role) === 'employee')>Employee</option>
        <option value="admin" @selected(old('role', $staff->role) === 'admin')>Admin</option>
      </select>
    </label>
  @endif

  {{-- Pricing settings apply to employees only --}}
  @if (! $staff->exists || $staff->role === 'employee')
    <h3>Employee pricing</h3>
    <label>Employee type
      <select name="employee_type">
        <option value="commission" @selected(old('employee_type', $profile->employee_type) === 'commission')>Commission (types their own commission on each quote)</option>
        <option value="non_commission" @selected(old('employee_type', $profile->employee_type) === 'non_commission')>Non-commission (fixed rate applied automatically)</option>
      </select>
    </label>
    <label>Fixed commission (%) <span class="hint">Used for non-commission employees only.</span>
      <input type="number" step="0.01" min="0" name="fixed_commission_pct" value="{{ old('fixed_commission_pct', ($profile->fixed_commission_bp ?? 0) / 100) }}">
    </label>
    <label>Admin fee (%) <span class="hint">Charged on the quote subtotal (excl. VAT).</span>
      <input type="number" step="0.01" min="0" max="100" name="admin_fee_pct" value="{{ old('admin_fee_pct', ($profile->admin_fee_bp ?? 0) / 100) }}">
    </label>
  @endif

  @if ($staff->exists)
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old() ? old('is_active') : $staff->is_active)> Account is active</label>
  @endif
  <div class="actions"><button class="btn primary">{{ $staff->exists ? 'Save changes' : 'Add staff member' }}</button></div>
</form>
@endsection
