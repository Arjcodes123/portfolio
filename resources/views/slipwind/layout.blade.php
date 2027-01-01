<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title') | {{ $game['name'] }}</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/site.css?v=6">
<style>
  .pay { max-width: 640px; padding-top: clamp(40px, 7vh, 80px); padding-bottom: 80px; }
  .pay h1 { margin: 0 0 14px; }
  .pay .box { border: 1px solid rgba(128,128,128,.35); border-radius: 16px; padding: 22px; margin: 22px 0; }
  .pay .details { white-space: pre-line; font-weight: 600; line-height: 1.9; overflow-wrap: anywhere; user-select: all; }
  .pay label { display: block; font-weight: 600; margin: 16px 0 6px; }
  .pay input[type=email], .pay input[type=file] { width: 100%; box-sizing: border-box; padding: 13px; font: inherit; color: inherit; background: transparent; border: 1px solid rgba(128,128,128,.55); border-radius: 10px; }
  .pay .btn { border: 0; cursor: pointer; margin-top: 22px; font: inherit; font-weight: 600; }
  .pay .hp { position: absolute; left: -9999px; }
  .pay .errors { color: #c0392b; font-weight: 600; }
</style>
</head>
<body>
<main class="shell pay">
  @yield('body')
  <p style="margin-top:36px"><a href="{{ $game['page'] }}">About {{ $game['name'] }}</a> &nbsp; <a href="{{ $game['play'] }}">Back to the game</a> &nbsp; <a href="/privacy.html">Privacy</a></p>
</main>
@yield('scripts')
</body>
</html>
