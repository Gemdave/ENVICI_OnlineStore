{{-- Preview of an uploaded design file (picture, or a download link for other types) --}}
@if ($file)
  @if ($file->isImage())
    <a href="{{ route('files.design', $file) }}" target="_blank" rel="noopener"><img class="thumb" src="{{ route('files.design', $file) }}" alt="Design: {{ $file->original_name }}"></a>
  @else
    <a href="{{ route('files.design', $file) }}">{{ $file->original_name }}</a>
  @endif
@else
  <span class="muted">No print design</span>
@endif
