@extends('layouts.app')
@section('title', 'Request #'.$req->id)
@section('content')
<p><a href="{{ route('employee.requests') }}">Back to requested quotes</a></p>
<h1>Request #{{ $req->id }} @include('partials.badge', ['status' => $req->displayStatus()])</h1>

<dl class="meta">
  <dt>Customer</dt><dd>{{ $req->customer->name }} ({{ $req->customer->email }})</dd>
  <dt>Allocation</dt><dd>{{ $req->allocatedEmployeeId() ? 'Allocated to you' : 'Unallocated: any employee may quote it' }}</dd>
  <dt>Submitted</dt><dd>{{ $req->submitted_at?->format('j M Y, H:i') }}</dd>
  @if ($req->parent)<dt>Replaces</dt><dd>Request #{{ $req->parent->id }}</dd>@endif
</dl>

@if ($req->status !== 'requested')
  {{-- Already answered or closed --}}
  <div class="alert warn">This request is "{{ $req->displayStatus()[0] }}" and can no longer be quoted.</div>
  @include('employee.requests._lines')

@elseif (! $holdsLock)
  {{-- Read-only until I take the lock --}}
  @include('employee.requests._lines')
  @if ($lockedByOther)
    <div class="alert warn">{{ $req->lockedBy?->name }} is quoting this request right now. An admin can release the lock if needed.</div>
  @else
    <form method="post" action="{{ route('employee.requests.start', $req) }}" class="actions">
      @csrf
      <button class="btn primary">Start quoting</button>
      <span class="muted">This locks the request to you while you work. The customer is not allocated to you.</span>
    </form>
  @endif

@elseif ($hasUnavailable)
  {{-- Removed items: apologise and ask the customer for substitutes --}}
  <div class="alert warn">One or more items were removed from the site. A quote cannot be sent until the customer chooses substitutes.</div>
  @include('employee.requests._lines')
  <form method="post" action="{{ route('employee.requests.unavailable', $req) }}" class="card stack">
    @csrf
    <h2 style="margin:0">Ask the customer to choose a substitute</h2>
    <label>Message to the customer
      <textarea name="message" required maxlength="2000">{{ old('message', $apology) }}</textarea>
    </label>
    <div class="actions"><button class="btn primary">Send to customer</button></div>
  </form>
  <form method="post" action="{{ route('employee.requests.release', $req) }}">@csrf<button class="btn">Release without sending</button></form>

@else
  {{-- Quote builder --}}
  <form method="post" action="{{ route('employee.requests.quote', $req) }}" id="quote-form"
        data-admin-fee-bp="{{ $profile->admin_fee_bp }}" data-vat-bp="{{ $vatBp }}" data-fixed-bp="{{ $profile->fixed_commission_bp }}"
        data-confirm="Send this quote to {{ $req->customer->name }}? Once sent, a quote cannot be edited. Any change means sending a new quote."
        data-confirm-label="Send quote">
    @csrf
    <div class="table-wrap">
      <table class="grid">
        <thead>
          <tr><th>Item</th><th>Print design</th><th class="num">Qty</th><th class="num">Site price</th><th>Override price (R)</th><th class="num">Customer unit price</th><th class="num">Line total</th></tr>
        </thead>
        <tbody>
          @foreach ($req->lines as $line)
            <tr data-line data-base="{{ $line->item->base_price_cents }}" data-qty="{{ $line->quantity }}">
              <td>
                <strong>{{ $line->item_name }}</strong>
                <details>
                  <summary>Flag a supplier price mismatch</summary>
                  <label>Supplier price (R) <input type="number" step="0.01" min="0" name="lines[{{ $line->id }}][supplier_price]" value="{{ old('lines.'.$line->id.'.supplier_price') }}"></label>
                  <label>Note for the admin <input type="text" maxlength="500" name="lines[{{ $line->id }}][mismatch_note]" value="{{ old('lines.'.$line->id.'.mismatch_note') }}"></label>
                  <span class="hint">This never blocks the quote. It is only noted for the admin.</span>
                </details>
              </td>
              <td>@include('partials.design', ['file' => $line->designFile])</td>
              <td class="num">{{ $line->quantity }}</td>
              <td class="num">@money($line->item->base_price_cents)</td>
              <td>
                <input type="number" step="0.01" min="0" data-override name="lines[{{ $line->id }}][override]" value="{{ old('lines.'.$line->id.'.override') }}" placeholder="Use site price">
                <input type="text" maxlength="255" name="lines[{{ $line->id }}][override_reason]" value="{{ old('lines.'.$line->id.'.override_reason') }}" placeholder="Reason (optional)">
                <span class="hint">An overridden price skips commission.</span>
              </td>
              <td class="num" data-unit></td>
              <td class="num" data-total></td>
            </tr>
          @endforeach
        </tbody>
        <tfoot class="builder-total">
          <tr><td colspan="6" class="num">Subtotal</td><td class="num" id="sum-subtotal"></td></tr>
          <tr><td colspan="6" class="num">Admin fee ({{ \App\Support\Money::bpFmt((int) $profile->admin_fee_bp) }})</td><td class="num" id="sum-fee"></td></tr>
          <tr><td colspan="6" class="num">VAT ({{ \App\Support\Money::bpFmt($vatBp) }})</td><td class="num" id="sum-vat"></td></tr>
          <tr><td colspan="6" class="num">Total shown to customer</td><td class="num" id="sum-total"></td></tr>
        </tfoot>
      </table>
    </div>

    <div class="row card" style="margin-top:1rem">
      @if ($profile->isCommission())
        <label>Commission (%)
          <input type="number" step="0.01" min="0" name="commission_pct" value="{{ old('commission_pct', 0) }}">
          <span class="hint">Added silently to each item that is not overridden.</span>
        </label>
      @else
        <label>Commission (%)
          <input type="text" value="{{ \App\Support\Money::bpFmt((int) $profile->fixed_commission_bp) }}" disabled>
          <span class="hint">Your fixed rate is applied automatically.</span>
        </label>
      @endif
      <label>Quote valid for (days)
        <input type="number" name="valid_days" min="1" max="90" value="{{ old('valid_days', $defaultDays) }}" required>
        <span class="hint">Arrange the same stock hold with the supplier.</span>
      </label>
    </div>

    <div class="actions">
      <button class="btn primary">Send quote to customer</button>
    </div>
  </form>
  <form method="post" action="{{ route('employee.requests.release', $req) }}" class="actions">@csrf<button class="btn">Release without sending</button></form>
@endif
@endsection
