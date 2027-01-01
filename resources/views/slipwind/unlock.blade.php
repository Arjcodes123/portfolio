@extends('slipwind.layout')
@section('title', 'Unlock the full game')
@section('body')
  <h1 class="display h-md">Unlock the full game</h1>
  <p class="lede">{{ $game['name'] }}: {{ $game['price'] }}, paid once. {{ $game['full'] }} No adverts.</p>

  @if ($pay === '')
    <div class="box">Payments are not open yet. Please check back soon.</div>
  @else
    <div class="box">
      <strong>1. Send {{ $game['price'] }} to this account</strong>
      <p class="details">{{ $pay }}</p>
    </div>
    <form class="box" method="post" action="{{ $game['unlock'] }}" enctype="multipart/form-data">
      <strong>2. Send the screenshot here</strong>
      @foreach ($errors_ as $e)<p class="errors">{{ $e }}</p>@endforeach
      <label for="email">Your email</label>
      <input id="email" type="email" name="email" value="{{ $email }}" required maxlength="190" autocomplete="email">
      <label for="shot">Screenshot of the payment</label>
      <input id="shot" type="file" name="screenshot" accept="image/jpeg,image/png,image/webp" required>
      <input type="hidden" name="player" id="player">
      <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <button class="btn" type="submit">Send</button>
    </form>
    <p>I check each payment by hand. Once it is approved, you get an email with a link that opens the full game. Use an address you can open.</p>
  @endif
  <script>
    /* Signed in to the game? Then the purchase goes to that player. */
    try {
      var who = JSON.parse(localStorage.getItem('arj_player') || 'null'), mail = document.getElementById('email');
      if (who && mail) { document.getElementById('player').value = who.key; if (!mail.value) mail.value = who.email; }
    } catch (e) {}
    /* Already sent one from this browser? Offer the way back to it. */
    try {
      var t = localStorage.getItem(@json($game['slug'].'_order'));
      if (t && /^[A-Za-z0-9]{40}$/.test(t)) document.currentScript.insertAdjacentHTML('beforebegin', '<p><a href="/' + @json($game['slug'] === 'slipwind' ? 'slipwind' : 'games') + '/order/' + t + '">See your earlier payment</a></p>');
    } catch (e) {}
  </script>
@endsection

{{-- Counted like the public pages. The order page is left out: its address is the buyer's private key. --}}
@section('scripts')
<script src="/js/track.js?v=2" defer></script>
@endsection
