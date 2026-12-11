@extends('layouts.app')
@section('title', 'Requested quotes')
@section('content')
<h1>Requested quotes</h1>

{{-- Two groups: customers allocated to me, and customers nobody is allocated to --}}
<div class="tabs">
  <a class="{{ $tab === 'allocated' ? 'active' : '' }}" href="{{ route('employee.requests', ['tab' => 'allocated']) }}">Allocated to me ({{ $allocated->count() }})</a>
  <a class="{{ $tab === 'unallocated' ? 'active' : '' }}" href="{{ route('employee.requests', ['tab' => 'unallocated']) }}">Unallocated ({{ $unallocated->count() }})</a>
</div>

@php $list = $tab === 'unallocated' ? $unallocated : $allocated; @endphp
@if ($list->isEmpty())
  <p>No requests are waiting here right now.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Request</th><th>Customer</th><th>Submitted</th><th class="num">Items</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($list as $r)
          <tr>
            <td>#{{ $r->id }}</td>
            <td>{{ $r->customer->name }}</td>
            <td>{{ $r->submitted_at?->format('j M Y, H:i') }}</td>
            <td class="num">{{ $r->lines->count() }}</td>
            <td>
              @if ($r->hasActiveLock())
                <span class="badge warn">Being quoted by {{ $r->lockedBy?->name }}</span>
              @else
                <span class="badge info">Waiting</span>
              @endif
            </td>
            <td><a href="{{ route('employee.requests.show', $r) }}">Open</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
@endsection
