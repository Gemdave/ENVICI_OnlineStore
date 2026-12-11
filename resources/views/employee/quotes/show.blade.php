@extends('layouts.app')
@section('title', 'Quote '.$quote->reference)
@section('content')
<p><a href="{{ route('employee.quotes') }}">Back to my quotes</a></p>
<h1>Quote {{ $quote->reference }} <span class="badge info">{{ ucfirst($quote->status) }}</span></h1>

<dl class="meta">
  <dt>Customer</dt><dd>{{ $quote->request->customer->name }}</dd>
  <dt>Request</dt><dd>#{{ $quote->quote_request_id }}</dd>
  <dt>Commission used</dt><dd>@pct($quote->commission_bp)</dd>
  <dt>Admin fee rate</dt><dd>@pct($quote->admin_fee_bp)</dd>
  <dt>VAT rate</dt><dd>@pct($quote->vat_bp)</dd>
  @if ($quote->order)<dt>Order</dt><dd>{{ $quote->order->reference }}: {{ $quote->order->statusLabel() }}</dd>@endif
</dl>

{{-- Internal breakdown: employees see base price and commission, customers never do --}}
<h2>Internal breakdown</h2>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Site price</th><th class="num">Commission</th><th class="num">Customer unit price</th><th>Note</th></tr></thead>
    <tbody>
      @foreach ($quote->lines as $line)
        <tr>
          <td>{{ $line->item_name }}</td>
          <td class="num">{{ $line->quantity }}</td>
          <td class="num">@money($line->base_unit_cents)</td>
          <td class="num">@pct($line->commission_bp_applied)</td>
          <td class="num">@money($line->unit_price_cents)</td>
          <td>@if ($line->is_overridden)<span class="badge warn">Price overridden</span> {{ $line->override_reason }}@endif</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>

<h2>What the customer sees</h2>
@include('partials.quote-sheet', ['quote' => $quote])
@endsection
