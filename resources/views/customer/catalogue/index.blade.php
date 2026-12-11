@extends('layouts.app')
@section('title', 'Catalogue')
@section('content')
<h1>Catalogue</h1>
<form method="get" class="row" style="margin-bottom:1rem">
  <label style="flex:1;max-width:24rem">Search items <input type="search" name="q" value="{{ $q }}"></label>
  <button class="btn">Search</button>
</form>
<p class="muted">Prices are not shown. Add items to your cart and request a quote, and our team will price your order.</p>

@if ($items->isEmpty())
  <p>No items match your search.</p>
@else
  <div class="cards">
    @foreach ($items as $item)
      <div class="card">
        <h3>{{ $item->name }}</h3>
        <p class="muted">{{ \Illuminate\Support\Str::limit((string) $item->description, 110) }}</p>
        <div><a class="btn" href="{{ route('customer.items.show', $item) }}">View item</a></div>
      </div>
    @endforeach
  </div>
  {{ $items->links() }}
@endif
@endsection
