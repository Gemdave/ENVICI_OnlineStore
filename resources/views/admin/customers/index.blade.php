@extends('layouts.app')
@section('title', 'Customers')
@section('content')
<h1>Customers</h1>
<form method="get" class="row" style="margin-bottom:1rem">
  <label style="flex:1;max-width:24rem">Search by name or email <input type="search" name="q" value="{{ $q }}"></label>
  <button class="btn">Search</button>
</form>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Name</th><th>Email</th><th>Allocated to</th><th>Status</th><th></th></tr></thead>
    <tbody>
      @forelse ($customers as $c)
        <tr>
          <td>{{ $c->name }}</td>
          <td>{{ $c->email }}</td>
          <td>{{ $c->customerProfile?->allocatedEmployee?->name ?? 'Unallocated' }}</td>
          <td>{!! $c->is_active ? '<span class="badge ok">Active</span>' : '<span class="badge muted">Inactive</span>' !!}</td>
          <td><a href="{{ route('admin.customers.edit', $c) }}">Manage</a></td>
        </tr>
      @empty
        <tr><td colspan="5">No customers found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $customers->links() }}
@endsection
