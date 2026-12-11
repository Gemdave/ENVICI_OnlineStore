@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="auth-card">
  <h1>Create your account</h1>
  <form method="post" action="{{ route('register') }}" class="stack">
    @csrf
    <label>Full name <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"></label>
    <label>Email address <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
    <label>Phone number <span class="hint">Optional</span> <input type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel"></label>
    <label>Password <span class="hint">At least 8 characters</span> <input type="password" name="password" required autocomplete="new-password"></label>
    <label>Confirm password <input type="password" name="password_confirmation" required autocomplete="new-password"></label>
    <button class="btn primary">Create account</button>
  </form>
  <p>Already registered? <a href="{{ route('login') }}">Log in</a></p>
</div>
@endsection
