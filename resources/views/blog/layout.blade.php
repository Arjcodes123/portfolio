<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="/assets/consent.js?v=2"></script>
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PPQWWQJ9"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
<meta property="og:title" content="{{ $ogTitle ?? $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:image" content="{{ $image ?? 'https://arjcodes.com/assets/share.png' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/site.css?v=6">
<link rel="stylesheet" href="/assets/blog.css?v=1">
@isset($schema)
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endisset
</head>
<body>
<a class="skip" href="#main">Skip to content</a>

<header class="masthead">
  <div class="shell masthead-in">
    <a class="wordmark" href="/">Abdul Rehman <span>Javaid</span></a>
    <button class="burger" aria-label="Open menu" aria-expanded="false" aria-controls="nav"><span></span></button>
    <nav class="nav" id="nav" aria-label="Main">
      <a href="/work.html">Work</a>
      <a href="/games.html">Games</a>
      <a href="/about.html">About</a>
      <a href="/blog" aria-current="page">Blog</a>
      <a href="/contact.html">Contact</a>
      <a class="nav-cta" href="/contact.html">Taking work</a>
    </nav>
  </div>
</header>

<main id="main">
@yield('content')
</main>

<footer class="colophon">
  <div class="shell colophon-in">
    <span>&copy; <span data-year>{{ date('Y') }}</span> Abdul Rehman Javaid</span>
    <span class="colophon-links">
      <a href="https://github.com/Arjcodes123" target="_blank" rel="noopener">GitHub</a>
      <a href="https://www.linkedin.com/in/arjcodes/" target="_blank" rel="noopener">LinkedIn</a>
      <a href="https://wa.me/923213033907" target="_blank" rel="noopener">WhatsApp</a>
    </span>
    <span class="colophon-links"><a href="/privacy.html">Privacy</a><a href="/terms.html">Terms</a><button type="button" data-cookie-settings>Cookie settings</button></span>
    <span>Hand built. No template, no page builder.</span>
  </div>
</footer>

<script src="/assets/site.js?v=3"></script>
<a class="wa-float" href="https://wa.me/923213033907?text=Hi%20Abdul%2C%20I%20found%20your%20site." target="_blank" rel="noopener" aria-label="Message me on WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35M12.05 21.79h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.88 9.9-9.88a9.83 9.83 0 0 1 7 2.9 9.83 9.83 0 0 1 2.89 7c0 5.45-4.44 9.87-9.9 9.87m8.42-18.3A11.8 11.8 0 0 0 12.05 0C5.5 0 .16 5.33.16 11.89c0 2.1.55 4.14 1.59 5.94L.06 24l6.31-1.65a11.9 11.9 0 0 0 5.68 1.44h.01c6.55 0 11.89-5.33 11.89-11.89 0-3.18-1.24-6.16-3.48-8.41"/></svg></a>
</body>
</html>
