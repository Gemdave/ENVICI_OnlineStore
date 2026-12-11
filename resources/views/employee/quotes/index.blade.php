@extends('layouts.app')
@section('title', 'My quotes')
@section('content')
<h1>My quotes</h1>
@if ($quotes->isEmpty())
  <p>You have not sent any quotes yet.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Quote</th><th>Customer</th><th>Sent</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($quotes as $q)
          <tr>
            <td>{{ $q->reference }}</td>
            <td>{{ $q->request->customer->name }}</td>
            <td>{{ $q->sent_at->format('j M Y, H:i') }}</td>
            <td class="num">@money($q->total_cents)</td>
            <td><span class="badge info">{{ ucfirst($q->status) }}</span>@if ($q->order) <small class="muted">{{ $q->order->statusLabel() }}</small>@endif</td>
            <td><a href="{{ route('employee.quotes.show', $q) }}">Open</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  {{ $quotes->links() }}
@endif
@endsection
