@extends('layouts.app')
@section('title', 'Items')
@section('content')
<h1>Items</h1>
<form method="get" class="row" style="margin-bottom:1rem">
  <label style="flex:1;max-width:24rem">Search items <input type="search" name="q" value="{{ $q }}"></label>
  <button class="btn">Search</button>
  <a class="btn primary" href="{{ route('admin.items.create') }}">Add item</a>
</form>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Item</th><th class="num">Site price</th><th>Visibility</th><th></th></tr></thead>
    <tbody>
      @forelse ($items as $item)
        <tr>
          <td>{{ $item->name }}</td>
          <td class="num">@money($item->base_price_cents)</td>
          <td>
            @if ($item->hidden_from_customers)<span class="badge warn">Hidden from customers</span>@endif
            @if ($item->hidden_from_employees)<span class="badge warn">Hidden from employees</span>@endif
            @unless ($item->isHidden())<span class="badge ok">Visible</span>@endunless
          </td>
          <td><a href="{{ route('admin.items.edit', $item) }}">Edit</a></td>
        </tr>
      @empty
        <tr><td colspan="4">No items found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $items->links() }}
@endsection
