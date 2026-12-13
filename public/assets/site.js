/* =========================================================
   Abdul Rehman Javaid
   Shared behaviour. No dependencies, no build step.
   ========================================================= */
(function () {
  "use strict";

  var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var hasIO = "IntersectionObserver" in window;

  function formatNumber(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  }

  /* Analytics events. Google's own measurement covers page views, scrolling and outbound links. */
  document.addEventListener("click", function (e) {
    if (typeof window.gtag !== "function") return;
    var el = e.target.closest("a, button");
    if (!el) return;
    var href = el.getAttribute("href") || "";
    var method = /wa\.me/.test(href) ? "whatsapp" : /^mailto:/.test(href) ? "email" :
      /linkedin\.com/.test(href) ? "linkedin" : /github\.com/.test(href) ? "github" : "";
    if (method) window.gtag("event", "contact_click", { method: method, page: location.pathname });
    var project = el.matches(".card, .panel, .tile") &&
      (el.getAttribute("data-project") || (el.querySelector("h3, .panel-name") || {}).textContent);
    if (project) window.gtag("event", "project_click", { project: project.trim() });
    if (el.matches(".btn")) window.gtag("event", "cta_click", { label: el.textContent.trim().slice(0, 60) });
    if (el.matches(".filter")) window.gtag("event", "work_filter", { filter: el.getAttribute("data-filter") });
  });

  /* The stacked work cards must share one height, or a tall card's title
     shows above the next one as the stack scrolls away. */
  var cards = document.querySelectorAll(".stack .card");
  if (cards.length) {
    var level = function () {
      cards.forEach(function (c) { c.style.height = ""; });
      if (window.innerWidth <= 900) return;
      var tallest = Math.max.apply(null, Array.prototype.map.call(cards, function (c) { return c.offsetHeight; }));
      cards.forEach(function (c) { c.style.height = tallest + "px"; });
    };
    level();
    window.addEventListener("resize", level);
    if (document.fonts) document.fonts.ready.then(level);
  }

  /* Year stamp */
  document.querySelectorAll("[data-year]").forEach(function (el) {
    el.textContent = new Date().getFullYear();
  });

  /* Masthead border once scrolled */
  var masthead = document.querySelector(".masthead");
  if (masthead) {
    var setStuck = function () { masthead.classList.toggle("is-stuck", window.scrollY > 8); };
    setStuck();
    window.addEventListener("scroll", setStuck, { passive: true });
  }

  /* Mobile navigation */
  var burger = document.querySelector(".burger");
  var nav = document.querySelector(".nav");
  if (burger && nav) {
    burger.addEventListener("click", function () {
      var open = burger.getAttribute("aria-expanded") === "true";
      burger.setAttribute("aria-expanded", String(!open));
      nav.classList.toggle("is-open", !open);
    });
    nav.addEventListener("click", function (e) {
      if (e.target.tagName === "A") {
        burger.setAttribute("aria-expanded", "false");
        nav.classList.remove("is-open");
      }
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        burger.setAttribute("aria-expanded", "false");
        nav.classList.remove("is-open");
      }
    });
  }

  /* Reveal on scroll */
  var revealables = document.querySelectorAll(".mask, .rise, .wipe, .plot");
  if (reduced || !hasIO) {
    revealables.forEach(function (el) { el.classList.add("in"); });
    document.querySelectorAll("[data-count]").forEach(function (el) {
      el.textContent = formatNumber(Number(el.getAttribute("data-count")));
    });
  } else {
    var revealer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        var wait = Number(el.getAttribute("data-delay") || 0);
        setTimeout(function () { el.classList.add("in"); }, wait);
        revealer.unobserve(el);
      });
    }, { threshold: 0.14, rootMargin: "0px 0px -6% 0px" });
    revealables.forEach(function (el) {
      if (!el.hasAttribute("data-open")) revealer.observe(el);
    });
  }

  /* Opening sequence, not scroll dependent */
  document.querySelectorAll("[data-open]").forEach(function (el, i) {
    if (reduced) { el.classList.add("in"); return; }
    setTimeout(function () { el.classList.add("in"); }, 120 + i * 120);
  });

  /* Number counters */
  if (!reduced && hasIO) {
    var counters = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        counters.unobserve(el);
        var target = Number(el.getAttribute("data-count"));
        var decimals = Number(el.getAttribute("data-decimals") || 0);
        var t0 = null;
        var step = function (now) {
          if (t0 === null) t0 = now;
          var p = Math.min((now - t0) / 1600, 1);
          var value = target * (1 - Math.pow(1 - p, 4));
          el.textContent = decimals ? value.toFixed(decimals) : formatNumber(Math.round(value));
          if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      });
    }, { threshold: 0.4 });
    document.querySelectorAll("[data-count]").forEach(function (el) { counters.observe(el); });
  }

  /* Plots: real data drawn as SVG, animated on entry */
  var SVG_NS = "http://www.w3.org/2000/svg";
  function make(tag, attrs) {
    var node = document.createElementNS(SVG_NS, tag);
    Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
    return node;
  }

  document.querySelectorAll(".plot[data-values]").forEach(function (plot, plotIndex) {
    var values = plot.getAttribute("data-values").split(",").map(Number);
    if (!values.length) return;

    var W = 1000, H = 300, padL = 4, padR = 4, padT = 26, padB = 34;
    var max = Math.max.apply(null, values);
    var innerW = W - padL - padR;
    var innerH = H - padT - padB;

    var points = values.map(function (v, i) {
      return [padL + (i / (values.length - 1)) * innerW, padT + innerH - (v / max) * innerH];
    });

    /* Catmull-Rom smoothing keeps the curve faithful to the data */
    function pathFrom(pts) {
      var d = "M" + pts[0][0].toFixed(2) + "," + pts[0][1].toFixed(2);
      for (var i = 0; i < pts.length - 1; i++) {
        var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
        d += "C" + (p1[0] + (p2[0] - p0[0]) / 6).toFixed(2) + "," + (p1[1] + (p2[1] - p0[1]) / 6).toFixed(2) +
             " " + (p2[0] - (p3[0] - p1[0]) / 6).toFixed(2) + "," + (p2[1] - (p3[1] - p1[1]) / 6).toFixed(2) +
             " " + p2[0].toFixed(2) + "," + p2[1].toFixed(2);
      }
      return d;
    }

    var line = pathFrom(points);
    var area = line + "L" + points[points.length - 1][0].toFixed(2) + "," + (padT + innerH) +
               "L" + points[0][0].toFixed(2) + "," + (padT + innerH) + "Z";

    var svg = make("svg", {
      viewBox: "0 0 " + W + " " + H,
      preserveAspectRatio: "none",
      role: "img",
      "aria-label": plot.getAttribute("data-alt") || "Data plot"
    });
    svg.style.height = "clamp(180px, 30vh, 300px)";

    var gradId = "limeFade" + plotIndex;
    var defs = make("defs", {});
    var grad = make("linearGradient", { id: gradId, x1: "0", y1: "0", x2: "0", y2: "1" });
    grad.appendChild(make("stop", { offset: "0%", "stop-color": "#C9F25A", "stop-opacity": ".38" }));
    grad.appendChild(make("stop", { offset: "100%", "stop-color": "#C9F25A", "stop-opacity": "0" }));
    defs.appendChild(grad);
    svg.appendChild(defs);

    [0, 0.5, 1].forEach(function (f) {
      var y = padT + innerH * f;
      svg.appendChild(make("line", { x1: padL, y1: y, x2: W - padR, y2: y, class: "grid-line" }));
    });

    svg.appendChild(make("path", { d: area, class: "series-fill", fill: "url(#" + gradId + ")" }));
    var stroke = make("path", { d: line, class: "series", "vector-effect": "non-scaling-stroke" });
    svg.appendChild(stroke);

    var peak = points[values.indexOf(max)];
    svg.appendChild(make("circle", { cx: peak[0], cy: peak[1], r: 4, class: "marker" }));
    var peakLabel = make("text", { x: Math.min(peak[0], W - 90), y: Math.max(peak[1] - 14, 14), class: "marker-label marker" });
    peakLabel.textContent = "peak " + max;
    svg.appendChild(peakLabel);

    var from = plot.getAttribute("data-from");
    var to = plot.getAttribute("data-to");
    if (from) { var a = make("text", { x: padL, y: H - 10, class: "axis-label" }); a.textContent = from; svg.appendChild(a); }
    if (to) { var b = make("text", { x: W - padR, y: H - 10, class: "axis-label", "text-anchor": "end" }); b.textContent = to; svg.appendChild(b); }

    plot.appendChild(svg);

    if (reduced || !hasIO) { plot.classList.add("in"); return; }

    var length = stroke.getTotalLength();
    stroke.style.strokeDasharray = length;
    stroke.style.strokeDashoffset = length;
    var drawer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        drawer.unobserve(plot);
        stroke.style.transition = "stroke-dashoffset 2.2s cubic-bezier(.2,.8,.2,1)";
        stroke.style.strokeDashoffset = "0";
        plot.classList.add("in");
      });
    }, { threshold: 0.3 });
    drawer.observe(plot);
  });

  /* Work filters */
  var filterBar = document.querySelector(".filters");
  if (filterBar) {
    var items = document.querySelectorAll(".panels .panel");
    filterBar.addEventListener("click", function (e) {
      var btn = e.target.closest(".filter");
      if (!btn) return;
      var key = btn.getAttribute("data-filter");
      filterBar.querySelectorAll(".filter").forEach(function (f) {
        f.setAttribute("aria-pressed", String(f === btn));
      });
      var n = 0;
      items.forEach(function (item) {
        var kinds = (item.getAttribute("data-kind") || "").split(" ");
        var hide = key !== "all" && kinds.indexOf(key) === -1;
        item.hidden = hide;
        if (!hide) { item.style.setProperty("--n", n % 5); item.style.background = ""; n++; }
      });
    });
  }
})();
