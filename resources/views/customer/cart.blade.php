@extends('layouts.app')
@section('title', 'Cart')
@section('content')
<h1>Your cart</h1>

{{-- Shown while the customer is changing an already-quoted order --}}
@if ($revising)
  <div class="alert warn">
    <strong>You are changing the order from request #{{ $revising->id }}.</strong>
    Change an item, quantity or design, then request a new quote. If nothing changes, the price stays the same.
    <form method="post" action="{{ route('customer.cart.cancelRevision') }}" class="actions">@csrf<button class="btn small">Cancel this change</button></form>
  </div>
@endif

@if ($lines->isEmpty())
  <p>Your cart is empty. <a href="{{ route('customer.catalogue') }}">Browse the catalogue</a>.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Item</th><th>Print design</th><th>Quantity</th><th>Change design</th><th></th></tr></thead>
      <tbody>
        @foreach ($lines as $line)
          <tr>
            <td>
              <strong>{{ $line->item->name }}</strong>
              {{-- Items an admin has hidden must be swapped or removed --}}
              @if ($line->item->hidden_from_customers)
                @php $subs = $line->item->substitutes->where('hidden_from_customers', false); @endphp
                <div class="alert warn" style="margin-top:.5rem">
                  This item is no longer available.
                  @if ($subs->isNotEmpty())
                    <form method="post" action="{{ route('customer.cart.swap', $line) }}" class="row">
                      @csrf
                      <label>Swap for
                        <select name="substitute_id">@foreach ($subs as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                      </label>
                      <button class="btn small">Swap</button>
                    </form>
                  @else
                    Please remove it from your cart.
                  @endif
                </div>
              @endif
            </td>
            <td>@include('partials.design', ['file' => $line->designFile])</td>
            <td><input type="number" name="quantity" min="1" max="100000" value="{{ $line->quantity }}" form="update-{{ $line->id }}" style="max-width:6rem" required></td>
            <td>
              <input type="file" name="design" accept="{{ '.'.implode(',.', $types) }}" form="update-{{ $line->id }}">
              @if ($line->design_file_id)
                <label class="check"><input type="checkbox" name="remove_design" value="1" form="update-{{ $line->id }}"> Remove design</label>
              @endif
            </td>
            <td>
              <button class="btn small" form="update-{{ $line->id }}">Update</button>
              <button class="btn small danger" form="remove-{{ $line->id }}">Remove</button>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  {{-- One hidden form per line (inputs above point at them with the form attribute) --}}
  @foreach ($lines as $line)
    <form id="update-{{ $line->id }}" method="post" action="{{ route('customer.cart.update', $line) }}" enctype="multipart/form-data">@csrf @method('PUT')</form>
    <form id="remove-{{ $line->id }}" method="post" action="{{ route('customer.cart.remove', $line) }}">@csrf @method('DELETE')</form>
  @endforeach

  <form method="post" action="{{ route('customer.cart.submit') }}" class="actions">
    @csrf
    <button class="btn primary" @disabled($blocked)>{{ $revising ? 'Request a new quote' : 'Request a quote' }}</button>
    @if ($blocked)<span class="muted">Swap or remove unavailable items first.</span>@endif
  </form>
@endif
@endsection
