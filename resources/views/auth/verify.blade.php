@extends('layouts.app')
@section('title', 'Verify your email')
@section('content')
<div class="auth-card">
  <h1>Check your email</h1>
  <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open it to activate your account.</p>
  <p class="muted">On the local demo, emails are written to <code>storage/logs/laravel.log</code>.</p>
  <form method="post" action="{{ route('verification.send') }}" class="actions">
    @csrf
    <button class="btn primary">Send the link again</button>
  </form>
  <form method="post" action="{{ route('logout') }}" class="actions">
    @csrf
    <button class="btn">Log out</button>
  </form>
</div>
@endsection
