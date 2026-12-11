@extends('layouts.app')
@section('title', 'Manage customer')
@section('content')
<p><a href="{{ route('admin.customers') }}">Back to customers</a></p>
<h1>{{ $customer->name }}</h1>
<p class="muted">{{ $customer->email }}</p>

<form method="post" action="{{ route('admin.customers.update', $customer) }}" class="card stack" style="max-width:32rem">
  @csrf
  @method('PUT')
  <label>Allocated employee <span class="hint">Unallocated customers can be quoted by any employee.</span>
    <select name="allocated_employee_id">
      <option value="">Unallocated</option>
      @foreach ($employees as $e)
        <option value="{{ $e->id }}" @selected((int) old('allocated_employee_id', $customer->customerProfile?->allocated_employee_id) === $e->id)>{{ $e->name }}</option>
      @endforeach
    </select>
  </label>
  <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old() ? old('is_active') : $customer->is_active)> Account is active</label>
  <div class="actions"><button class="btn primary">Save changes</button></div>
</form>

<h2>Recent requests</h2>
@if ($requests->isEmpty())
  <p class="muted">No requests yet.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Request</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($requests as $r)
          <tr>
            <td>#{{ $r->id }}</td>
            <td>{{ $r->submitted_at?->format('j M Y, H:i') }}</td>
            <td>@include('partials.badge', ['status' => $r->displayStatus()])</td>
            <td><a href="{{ route('admin.requests.show', $r) }}">Open</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
@endsection
