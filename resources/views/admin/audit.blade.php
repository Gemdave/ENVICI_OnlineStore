@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
<h1>Audit log</h1>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Details</th></tr></thead>
    <tbody>
      @forelse ($logs as $log)
        <tr>
          <td>{{ $log->created_at?->format('j M Y, H:i:s') }}</td>
          <td>{{ $log->user?->name ?? 'System' }}</td>
          <td>{{ $log->action }}</td>
          <td>{{ $log->subject_type }} {{ $log->subject_id ? '#'.$log->subject_id : '' }}</td>
          <td><small>{{ $log->details }}</small></td>
        </tr>
      @empty
        <tr><td colspan="5">Nothing has been recorded yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $logs->links() }}

<h2>Recent emails sent</h2>
<div class="table-wrap">
  <table class="grid">
    <thead><tr><th>When</th><th>To</th><th>Subject</th></tr></thead>
    <tbody>
      @forelse ($mails as $m)
        <tr><td>{{ $m->created_at?->format('j M Y, H:i') }}</td><td>{{ $m->to_address }}</td><td>{{ $m->subject }}</td></tr>
      @empty
        <tr><td colspan="3">No emails have been sent yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
