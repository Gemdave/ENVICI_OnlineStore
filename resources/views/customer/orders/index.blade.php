@extends('layouts.app')
@section('title', 'My orders')
@section('content')
<h1>My orders</h1>
@if ($orders->isEmpty())
  <p>You have no orders yet. An order is created when you accept a quote.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Order</th><th>Created</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($orders as $o)
          <tr>
            <td>{{ $o->reference }}</td>
            <td>{{ $o->created_at->format('j M Y') }}</td>
            <td class="num">@money($o->quote->total_cents)</td>
            <td><span class="badge {{ $o->status === 'ordered' ? 'ok' : 'info' }}">{{ $o->statusLabel() }}</span></td>
            <td><a href="{{ route('customer.orders.show', $o) }}">Open</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  {{ $orders->links() }}
@endif
@endsection
