@extends('layouts.app')
@section('title', 'My quotes')
@section('content')
<h1>My quotes</h1>
@if ($requests->isEmpty())
  <p>You have not requested a quote yet. <a href="{{ route('customer.catalogue') }}">Browse the catalogue</a>.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Request</th><th>Submitted</th><th class="num">Items</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($requests as $r)
          <tr>
            <td>#{{ $r->id }}</td>
            <td>{{ $r->submitted_at?->format('j M Y, H:i') }}</td>
            <td class="num">{{ $r->lines->count() }}</td>
            <td>@include('partials.badge', ['status' => $r->displayStatus()])</td>
            <td><a href="{{ route('customer.quotes.show', $r) }}">Open</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  {{ $requests->links() }}
@endif
@endsection
