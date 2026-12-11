@extends('layouts.app')
@section('title', 'Staff')
@section('content')
<h1>Staff</h1>
<p><a class="btn primary" href="{{ route('admin.staff.create') }}">Add staff member</a></p>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Type</th><th class="num">Fixed commission</th><th class="num">Admin fee</th><th>Status</th><th></th></tr></thead>
    <tbody>
      @foreach ($staff as $s)
        <tr>
          <td>{{ $s->name }}</td>
          <td>{{ $s->email }}</td>
          <td>{{ ucfirst($s->role) }}</td>
          <td>{{ $s->employeeProfile ? ($s->employeeProfile->isCommission() ? 'Commission' : 'Non-commission') : '' }}</td>
          <td class="num">{{ $s->employeeProfile && ! $s->employeeProfile->isCommission() ? \App\Support\Money::bpFmt((int) $s->employeeProfile->fixed_commission_bp) : '' }}</td>
          <td class="num">{{ $s->employeeProfile ? \App\Support\Money::bpFmt((int) $s->employeeProfile->admin_fee_bp) : '' }}</td>
          <td>{!! $s->is_active ? '<span class="badge ok">Active</span>' : '<span class="badge muted">Inactive</span>' !!}</td>
          <td><a href="{{ route('admin.staff.edit', $s) }}">Edit</a></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection
