@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="auth-card">
  <h1>Log in</h1>
  <form method="post" action="{{ route('login') }}" class="stack">
    @csrf
    <label>Email address
      <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
    <button class="btn primary">Log in</button>
  </form>
  <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
  <p>New customer? <a href="{{ route('register') }}">Create an account</a></p>
</div>
@endsection
