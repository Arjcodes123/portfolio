/* Cookie consent and Google Analytics settings.
   Loaded in <head> before the Google tag, so the defaults below apply first.
   Until a visitor accepts, Google gets cookieless counts only (Consent Mode). */
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}

(function () {
  "use strict";
  var KEY = "arj-consent";
  var saved = null;
  try { saved = localStorage.getItem(KEY); } catch (e) {}

  /* This site shows no adverts, so the advertising permissions stay off for everyone. */
  gtag("consent", "default", {
    analytics_storage: saved === "yes" ? "granted" : "denied",
    ad_storage: "denied",
    ad_user_data: "denied",
    ad_personalization: "denied"
  });
  gtag("set", "allow_google_signals", false);

  function dropCookies() {
    var host = location.hostname.replace(/^www\./, "");
    document.cookie.split(";").forEach(function (c) {
      var name = c.split("=")[0].trim();
      if (name.indexOf("_ga") !== 0) return;
      ["", "; domain=" + host, "; domain=." + host].forEach(function (d) {
        document.cookie = name + "=; max-age=0; path=/" + d;
      });
    });
  }

  function choose(yes, box) {
    try { localStorage.setItem(KEY, yes ? "yes" : "no"); } catch (e) {}
    saved = yes ? "yes" : "no";
    gtag("consent", "update", { analytics_storage: yes ? "granted" : "denied" });
    if (!yes) dropCookies();
    gtag("event", "cookie_choice", { choice: saved });
    box.remove();
  }

  function ask() {
    var old = document.querySelector(".consent");
    if (old) { old.querySelector("button").focus(); return; }
    var box = document.createElement("section");
    box.className = "consent";
    box.setAttribute("aria-label", "Cookie choice");
    box.innerHTML =
      '<p><strong>Can I count your visit with cookies?</strong> ' +
      'I use Google Analytics to see which pages get read. If you decline, no analytics cookies are set ' +
      'and Google only receives basic cookieless signals. <a href="/privacy.html">Privacy policy</a></p>' +
      '<div class="consent-btns"><button type="button" data-choice="no">Decline</button>' +
      '<button type="button" data-choice="yes">Accept cookies</button></div>';
    box.addEventListener("click", function (e) {
      var b = e.target.closest("button[data-choice]");
      if (b) choose(b.getAttribute("data-choice") === "yes", box);
    });
    document.body.appendChild(box);
  }

  document.addEventListener("DOMContentLoaded", function () {
    if (saved !== "yes" && saved !== "no") ask();
    document.querySelectorAll("[data-cookie-settings]").forEach(function (el) {
      el.addEventListener("click", ask);
    });
  });
})();
