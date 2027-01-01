/* Fetches a game's big files quietly while its page is being read, so Play starts sooner.
   Not on data saver or a slow connection. The file names come from the game's own page. */
addEventListener("load", function () {
  var c = navigator.connection || {}, a = document.querySelector('a[href^="/play/"]');
  if (!a || c.saveData || /2g|3g/.test(c.effectiveType || "")) return;
  setTimeout(function () {
    fetch(a.getAttribute("href"), { priority: "low" }).then(function (r) { return r.ok ? r.text() : ""; }).then(function (t) {
      var base = new URL(a.getAttribute("href"), location.href), all = location.pathname !== "/games";
      (t.match(/<link rel="preload" href="[^"]+" as="fetch"/g) || []).forEach(function (l) {
        var u = l.split('"')[3];
        if (all || u.indexOf("/play/engine/") === 0) {
          var k = document.createElement("link");      // a prefetch goes on after Play is pressed
          k.rel = "prefetch"; k.as = "fetch"; k.crossOrigin = "anonymous"; k.href = new URL(u, base).href;
          document.head.appendChild(k);
        }
      });
    }).catch(function () {});
  }, 1500);
});
