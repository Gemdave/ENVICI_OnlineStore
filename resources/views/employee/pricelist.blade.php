@extends('layouts.app')
@section('title', 'Price list')
@section('content')
<h1>Price list</h1>
<form method="get" class="row" style="margin-bottom:1rem">
  <label style="flex:1;max-width:24rem">Search items <input type="search" name="q" value="{{ $q }}"></label>
  <button class="btn">Search</button>
</form>
<p class="muted">Current site prices (excl. commission, admin fee and VAT). Only admins can change them.</p>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Item</th><th>Description</th><th class="num">Site price</th></tr></thead>
    <tbody>
      @forelse ($items as $item)
        <tr>
          <td>{{ $item->name }}@if ($item->hidden_from_customers) <span class="badge warn">Hidden from customers</span>@endif</td>
          <td>{{ \Illuminate\Support\Str::limit((string) $item->description, 100) }}</td>
          <td class="num">@money($item->base_price_cents)</td>
        </tr>
      @empty
        <tr><td colspan="3">No items found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
