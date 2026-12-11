@extends('layouts.app')
@section('title', 'Payments to verify')
@section('content')
<h1>Payments to verify</h1>
@if ($proofs->isEmpty())
  <p>No proofs of payment are waiting to be checked.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Order</th><th>Customer</th><th class="num">Amount due</th><th>Proof</th><th>Uploaded</th><th>Decision</th></tr></thead>
      <tbody>
        @foreach ($proofs as $proof)
          <tr>
            <td>{{ $proof->order->reference }}</td>
            <td>{{ $proof->order->customer->name }}</td>
            <td class="num">@money($proof->order->quote->total_cents)</td>
            <td><a href="{{ route('files.proof', $proof) }}" target="_blank" rel="noopener">{{ $proof->original_name }}</a></td>
            <td>{{ $proof->created_at->format('j M Y, H:i') }}</td>
            <td>
              <form method="post" action="{{ route('staff.proofs.confirm', $proof) }}" class="inline"
                    data-confirm="Confirm that the payment of the amount due has reached the bank account?" data-confirm-label="Confirm payment">
                @csrf<button class="btn small primary">Confirm payment</button>
              </form>
              <form method="post" action="{{ route('staff.proofs.reject', $proof) }}" class="row" style="margin-top:.5rem">
                @csrf
                <input type="text" name="reason" placeholder="Reason for rejecting" maxlength="255" required style="max-width:14rem">
                <button class="btn small danger">Reject</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
@endsection
