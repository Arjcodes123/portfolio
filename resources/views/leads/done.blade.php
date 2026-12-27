<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $errors_ ? 'Not sent' : 'Sent' }} | Abdul Rehman Javaid</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/site.css?v=5">
</head>
<body>
<main class="shell" style="max-width:640px;padding-top:clamp(60px,12vh,120px);padding-bottom:100px">
  @if ($errors_)
    <h1 class="display h-md">Not sent yet</h1>
    @foreach ($errors_ as $error)
      <p>{{ $error }}</p>
    @endforeach
    <p style="margin-top:28px"><a class="btn" href="javascript:history.back()">Go back and fix it</a></p>
  @else
    <h1 class="display h-md">Sent. Thank you.</h1>
    <p>{{ $kind === 'updates' ? 'I will email you when there is something new in Slipwind.' : 'I read every message and reply by hand.' }}</p>
    <p style="margin-top:28px"><a class="btn" href="/">Back to the site</a></p>
  @endif
</main>
</body>
</html>
