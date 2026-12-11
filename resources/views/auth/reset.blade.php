@extends('layouts.app')
@section('title', 'Choose a new password')
@section('content')
<div class="auth-card">
  <h1>Choose a new password</h1>
  <form method="post" action="{{ route('password.update') }}" class="stack">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label>Email address <input type="email" name="email" value="{{ old('email', $email) }}" required></label>
    <label>New password <span class="hint">At least 8 characters</span> <input type="password" name="password" required autocomplete="new-password"></label>
    <label>Confirm new password <input type="password" name="password_confirmation" required autocomplete="new-password"></label>
    <button class="btn primary">Save new password</button>
  </form>
</div>
@endsection
