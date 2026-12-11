<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Welcome') - ENVICI</title>
<link rel="stylesheet" href="{{ asset('css/envici.css') }}">
</head>
<body class="{{ auth()->check() ? 'with-nav' : 'guest' }}">
@php $c = $navCounts ?? []; @endphp

{{-- Sidebar navigation, different for each role --}}
@auth
<aside class="nav">
  <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/envici-logo.png') }}" alt="ENVICI"></a>
  <nav aria-label="Main">
    @if (auth()->user()->role === 'customer')
      <a href="{{ route('customer.catalogue') }}" class="{{ request()->routeIs('customer.catalogue', 'customer.items.*') ? 'active' : '' }}">Catalogue</a>
      <a href="{{ route('customer.cart') }}" class="{{ request()->routeIs('customer.cart*') ? 'active' : '' }}">Cart @if (!empty($c['cart']))<span class="count">{{ $c['cart'] }}</span>@endif</a>
      <a href="{{ route('customer.quotes') }}" class="{{ request()->routeIs('customer.quotes*') ? 'active' : '' }}">My quotes @if (!empty($c['action']))<span class="count">{{ $c['action'] }}</span>@endif</a>
      <a href="{{ route('customer.orders') }}" class="{{ request()->routeIs('customer.orders*') ? 'active' : '' }}">My orders</a>
    @elseif (auth()->user()->role === 'employee')
      <a href="{{ route('employee.requests') }}" class="{{ request()->routeIs('employee.requests*') ? 'active' : '' }}">Requested quotes @if (!empty($c['allocated']) || !empty($c['unallocated']))<span class="count">{{ ($c['allocated'] ?? 0) + ($c['unallocated'] ?? 0) }}</span>@endif</a>
      <a href="{{ route('employee.quotes') }}" class="{{ request()->routeIs('employee.quotes*') ? 'active' : '' }}">My quotes</a>
      <a href="{{ route('employee.pricelist') }}" class="{{ request()->routeIs('employee.pricelist') ? 'active' : '' }}">Price list</a>
      <a href="{{ route('staff.payments') }}" class="{{ request()->routeIs('staff.payments') ? 'active' : '' }}">Payments to verify @if (!empty($c['proofs']))<span class="count">{{ $c['proofs'] }}</span>@endif</a>
      <a href="{{ route('staff.ready') }}" class="{{ request()->routeIs('staff.ready') ? 'active' : '' }}">Ready to place @if (!empty($c['ready']))<span class="count">{{ $c['ready'] }}</span>@endif</a>
    @else
      <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
      <a href="{{ route('admin.flags') }}" class="{{ request()->routeIs('admin.flags') ? 'active' : '' }}">Flags @if (!empty($c['flags']))<span class="count">{{ $c['flags'] }}</span>@endif</a>
      <a href="{{ route('admin.items') }}" class="{{ request()->routeIs('admin.items*') ? 'active' : '' }}">Items</a>
      <a href="{{ route('admin.staff') }}" class="{{ request()->routeIs('admin.staff*') ? 'active' : '' }}">Staff</a>
      <a href="{{ route('admin.customers') }}" class="{{ request()->routeIs('admin.customers*') ? 'active' : '' }}">Customers</a>
      <a href="{{ route('admin.requests') }}" class="{{ request()->routeIs('admin.requests*') ? 'active' : '' }}">All requests</a>
      <a href="{{ route('staff.payments') }}" class="{{ request()->routeIs('staff.payments') ? 'active' : '' }}">Payments to verify @if (!empty($c['proofs']))<span class="count">{{ $c['proofs'] }}</span>@endif</a>
      <a href="{{ route('staff.ready') }}" class="{{ request()->routeIs('staff.ready') ? 'active' : '' }}">Ready to place @if (!empty($c['ready']))<span class="count">{{ $c['ready'] }}</span>@endif</a>
      <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings') ? 'active' : '' }}">Settings</a>
      <a href="{{ route('admin.audit') }}" class="{{ request()->routeIs('admin.audit') ? 'active' : '' }}">Audit log</a>
    @endif
  </nav>
  <div class="who">
    {{ auth()->user()->name }}<br>
    <small>{{ ucfirst(auth()->user()->role) }}</small><br>
    <a href="{{ route('account.edit') }}">Account settings</a>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn small">Log out</button></form>
  </div>
</aside>
@endauth

<main>
  @guest
    <a class="guest-brand" href="{{ route('login') }}"><img src="{{ asset('images/envici-logo.png') }}" alt="ENVICI"></a>
  @endguest

  {{-- Success message and validation errors --}}
  @if (session('status'))
    <div class="alert ok" role="status">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert err" role="alert">
      <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  @yield('content')
</main>

{{-- Shared confirmation popup used by forms with data-confirm --}}
<dialog id="confirm-dialog">
  <p data-confirm-text></p>
  <div class="actions">
    <button type="button" class="btn primary" data-confirm-ok>Continue</button>
    <button type="button" class="btn" data-confirm-cancel>Go back</button>
  </div>
</dialog>

<script src="{{ asset('js/envici.js') }}"></script>
</body>
</html>
