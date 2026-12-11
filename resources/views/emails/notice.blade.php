{{-- Shared HTML template for every notification email --}}
<!doctype html>
<html>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1c2733; background: #f3f5f7; padding: 24px;">
  <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #d6dce4; padding: 24px;">
    <p style="font-weight: bold; letter-spacing: 2px; margin: 0 0 16px;">ENVICI</p>
    <h2 style="margin: 0 0 16px; font-size: 18px;">{{ $mailSubject }}</h2>
    @foreach ($lines as $line)
      <p style="margin: 0 0 10px; line-height: 1.5;">{{ $line }}</p>
    @endforeach
    @if ($actionUrl)
      <p style="margin: 20px 0 0;">
        <a href="{{ $actionUrl }}" style="background: #0a6c74; color: #ffffff; padding: 10px 18px; text-decoration: none; border-radius: 4px; display: inline-block;">{{ $actionLabel ?: 'Open' }}</a>
      </p>
    @endif
  </div>
</body>
</html>
