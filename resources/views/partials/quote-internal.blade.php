{{-- Internal breakdown of a quote (site price, commission, overrides): staff only, never shown to customers --}}
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Site price</th><th class="num">Commission</th><th class="num">Customer unit price</th><th class="num">Line total</th><th>Note</th></tr></thead>
    <tbody>
      @foreach ($quote->lines as $line)
        <tr>
          <td>{{ $line->item_name }}</td>
          <td class="num">{{ $line->quantity }}</td>
          <td class="num">@money($line->base_unit_cents)</td>
          <td class="num">@pct($line->commission_bp_applied)</td>
          <td class="num">@money($line->unit_price_cents)</td>
          <td class="num">@money($line->line_total_cents)</td>
          <td>@if ($line->is_overridden)<span class="badge warn">Price overridden</span> {{ $line->override_reason }}@endif</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr><td colspan="5" class="num">Subtotal</td><td class="num">@money($quote->subtotal_cents)</td><td></td></tr>
      <tr><td colspan="5" class="num">Admin fee (@pct($quote->admin_fee_bp))</td><td class="num">@money($quote->admin_fee_cents)</td><td></td></tr>
      <tr><td colspan="5" class="num">VAT (@pct($quote->vat_bp))</td><td class="num">@money($quote->vat_cents)</td><td></td></tr>
      <tr><td colspan="5" class="num"><strong>Total</strong></td><td class="num"><strong>@money($quote->total_cents)</strong></td><td></td></tr>
    </tfoot>
  </table>
</div>
