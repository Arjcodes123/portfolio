/* Players' accounts for the games: signing in with a code sent by email, and the career kept on this site.
   A page loads it with <script src="/js/account.js" data-game="slipwind" data-name="Slipwind" data-ink="#0e1a24" data-hot="#ff6a3d">.
   The game then uses window.arjAccount:
     on(f)            f(text) is called with the state as JSON whenever it changes, and at once with the last one
     open(why)        shows the box: "save", "paid" or "have"
     push(save, reset) sends a save; only the newest waiting one is sent
     took()           the game has taken over the save it was last told about
   Saves wait for a moment so that a burst is sent once, and leave at once when the page is closed. Nothing here runs on a timer. */
(function () {
  'use strict';
  var tag = document.currentScript, game = tag.dataset.game, name = tag.dataset.name || 'the game';
  var ink = tag.dataset.ink || '#14202a', hot = tag.dataset.hot || '#ff7a45';
  var me = null, mark = {}, last = null, listener = null, waiting = null, busy = false, timer = 0, box = null, back = null;

  function read(k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } }
  function write(k, v) { try { v === null ? localStorage.removeItem(k) : localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function order() { try { return localStorage.getItem(game + '_order') || ''; } catch (e) { return ''; } }
  function post(what, body, leaving) {
    return fetch('/player/' + what, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body), keepalive: !!leaving })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j.status = r.status; return j; }); });
  }

  /* mark: which version of whose career this browser's own copy comes from */
  function setMark(rev) { mark = { rev: rev, email: me ? me.email : '' }; write('arj_rev_' + game, mark); }
  function mine() { return me && mark.email === me.email; }

  function tell(s) { last = s; if (listener) listener(JSON.stringify(s)); }
  function state(kind, j) {
    j = j || {};
    return { kind: kind, email: me ? me.email : '', code: j.code || '', paid: !!(j.paid || j.code), save: j.save || null, rev: j.rev || 0, forced: (j.forced || 0) > (mine() ? mark.rev || 0 : 0),
      base: mine() ? mark.rev || 0 : 0, progress: j.progress || 0, other: !!(me && mark.email && mark.email !== me.email) };
  }
  function signedOut(why) { me = null; write('arj_player', null); tell(state(why)); }
  function signedIn(j) { me = { key: j.key, email: j.email }; write('arj_player', me); return load(); }

  function load() {
    if (!me) { tell(state('out')); return Promise.resolve(); }
    return post('load', { key: me.key, game: game, order: order() }).then(function (j) {
      if (j.ok) tell(state('in', j));
      else if (j.status === 401) signedOut('expired');
      else tell(state('offline'));
    }, function () { tell(state('offline')); });
  }

  function send(leaving) {
    clearTimeout(timer);
    if (!me || !waiting || (busy && !leaving)) return;
    var w = waiting; waiting = null; busy = true;
    post('save', { key: me.key, game: game, save: w.save, base: mine() ? mark.rev || 0 : 0, reset: w.reset, at: w.at }, leaving).then(function (j) {
      busy = false;
      if (j.ok && !j.save) { setMark(j.rev); tell(state('saved', j)); }
      else if (j.ok) { waiting = null; tell(state('in', j)); }      /* another device is further on: the game decides */
      else if (j.status === 401) signedOut('expired');
      else if (j.status === 429 || j.status >= 500) { waiting = waiting || w; tell(state('offline')); return; }
      if (waiting) send();
    }, function () { busy = false; waiting = waiting || w; tell(state('offline')); });
  }
  addEventListener('pagehide', function () { send(true); });
  document.addEventListener('visibilitychange', function () { if (document.hidden) send(true); });
  addEventListener('online', function () { if (waiting) send(); else if (last && last.kind === 'offline') load(); });

  /* ---- the box */
  function el(t, css, text) { var e = document.createElement(t); if (css) e.className = css; if (text) e.textContent = text; return e; }
  function shut() { if (box) { box.remove(); box = null; removeEventListener('keydown', esc, true); if (back && back.focus) back.focus(); } }
  function esc(e) { if (e.key === 'Escape') { e.stopPropagation(); shut(); } }
  function sheet(title, lines) {
    if (!box) {
      if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen().catch(function () {});
      back = document.activeElement; box = el('div', 'arj-box'); box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
      ['keydown', 'keyup', 'keypress', 'mousedown', 'mouseup', 'touchstart', 'touchmove', 'touchend', 'wheel'].forEach(function (k) { box.addEventListener(k, function (e) { if (e.key !== 'Escape') e.stopPropagation(); }); });
      addEventListener('keydown', esc, true); document.body.appendChild(box);
    }
    box.textContent = ''; box.setAttribute('aria-label', title);
    var f = el('form'); f.noValidate = true; f.appendChild(el('h2', '', title));
    lines.forEach(function (t) { if (t) f.appendChild(el('p', '', t)); });
    box.appendChild(f); return f;
  }
  function field(f, label, set) { var l = el('label', '', label), i = el('input'); for (var k in set) i.setAttribute(k, set[k]); l.appendChild(i); f.appendChild(l); return i; }
  function foot(f, main, other, act) {
    var n = el('p', 'arj-note'); n.setAttribute('role', 'alert'); f.appendChild(n);
    var r = el('div', 'arj-row'), b = el('button', 'arj-main', main), o = el('button', '', other); b.type = 'submit'; o.type = 'button'; r.appendChild(b); r.appendChild(o); f.appendChild(r);
    f.addEventListener('submit', function (e) { e.preventDefault(); if (b.disabled) return; n.textContent = ''; act(n, function (on) { b.disabled = on; b.textContent = on ? 'One moment' : main; }); });
    return o;
  }
  var WHY = {
    save: ['Keep your career safe', 'Right now it is only on this device, and clearing the browser would delete it.', 'Type your email and your career is kept with us. It comes back on any phone or computer. No password.'],
    paid: ['Already paid?', 'Type the email address you paid with. Your full game opens here, with your career.', ''],
    have: ['Bring your career back', 'Type the email address you saved it with.', '']
  };
  function ask(why) {
    var w = WHY[why] || WHY.save, f = sheet(w[0], [w[1], w[2]]);
    var i = field(f, 'Your email', { type: 'email', name: 'email', autocomplete: 'email', inputmode: 'email', maxlength: 190 });
    foot(f, 'Send me a code', 'Later', function (note, wait) {
      var mail = i.value.trim().toLowerCase(); if (!/^\S+@\S+\.\S+$/.test(mail)) { note.textContent = 'That does not look like an email address.'; i.focus(); return; }
      wait(true);
      post('code', { email: mail }).then(function (j) { wait(false); if (j.ok) code(mail, why); else note.textContent = j.why || 'That did not work. Try again in a minute.'; },
        function () { wait(false); note.textContent = 'No connection. Check your internet and try again.'; });
    }).addEventListener('click', shut);
    i.focus();
  }
  function code(mail, why) {
    var f = sheet('Check your email', ['We sent six numbers to ' + mail + '. Nothing there? Look in the spam folder.']);
    var i = field(f, 'The code', { type: 'text', name: 'code', autocomplete: 'one-time-code', inputmode: 'numeric', maxlength: 9 });
    foot(f, 'Sign in', 'Change email', function (note, wait) {
      wait(true);
      post('enter', { email: mail, code: i.value }).then(function (j) {
        if (!j.ok) { wait(false); note.textContent = j.why || 'That did not work. Try again in a minute.'; i.select(); return; }
        return signedIn(j).then(function () { done(why); });
      }).catch(function () { wait(false); note.textContent = 'No connection. Check your internet and try again.'; });
    }).addEventListener('click', function () { ask(why); });
    i.focus();
  }
  function done(why) {
    if (!me || !last || last.kind === 'offline') { account(); return; }
    var paid = last.paid ? 'Your full game is open.' : why === 'paid' ? 'No approved payment with this address yet. If you have just paid, wait for the approval email. If you paid with another address, sign out and use that one.' : '';
    foot(sheet('You are in', ['Your career is kept under ' + me.email + '. Use the same address on any other device.', paid]), 'Play', 'Sign out', function () { shut(); }).addEventListener('click', out);
  }
  function account() {
    var off = last && last.kind === 'offline';
    foot(sheet('Your account', ['Signed in as ' + me.email + '.', off ? 'There is no connection right now. Your career is safe on this device and is sent as soon as you are back online.' : 'Your career is saved after every race and every purchase.']), 'Close', 'Sign out', function () { shut(); }).addEventListener('click', out);
  }
  function out() { send(true); post('leave', { key: me ? me.key : '' }).catch(function () {}); signedOut('out'); shut(); }

  var css = el('style');
  css.textContent = '.arj-box{position:fixed;inset:0;z-index:120;display:flex;overflow:auto;padding:16px;background:#000a;font:400 17px/1.45 system-ui,sans-serif;color:#f4efe6;-webkit-user-select:text;user-select:text}'
    + '.arj-box form{margin:auto;width:min(460px,100%);box-sizing:border-box;padding:24px 26px 26px;background:' + ink + ';border-left:6px solid ' + hot + '}'
    + '.arj-box h2{margin:0 0 8px;font-size:25px;line-height:1.15}.arj-box p{margin:0 0 10px;color:#f4efe6d9}.arj-box label{display:block;margin-top:14px;font-weight:600}'
    + '.arj-box input{display:block;width:100%;box-sizing:border-box;margin-top:6px;padding:12px;border:2px solid #f4efe655;border-radius:0;background:#0004;color:#fff;font:400 18px system-ui,sans-serif}'
    + '.arj-box input:focus{outline:0;border-color:' + hot + '}.arj-box .arj-note{min-height:1.45em;margin:10px 0;color:#ffc27a}.arj-row{display:flex;flex-wrap:wrap;gap:10px}'
    + '.arj-row button{padding:12px 20px;border:2px solid #f4efe655;border-radius:0;background:none;color:#f4efe6;font:600 17px system-ui,sans-serif;cursor:pointer}.arj-row .arj-main{border-color:' + hot + ';background:' + hot + ';color:#16110d}'
    + '.arj-row button:focus-visible{outline:3px solid #fff;outline-offset:2px}.arj-row button:disabled{opacity:.6}';
  document.head.appendChild(css);

  window.arjAccount = {
    on: function (f) { listener = f; if (last) f(JSON.stringify(last)); },
    open: function (why) { if (me) account(); else ask(why); },
    push: function (save, reset) { waiting = { save: save, reset: !!reset || !!(waiting && waiting.reset), at: Date.now() }; clearTimeout(timer); if (me) timer = setTimeout(send, 1200); },
    took: function () { if (last && me) setMark(last.rev); },
    load: load, signedIn: function () { return !!me; }
  };

  /* ---- start: the link from the approval email opens the game and signs the buyer in */
  me = read('arj_player'); if (!me || !me.key || !me.email) me = null;
  mark = read('arj_rev_' + game) || {};
  var u = new URL(location.href), t = u.searchParams.get('unlock') || '', m = u.searchParams.get('mail') || '';
  if (/^[A-Za-z0-9]{40}$/.test(t)) { try { localStorage.setItem(game + '_order', t); } catch (e) {} }
  if (t || m) { u.searchParams.delete('unlock'); u.searchParams.delete('mail'); history.replaceState(null, '', u); }
  if (m && !me) post('link', { order: t, mail: m }).then(function (j) { return j.ok ? signedIn(j) : load(); }, load); else load();
})();
