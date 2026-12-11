@extends('layouts.app')
@section('title', 'Account settings')
@section('content')
<h1>Account settings</h1>
<form method="post" action="{{ route('account.update') }}" class="card stack" style="max-width:32rem">
  @csrf
  @method('PUT')
  <label>Full name <input type="text" name="name" value="{{ old('name', $user->name) }}" required></label>
  <label>Email address <input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
  <h3>Change password</h3>
  <p class="hint">Leave these blank to keep your current password.</p>
  <label>Current password <input type="password" name="current_password" autocomplete="current-password"></label>
  <label>New password <input type="password" name="password" autocomplete="new-password"></label>
  <label>Confirm new password <input type="password" name="password_confirmation" autocomplete="new-password"></label>
  <div class="actions"><button class="btn primary">Save changes</button></div>
</form>
@endsection
