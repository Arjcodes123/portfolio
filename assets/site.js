/* =========================================================
   Abdul Rehman Javaid
   Shared behaviour. No dependencies, no build step.
   ========================================================= */

(function () {
  "use strict";

  var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------------------------------------------------------
     Year stamp
     --------------------------------------------------------- */
  document.querySelectorAll("[data-year]").forEach(function (el) {
    el.textContent = new Date().getFullYear();
  });

  /* ---------------------------------------------------------
     Masthead: stuck state and light/dark inversion
     --------------------------------------------------------- */
  var masthead = document.querySelector(".masthead");

  if (masthead) {
    var setStuck = function () {
      masthead.classList.toggle("is-stuck", window.scrollY > 24);
    };
    setStuck();
    window.addEventListener("scroll", setStuck, { passive: true });

    var darkZones = document.querySelectorAll("[data-dark]");
    if (darkZones.length) {
      var syncTheme = function () {
        var probe = 38;
        var onDark = false;
        darkZones.forEach(function (zone) {
          var box = zone.getBoundingClientRect();
          if (box.top <= probe && box.bottom >= probe) onDark = true;
        });
        masthead.classList.toggle("on-dark", onDark);
      };
      syncTheme();
      window.addEventListener("scroll", syncTheme, { passive: true });
      window.addEventListener("resize", syncTheme);
    }
  }

  /* ---------------------------------------------------------
     Mobile navigation
     --------------------------------------------------------- */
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
  }

  /* ---------------------------------------------------------
     Reveal on scroll
     --------------------------------------------------------- */
  var revealables = document.querySelectorAll(".mask, .rise, .wipe, .plot");

  if (reduced || !("IntersectionObserver" in window)) {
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

    revealables.forEach(function (el) { revealer.observe(el); });
  }

  /* ---------------------------------------------------------
     Hero opening sequence (immediate, not scroll dependent)
     --------------------------------------------------------- */
  var opening = document.querySelectorAll("[data-open]");
  opening.forEach(function (el, i) {
    if (reduced) { el.classList.add("in"); return; }
    setTimeout(function () { el.classList.add("in"); }, 180 + i * 130);
  });

  /* ---------------------------------------------------------
     Number counters
     --------------------------------------------------------- */
  function formatNumber(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  }

  if (!reduced && "IntersectionObserver" in window) {
    var counters = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        counters.unobserve(el);
        var target = Number(el.getAttribute("data-count"));
        var decimals = Number(el.getAttribute("data-decimals") || 0);
        var span = 1500;
        var t0 = null;
        var step = function (now) {
          if (t0 === null) t0 = now;
          var p = Math.min((now - t0) / span, 1);
          var eased = 1 - Math.pow(1 - p, 3);
          var value = target * eased;
          el.textContent = decimals
            ? value.toFixed(decimals)
            : formatNumber(Math.round(value));
          if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      });
    }, { threshold: 0.5 });

    document.querySelectorAll("[data-count]").forEach(function (el) {
      counters.observe(el);
    });
  }

  /* ---------------------------------------------------------
     Plots: real data, drawn as SVG, animated on entry
     --------------------------------------------------------- */
  var SVG_NS = "http://www.w3.org/2000/svg";

  function make(tag, attrs) {
    var node = document.createElementNS(SVG_NS, tag);
    Object.keys(attrs || {}).forEach(function (k) {
      node.setAttribute(k, attrs[k]);
    });
    return node;
  }

  document.querySelectorAll(".plot[data-values]").forEach(function (plot, plotIndex) {
    var values = plot.getAttribute("data-values").split(",").map(Number);
    if (!values.length) return;

    var W = 1000;
    var H = 300;
    var padL = 4;
    var padR = 4;
    var padT = 26;
    var padB = 34;

    var max = Math.max.apply(null, values);
    var min = 0;
    var innerW = W - padL - padR;
    var innerH = H - padT - padB;

    var points = values.map(function (v, i) {
      var x = padL + (i / (values.length - 1)) * innerW;
      var y = padT + innerH - ((v - min) / (max - min)) * innerH;
      return [x, y];
    });

    /* Catmull-Rom smoothing into a cubic path keeps the curve
       faithful to the data while reading as a drawn line. */
    function pathFrom(pts) {
      var d = "M" + pts[0][0].toFixed(2) + "," + pts[0][1].toFixed(2);
      for (var i = 0; i < pts.length - 1; i++) {
        var p0 = pts[i - 1] || pts[i];
        var p1 = pts[i];
        var p2 = pts[i + 1];
        var p3 = pts[i + 2] || p2;
        var c1x = p1[0] + (p2[0] - p0[0]) / 6;
        var c1y = p1[1] + (p2[1] - p0[1]) / 6;
        var c2x = p2[0] - (p3[0] - p1[0]) / 6;
        var c2y = p2[1] - (p3[1] - p1[1]) / 6;
        d += "C" + c1x.toFixed(2) + "," + c1y.toFixed(2) +
             " " + c2x.toFixed(2) + "," + c2y.toFixed(2) +
             " " + p2[0].toFixed(2) + "," + p2[1].toFixed(2);
      }
      return d;
    }

    var line = pathFrom(points);
    var area = line + "L" + points[points.length - 1][0].toFixed(2) + "," +
               (padT + innerH) + "L" + points[0][0].toFixed(2) + "," +
               (padT + innerH) + "Z";

    var svg = make("svg", {
      viewBox: "0 0 " + W + " " + H,
      preserveAspectRatio: "none",
      role: "img",
      "aria-label": plot.getAttribute("data-alt") || "Data plot"
    });
    svg.style.height = "clamp(180px, 30vh, 300px)";

    var gradId = "brassFade" + plotIndex;
    var defs = make("defs", {});
    var grad = make("linearGradient", { id: gradId, x1: "0", y1: "0", x2: "0", y2: "1" });
    grad.appendChild(make("stop", { offset: "0%", "stop-color": "#C4A265", "stop-opacity": ".26" }));
    grad.appendChild(make("stop", { offset: "100%", "stop-color": "#C4A265", "stop-opacity": "0" }));
    defs.appendChild(grad);
    svg.appendChild(defs);

    /* horizontal guides */
    [0, 0.5, 1].forEach(function (f) {
      var y = padT + innerH * f;
      svg.appendChild(make("line", {
        x1: padL, y1: y, x2: W - padR, y2: y, class: "grid-line"
      }));
    });

    var fill = make("path", { d: area, class: "series-fill", fill: "url(#" + gradId + ")" });
    svg.appendChild(fill);

    var stroke = make("path", { d: line, class: "series", "vector-effect": "non-scaling-stroke" });
    svg.appendChild(stroke);

    /* peak marker */
    var peakIndex = values.indexOf(max);
    var peak = points[peakIndex];
    svg.appendChild(make("circle", { cx: peak[0], cy: peak[1], r: 3.5, class: "marker" }));
    var peakLabel = make("text", {
      x: Math.min(peak[0], W - 90),
      y: Math.max(peak[1] - 14, 14),
      class: "marker-label marker"
    });
    peakLabel.textContent = "peak " + max;
    svg.appendChild(peakLabel);

    /* axis captions */
    var from = plot.getAttribute("data-from");
    var to = plot.getAttribute("data-to");
    if (from) {
      var a = make("text", { x: padL, y: H - 10, class: "axis-label" });
      a.textContent = from;
      svg.appendChild(a);
    }
    if (to) {
      var b = make("text", { x: W - padR, y: H - 10, class: "axis-label", "text-anchor": "end" });
      b.textContent = to;
      svg.appendChild(b);
    }

    plot.appendChild(svg);

    if (reduced) {
      plot.classList.add("in");
      return;
    }

    var length = stroke.getTotalLength();
    stroke.style.strokeDasharray = length;
    stroke.style.strokeDashoffset = length;

    if ("IntersectionObserver" in window) {
      var drawer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          drawer.unobserve(plot);
          stroke.style.transition = "stroke-dashoffset 2.1s cubic-bezier(.22,.61,.36,1)";
          stroke.style.strokeDashoffset = "0";
          plot.classList.add("in");
        });
      }, { threshold: 0.3 });
      drawer.observe(plot);
    } else {
      stroke.style.strokeDashoffset = "0";
      plot.classList.add("in");
    }
  });

  /* ---------------------------------------------------------
     Marquee: duplicate the track so the loop is seamless
     --------------------------------------------------------- */
  document.querySelectorAll(".marquee-track").forEach(function (track) {
    track.innerHTML += track.innerHTML;
  });

  /* ---------------------------------------------------------
     Magnetic primary button (pointer devices only)
     --------------------------------------------------------- */
  if (!reduced && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
    document.querySelectorAll("[data-magnetic]").forEach(function (btn) {
      btn.addEventListener("mousemove", function (e) {
        var box = btn.getBoundingClientRect();
        var dx = e.clientX - (box.left + box.width / 2);
        var dy = e.clientY - (box.top + box.height / 2);
        btn.style.transform = "translate(" + dx * 0.16 + "px," + dy * 0.22 + "px)";
      });
      btn.addEventListener("mouseleave", function () {
        btn.style.transform = "";
      });
    });
  }

  /* ---------------------------------------------------------
     Work filters
     --------------------------------------------------------- */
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
      items.forEach(function (item) {
        var kinds = (item.getAttribute("data-kind") || "").split(" ");
        item.hidden = key !== "all" && kinds.indexOf(key) === -1;
      });
    });
  }

  /* ---------------------------------------------------------
     Curtain page transitions
     --------------------------------------------------------- */
  if (!reduced) {
    var curtain = document.createElement("div");
    curtain.className = "curtain is-opening";
    document.body.appendChild(curtain);
    setTimeout(function () { curtain.className = "curtain"; }, 700);

    document.addEventListener("click", function (e) {
      var link = e.target.closest("a");
      if (!link) return;
      var href = link.getAttribute("href");
      if (!href || href.charAt(0) === "#") return;
      if (link.target === "_blank" || link.hasAttribute("download")) return;
      if (link.hostname && link.hostname !== window.location.hostname) return;
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;

      e.preventDefault();
      curtain.className = "curtain is-closing";
      setTimeout(function () { window.location.href = href; }, 470);
    });

    window.addEventListener("pageshow", function (e) {
      if (e.persisted) curtain.className = "curtain";
    });
  }
})();
