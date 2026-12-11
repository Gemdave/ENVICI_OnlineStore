@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1>Dashboard</h1>
<div class="cards">
  <a class="card" href="{{ route('admin.requests', ['status' => 'requested']) }}" style="text-decoration:none;color:inherit"><h3>{{ $openRequests }}</h3><span class="muted">Requests waiting for a quote</span></a>
  <a class="card" href="{{ route('admin.requests', ['status' => 'quoted']) }}" style="text-decoration:none;color:inherit"><h3>{{ $awaitingCustomer }}</h3><span class="muted">Quotes waiting for the customer</span></a>
  <a class="card" href="{{ route('staff.payments') }}" style="text-decoration:none;color:inherit"><h3>{{ $proofs }}</h3><span class="muted">Proofs of payment to verify</span></a>
  <a class="card" href="{{ route('staff.ready') }}" style="text-decoration:none;color:inherit"><h3>{{ $ready }}</h3><span class="muted">Paid orders to place</span></a>
  <a class="card" href="{{ route('admin.flags') }}" style="text-decoration:none;color:inherit"><h3>{{ $commissionFlags }}</h3><span class="muted">Commission and override flags to review</span></a>
  <a class="card" href="{{ route('admin.flags') }}" style="text-decoration:none;color:inherit"><h3>{{ $mismatchFlags }}</h3><span class="muted">Supplier price mismatches to resolve</span></a>
</div>

<h2>Newest unreviewed flags</h2>
@if ($latestFlags->isEmpty())
  <p>Nothing to review.</p>
@else
  <div class="table-wrap">
    <table class="grid">
      <thead><tr><th>Quote</th><th>Employee</th><th>Reason</th><th class="num">Commission</th></tr></thead>
      <tbody>
        @foreach ($latestFlags as $f)
          <tr>
            <td>{{ $f->quote->reference }}</td>
            <td>{{ $f->employee->name }}</td>
            <td>{{ $f->reason === 'commission' ? 'Abnormal commission' : 'Price override used' }}</td>
            <td class="num">@pct($f->commission_bp)</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <p><a href="{{ route('admin.flags') }}">See all flags</a></p>
@endif
@endsection
