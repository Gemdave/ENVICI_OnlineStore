@extends('layouts.app')
@section('title', $item->exists ? 'Edit item' : 'Add item')
@section('content')
<p><a href="{{ route('admin.items') }}">Back to items</a></p>
<h1>{{ $item->exists ? 'Edit '.$item->name : 'Add an item' }}</h1>

<form method="post" action="{{ $item->exists ? route('admin.items.update', $item) : route('admin.items.store') }}" class="card stack" style="max-width:42rem">
  @csrf
  @if ($item->exists) @method('PUT') @endif
  <label>Name <input type="text" name="name" value="{{ old('name', $item->name) }}" required maxlength="190"></label>
  <label>Description <textarea name="description" maxlength="5000">{{ old('description', $item->description) }}</textarea></label>
  <label>Site price (R) <span class="hint">Employees see this price. Customers never do.</span>
    <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $item->exists ? number_format($item->base_price_cents / 100, 2, '.', '') : '') }}" required>
  </label>

  {{-- "Removing" an item only hides it, so it can be restored later --}}
  <fieldset>
    <legend><strong>Visibility</strong></legend>
    <label class="check"><input type="checkbox" name="hidden_from_customers" value="1" @checked(old() ? old('hidden_from_customers') : $item->hidden_from_customers)> Hide from customers (removed from the catalogue)</label>
    <label class="check"><input type="checkbox" name="hidden_from_employees" value="1" @checked(old() ? old('hidden_from_employees') : $item->hidden_from_employees)> Hide from employees (removed from the price list)</label>
    <p class="hint">Hidden items are never deleted. Untick the boxes to restore an item.</p>
  </fieldset>

  <label>Substitute items <span class="hint">Offered to customers when this item is hidden. Hold Ctrl (or Cmd) to choose several.</span>
    <select name="substitutes[]" multiple size="8">
      @foreach ($others as $other)
        <option value="{{ $other->id }}" @selected(in_array($other->id, array_map('intval', (array) old('substitutes', $chosen))))>{{ $other->name }}</option>
      @endforeach
    </select>
  </label>
  <div class="actions"><button class="btn primary">{{ $item->exists ? 'Save item' : 'Add item' }}</button></div>
</form>

@if ($item->exists)
  <h2>Price history</h2>
  @if ($item->priceHistory->isEmpty())
    <p class="muted">The price has not changed since the item was added.</p>
  @else
    <div class="table-wrap">
      <table class="grid">
        <thead><tr><th>Date</th><th class="num">Old price</th><th class="num">New price</th><th>Changed by</th></tr></thead>
        <tbody>
          @foreach ($item->priceHistory as $h)
            <tr><td>{{ $h->created_at->format('j M Y, H:i') }}</td><td class="num">@money($h->old_cents)</td><td class="num">@money($h->new_cents)</td><td>{{ $h->changer?->name }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
@endif
@endsection
