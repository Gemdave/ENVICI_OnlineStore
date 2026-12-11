@extends('layouts.app')
@section('title', 'Ready to place')
@section('content')
<h1>Ready to place with the supplier</h1>
@if ($orders->isEmpty())
  <p>No paid orders are waiting.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th class="num">Total</th><th></th></tr></thead>
      <tbody>
        @foreach ($orders as $order)
          <tr>
            <td>{{ $order->reference }}</td>
            <td>{{ $order->customer->name }}</td>
            <td>@foreach ($order->quote->lines as $line){{ $line->quantity }} x {{ $line->item_name }}@if ($line->design_file_id) (with print)@endif<br>@endforeach</td>
            <td class="num">@money($order->quote->total_cents)</td>
            <td>
              <form method="post" action="{{ route('staff.orders.placed', $order) }}"
                    data-confirm="Mark this order as placed with the supplier? The customer will be emailed." data-confirm-label="Mark as placed">
                @csrf<button class="btn small primary">Mark as placed</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@if ($recent->isNotEmpty())
  <h2>Recently placed</h2>
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th class="num">Total</th></tr></thead>
      <tbody>
        @foreach ($recent as $order)
          <tr><td>{{ $order->reference }}</td><td>{{ $order->customer->name }}</td><td>{{ $order->placed_at?->format('j M Y, H:i') }}</td><td class="num">@money($order->quote->total_cents)</td></tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
@endsection
