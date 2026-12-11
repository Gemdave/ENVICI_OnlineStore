@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
<div class="auth-card">
  <h1>Reset your password</h1>
  <form method="post" action="{{ route('password.email') }}" class="stack">
    @csrf
    <label>Email address <input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    <button class="btn primary">Send reset link</button>
  </form>
  <p><a href="{{ route('login') }}">Back to log in</a></p>
</div>
@endsection
