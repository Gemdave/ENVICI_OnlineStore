{{-- Read-only list of the requested items with the current site price --}}
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Item</th><th class="num">Qty</th><th>Print design</th><th class="num">Site price</th><th>Availability</th></tr></thead>
    <tbody>
      @foreach ($req->lines as $line)
        <tr>
          <td>{{ $line->item_name }}</td>
          <td class="num">{{ $line->quantity }}</td>
          <td>@include('partials.design', ['file' => $line->designFile])</td>
          <td class="num">@money($line->item->base_price_cents)</td>
          <td>
            @if ($line->item->hidden_from_customers)
              <span class="badge warn">Removed from the site</span>
              @php $subs = $line->item->substitutes->where('hidden_from_customers', false); @endphp
              @if ($subs->isNotEmpty())<br><small class="muted">Substitutes: {{ $subs->pluck('name')->implode(', ') }}</small>@endif
            @else
              <span class="badge ok">Available</span>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
