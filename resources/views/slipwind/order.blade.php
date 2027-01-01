@extends('slipwind.layout')
@section('title', 'Your payment')
@section('body')
  @if ($order->status === 'approved')
    <h1 class="display h-md">Unlocked</h1>
    <p class="lede">Your payment is confirmed. Thank you.</p>
    <p><a class="btn" href="{{ $game['play'] }}?unlock={{ $order->token }}">Play the full game</a></p>
  @elseif ($order->status === 'rejected')
    <h1 class="display h-md">Not confirmed</h1>
    <p class="lede">{{ $order->note }}</p>
    <p>If you did pay, <a href="{{ $game['unlock'] }}">send the screenshot again</a> or write to <a href="mailto:arj@arjcodes.com">arj@arjcodes.com</a>.</p>
  @else
    <h1 class="display h-md">Got your screenshot</h1>
    <p class="lede">I check each payment by hand. This page updates by itself, and you will get an email.</p>
    <p>You can keep playing the free part meanwhile.</p>
    <script>setTimeout(function () { location.reload(); }, 60000);</script>
  @endif
  <script>try { localStorage.setItem(@json($game['slug'].'_order'), @json($order->token)); } catch (e) {}</script>
@endsection
