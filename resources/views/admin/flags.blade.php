@extends('layouts.app')
@section('title', 'Flags')
@section('content')
<h1>Flags</h1>

<h2>Commission and price override flags</h2>
<p class="muted">Raised automatically when a commission employee enters a rate above the threshold in Settings, or overrides an item price.</p>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Quote</th><th>Employee</th><th>Customer</th><th>Reason</th><th class="num">Commission</th><th>Raised</th><th></th></tr></thead>
    <tbody>
      @forelse ($commission as $f)
        <tr>
          <td>{{ $f->quote->reference }}</td>
          <td>{{ $f->employee->name }}</td>
          <td>{{ $f->quote->request->customer->name }}</td>
          <td>{{ $f->reason === 'commission' ? 'Abnormal commission' : 'Price override used' }}</td>
          <td class="num">@pct($f->commission_bp)</td>
          <td>{{ $f->created_at->format('j M Y, H:i') }}</td>
          <td>
            @if ($f->reviewed)
              <span class="badge muted">Reviewed</span>
            @else
              <a href="{{ route('admin.requests.show', $f->quote->quote_request_id) }}">Inspect</a>
              <form method="post" action="{{ route('admin.flags.review', $f) }}" class="inline">@csrf<button class="btn small">Mark reviewed</button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="7">No flags yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $commission->links() }}

<h2>Supplier price mismatches</h2>
<p class="muted">Noted by employees while quoting. They never block a quote; update the item price under Items, then mark the note as resolved.</p>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Item</th><th class="num">Site price</th><th class="num">Supplier price</th><th>Note</th><th>Employee</th><th>Raised</th><th></th></tr></thead>
    <tbody>
      @forelse ($mismatch as $f)
        <tr>
          <td><a href="{{ route('admin.items.edit', $f->item_id) }}">{{ $f->item->name }}</a></td>
          <td class="num">@money($f->catalogue_price_cents)</td>
          <td class="num">{{ $f->supplier_price_cents !== null ? \App\Support\Money::fmt($f->supplier_price_cents) : 'Not given' }}</td>
          <td>{{ $f->note }}</td>
          <td>{{ $f->employee->name }}</td>
          <td>{{ $f->created_at->format('j M Y, H:i') }}</td>
          <td>
            @if ($f->resolved)
              <span class="badge muted">Resolved</span>
            @else
              <form method="post" action="{{ route('admin.flags.resolve', $f) }}">@csrf<button class="btn small">Mark resolved</button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="7">No mismatches noted.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $mismatch->links() }}
@endsection
