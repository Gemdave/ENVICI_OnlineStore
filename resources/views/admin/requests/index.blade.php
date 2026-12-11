@extends('layouts.app')
@section('title', 'All requests')
@section('content')
<h1>All requests</h1>
<div class="tabs">
  <a class="{{ $status === '' ? 'active' : '' }}" href="{{ route('admin.requests') }}">All</a>
  <a class="{{ $status === 'requested' ? 'active' : '' }}" href="{{ route('admin.requests', ['status' => 'requested']) }}">Waiting for quote</a>
  <a class="{{ $status === 'action_needed' ? 'active' : '' }}" href="{{ route('admin.requests', ['status' => 'action_needed']) }}">Item unavailable</a>
  <a class="{{ $status === 'quoted' ? 'active' : '' }}" href="{{ route('admin.requests', ['status' => 'quoted']) }}">Quoted</a>
  <a class="{{ $status === 'closed' ? 'active' : '' }}" href="{{ route('admin.requests', ['status' => 'closed']) }}">Closed</a>
</div>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Request</th><th>Customer</th><th>Submitted</th><th class="num">Items</th><th>Status</th><th></th></tr></thead>
    <tbody>
      @forelse ($requests as $r)
        <tr>
          <td>#{{ $r->id }}</td>
          <td>{{ $r->customer->name }}</td>
          <td>{{ $r->submitted_at?->format('j M Y, H:i') }}</td>
          <td class="num">{{ $r->lines->count() }}</td>
          <td>@include('partials.badge', ['status' => $r->displayStatus()])</td>
          <td><a href="{{ route('admin.requests.show', $r) }}">Open</a></td>
        </tr>
      @empty
        <tr><td colspan="6">No requests found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $requests->links() }}
@endsection
