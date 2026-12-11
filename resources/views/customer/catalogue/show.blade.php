@extends('layouts.app')
@section('title', $item->name)
@section('content')
<p><a href="{{ route('customer.catalogue') }}">Back to catalogue</a></p>
<h1>{{ $item->name }}</h1>
<div class="card"><p>{!! nl2br(e((string) $item->description)) !!}</p></div>

{{-- Add to cart, with an optional print design --}}
<form method="post" action="{{ route('customer.cart.add') }}" enctype="multipart/form-data" class="card stack" style="max-width:32rem">
  @csrf
  <input type="hidden" name="item_id" value="{{ $item->id }}">
  <label>Quantity <input type="number" name="quantity" min="1" max="100000" value="{{ old('quantity', 1) }}" required></label>
  <label>Print design <span class="hint">Optional. Accepted format: {{ strtoupper(implode(', ', $types)) }}. Leave empty if you do not want print.</span>
    <input type="file" name="design" accept="{{ '.'.implode(',.', $types) }}">
  </label>
  <div class="actions"><button class="btn primary">Add to cart</button></div>
</form>
@endsection
