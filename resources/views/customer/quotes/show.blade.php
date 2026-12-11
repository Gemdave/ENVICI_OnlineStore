@extends('layouts.app')
@section('title', 'Request #'.$req->id)
@section('content')
<p><a href="{{ route('customer.quotes') }}">Back to my quotes</a></p>
<h1>Request #{{ $req->id }} @include('partials.badge', ['status' => $req->displayStatus()])</h1>

<dl class="meta">
  <dt>Submitted</dt><dd>{{ $req->submitted_at?->format('j M Y, H:i') }}</dd>
  @if ($req->parent)
    <dt>Replaces</dt><dd><a href="{{ route('customer.quotes.show', $req->parent) }}">Request #{{ $req->parent->id }}</a></dd>
  @endif
  @if ($child)
    <dt>Replaced by</dt><dd><a href="{{ route('customer.quotes.show', $child) }}">Request #{{ $child->id }}</a></dd>
  @endif
</dl>

{{-- The customer must replace or remove unavailable items before the request can be quoted --}}
@if ($req->status === 'action_needed')
  <div class="alert warn">
    <strong>A message from our team</strong>
    <p style="white-space:pre-line">{{ $req->unavailable_note }}</p>
  </div>
  <form method="post" action="{{ route('customer.quotes.resolve', $req) }}" class="stack">
    @csrf
    <div class="table-wrap">
      <table class="grid">
        <thead><tr><th>Item</th><th class="num">Qty</th><th>Print design</th><th>What would you like to do?</th></tr></thead>
        <tbody>
          @foreach ($req->lines as $line)
            @php $gone = $line->item->hidden_from_customers; $subs = $line->item->substitutes->where('hidden_from_customers', false); @endphp
            <tr>
              <td>{{ $line->item_name }} @if ($gone)<span class="badge warn">No longer available</span>@endif</td>
              <td class="num">{{ $line->quantity }}</td>
              <td>@include('partials.design', ['file' => $line->designFile])</td>
              <td>
                @if ($gone)
                  @foreach ($subs as $s)
                    <label class="check"><input type="radio" name="choice[{{ $line->id }}]" value="{{ $s->id }}" @checked((string) old('choice.'.$line->id) === (string) $s->id)> Replace with {{ $s->name }}</label>
                  @endforeach
                  <label class="check"><input type="radio" name="choice[{{ $line->id }}]" value="remove" @checked(old('choice.'.$line->id) === 'remove')> Remove this item</label>
                @else
                  <span class="muted">No change needed</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="actions"><button class="btn primary">Send updated request</button></div>
  </form>
  <form method="post" action="{{ route('customer.quotes.cancel', $req) }}" class="actions"
        data-confirm="Cancel this request? You can always start a new order from the catalogue." data-confirm-label="Cancel request" data-confirm-tone="danger">
    @csrf
    <button class="btn">Cancel this request</button>
  </form>
@else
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
@endif

{{-- Waiting for a quote --}}
@if ($req->status === 'requested')
  <p class="muted" style="margin-top:1rem">Our team is preparing your quote. We will email you as soon as it is ready.</p>
  <form method="post" action="{{ route('customer.quotes.cancel', $req) }}" class="actions"
        data-confirm="Cancel this request? You can always start a new order from the catalogue." data-confirm-label="Cancel request" data-confirm-tone="danger">
    @csrf
    <button class="btn">Cancel this request</button>
  </form>
@endif

{{-- A quote has been sent --}}
@if ($req->status === 'quoted' && $quote)
  <h2>Your quote</h2>
  @include('partials.quote-sheet', ['quote' => $quote])

  @if ($quote->status === 'sent')
    <div class="actions">
      <form method="post" action="{{ route('customer.quotes.accept', $quote) }}"
            data-confirm="Accept this quote? You will then be shown how to pay by EFT." data-confirm-label="Accept quote">
        @csrf
        <button class="btn primary">Accept quote</button>
      </form>
      <form method="post" action="{{ route('customer.quotes.revise', $quote) }}"
            data-confirm="To get a new price you must change something in your order (an item, a quantity or a design). If nothing is changed, the price will remain the same.&#10;&#10;Your order will be copied into your cart, replacing anything currently in it."
            data-confirm-label="Edit my order">
        @csrf
        <button class="btn">Change my order and re-request</button>
      </form>
      <form method="post" action="{{ route('customer.quotes.decline', $quote) }}"
            data-confirm="If you decline this quote, the matter will be considered settled and will not be pursued any further. You can still start a new order from the catalogue.&#10;&#10;Do you want to decline?"
            data-confirm-label="Decline quote" data-confirm-tone="danger">
        @csrf
        <button class="btn danger">Decline quote</button>
      </form>
    </div>
  @elseif ($quote->status === 'accepted' && $quote->order)
    <p><a class="btn primary" href="{{ route('customer.orders.show', $quote->order) }}">Go to your order</a></p>
  @elseif ($quote->status === 'declined')
    <p class="muted">You declined this quote, so this matter is closed. You can start a new order from the catalogue at any time.</p>
  @elseif ($quote->status === 'expired')
    <div class="alert warn">This quote has expired. Prices and stock may have changed.</div>
    <form method="post" action="{{ route('customer.quotes.revise', $quote) }}"
          data-confirm="To get a new price you must change something in your order (an item, a quantity or a design). If nothing is changed, the price will remain the same.&#10;&#10;Your order will be copied into your cart, replacing anything currently in it."
          data-confirm-label="Edit my order">
      @csrf
      <button class="btn primary">Change my order and re-request</button>
    </form>
  @endif
@endif

@if ($req->status === 'closed')
  <p class="muted" style="margin-top:1rem">{{ $req->displayStatus()[0] }}.@if ($child) See <a href="{{ route('customer.quotes.show', $child) }}">request #{{ $child->id }}</a>.@endif</p>
@endif
@endsection
