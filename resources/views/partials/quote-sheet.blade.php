{{-- Itemized quote exactly as the customer sees it: no base prices and no commission. Needs $quote with lines loaded. --}}
<div class="sheet">
  <div class="sheet-head">
    <strong>Quote {{ $quote->reference }}</strong>
    <span class="muted">Issued {{ $quote->sent_at->format('j M Y') }}</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Item</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Line total</th></tr>
      </thead>
      <tbody>
        @foreach ($quote->lines as $line)
          <tr>
            <td>{{ $line->item_name }}@if ($line->design_file_id)<br><small class="muted">With your print design</small>@endif</td>
            <td class="num">{{ $line->quantity }}</td>
            <td class="num">@money($line->unit_price_cents)</td>
            <td class="num">@money($line->line_total_cents)</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr><td colspan="3" class="num">Subtotal</td><td class="num">@money($quote->subtotal_cents)</td></tr>
        <tr><td colspan="3" class="num">Admin fee</td><td class="num">@money($quote->admin_fee_cents)</td></tr>
        <tr><td colspan="3" class="num">VAT (@pct($quote->vat_bp))</td><td class="num">@money($quote->vat_cents)</td></tr>
        <tr class="total"><td colspan="3" class="num">Total</td><td class="num">@money($quote->total_cents)</td></tr>
      </tfoot>
    </table>
  </div>
  <p class="sheet-foot">Valid until {{ $quote->valid_until->format('j F Y, H:i') }}</p>
</div>
