@extends('layouts.app')
@section('title', 'Order '.$order->reference)
@section('content')
<p><a href="{{ route('customer.orders') }}">Back to my orders</a></p>
<h1>Order {{ $order->reference }} <span class="badge {{ $order->status === 'ordered' ? 'ok' : 'info' }}">{{ $order->statusLabel() }}</span></h1>

{{-- EFT payment instructions while the order is unpaid --}}
@if (in_array($order->status, ['awaiting_payment', 'payment_submitted'], true))
  <div class="card">
    <h2 style="margin-top:0">Pay by EFT</h2>
    <dl class="meta">
      <dt>Amount to pay</dt><dd><strong>@money($order->quote->total_cents)</strong></dd>
      <dt>Payment reference</dt><dd><strong>{{ $order->reference }}</strong></dd>
      <dt>Bank</dt><dd>{{ \App\Models\Setting::get('bank_name') }}</dd>
      <dt>Account name</dt><dd>{{ \App\Models\Setting::get('bank_account_name') }}</dd>
      <dt>Account number</dt><dd>{{ \App\Models\Setting::get('bank_account_number') }}</dd>
      <dt>Branch code</dt><dd>{{ \App\Models\Setting::get('bank_branch_code') }}</dd>
      <dt>Account type</dt><dd>{{ \App\Models\Setting::get('bank_account_type') }}</dd>
    </dl>
    <p class="muted">Please use the payment reference exactly as shown so we can match your payment.</p>
  </div>
@endif

@if ($order->status === 'awaiting_payment')
  <form method="post" action="{{ route('customer.orders.proof', $order) }}" enctype="multipart/form-data" class="card stack" style="max-width:32rem">
    @csrf
    <h2 style="margin:0">Upload proof of payment</h2>
    <label>Proof of payment <span class="hint">PNG, JPG or PDF</span> <input type="file" name="proof" accept=".png,.jpg,.jpeg,.pdf" required></label>
    <div class="actions"><button class="btn primary">Send proof of payment</button></div>
  </form>
@elseif ($order->status === 'payment_submitted')
  <div class="alert ok">We have your proof of payment and will confirm it shortly.</div>
@elseif ($order->status === 'payment_confirmed')
  <div class="alert ok">Payment confirmed. We are placing your order with our suppliers and will email you once it is done.</div>
@else
  <div class="alert ok">Your order was placed with our suppliers on {{ $order->placed_at?->format('j F Y') }}.</div>
@endif

@if ($order->proofs->isNotEmpty())
  <h2>Proofs of payment</h2>
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>File</th><th>Uploaded</th><th>Status</th></tr></thead>
      <tbody>
        @foreach ($order->proofs as $proof)
          <tr>
            <td><a href="{{ route('files.proof', $proof) }}" target="_blank" rel="noopener">{{ $proof->original_name }}</a></td>
            <td>{{ $proof->created_at->format('j M Y, H:i') }}</td>
            <td>
              @if ($proof->status === 'rejected')<span class="badge err">Rejected</span> {{ $proof->reject_reason }}
              @elseif ($proof->status === 'confirmed')<span class="badge ok">Confirmed</span>
              @else<span class="badge info">Being checked</span>@endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

<h2>Your quote</h2>
@include('partials.quote-sheet', ['quote' => $order->quote])
<p><a href="{{ route('customer.quotes.show', $order->quote->request) }}">View the original request</a></p>
@endsection
