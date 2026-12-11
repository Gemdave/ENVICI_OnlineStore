@extends('layouts.app')
@section('title', 'Request #'.$req->id)
@section('content')
<p><a href="{{ route('admin.requests') }}">Back to all requests</a></p>
<h1>Request #{{ $req->id }} @include('partials.badge', ['status' => $req->displayStatus()])</h1>

<dl class="meta">
  <dt>Customer</dt><dd>{{ $req->customer->name }} ({{ $req->customer->email }})</dd>
  <dt>Allocated to</dt><dd>{{ $req->customer->customerProfile?->allocatedEmployee?->name ?? 'Unallocated' }}</dd>
  <dt>Submitted</dt><dd>{{ $req->submitted_at?->format('j M Y, H:i') }}</dd>
  @if ($req->parent)<dt>Replaces</dt><dd><a href="{{ route('admin.requests.show', $req->parent) }}">Request #{{ $req->parent->id }}</a></dd>@endif
  @foreach ($children as $child)<dt>Replaced by</dt><dd><a href="{{ route('admin.requests.show', $child) }}">Request #{{ $child->id }}</a></dd>@endforeach
  @if ($req->hasActiveLock())<dt>Locked by</dt><dd>{{ $req->lockedBy?->name }} since {{ $req->locked_at->format('H:i') }}</dd>@endif
</dl>

@if ($req->hasActiveLock())
  <form method="post" action="{{ route('admin.requests.release', $req) }}" class="actions"
        data-confirm="Release {{ $req->lockedBy?->name }}'s lock on this request so another employee can quote it?" data-confirm-label="Release lock">
    @csrf<button class="btn">Release lock</button>
  </form>
@endif

@if ($req->unavailable_note)
  <div class="alert warn"><strong>Message sent to the customer</strong><p style="white-space:pre-line">{{ $req->unavailable_note }}</p></div>
@endif

<h2>Items requested</h2>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Item</th><th class="num">Qty</th><th>Print design</th></tr></thead>
    <tbody>
      @foreach ($req->lines as $line)
        <tr><td>{{ $line->item_name }}</td><td class="num">{{ $line->quantity }}</td><td>@include('partials.design', ['file' => $line->designFile])</td></tr>
      @endforeach
    </tbody>
  </table>
</div>

@foreach ($req->quotes as $quote)
  <h2>Quote {{ $quote->reference }} <span class="badge info">{{ ucfirst($quote->status) }}</span></h2>
  <p class="muted">Sent by {{ $quote->employee->name }} on {{ $quote->sent_at->format('j M Y, H:i') }}. Valid until {{ $quote->valid_until->format('j M Y, H:i') }}. Commission used: @pct($quote->commission_bp).</p>
  @include('partials.quote-internal', ['quote' => $quote])

  @if ($quote->order)
    <p><strong>Order {{ $quote->order->reference }}:</strong> {{ $quote->order->statusLabel() }}</p>
    @foreach ($quote->order->proofs as $proof)
      <p class="muted">Proof: <a href="{{ route('files.proof', $proof) }}" target="_blank" rel="noopener">{{ $proof->original_name }}</a> ({{ $proof->status }}@if ($proof->reject_reason): {{ $proof->reject_reason }}@endif)</p>
    @endforeach
  @endif
@endforeach
@endsection
