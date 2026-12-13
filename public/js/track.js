/*
 * Anonymous visit counting for arjcodes.com. Sends small beacons to this site only (/a/e), shown in the admin
 * under Visitors. No cookies, nothing stored in the browser. Google Analytics is handled separately by site.js.
 *
 *   page_view   a page was really shown to someone
 *   cta_click   a contact link (WhatsApp, email, phone, LinkedIn), a main button, or anything with data-track="name"
 */
(function () {
    if (navigator.doNotTrack === '1' || window.doNotTrack === '1') return;

    function send(name, detail) {
        var body = JSON.stringify({
            name: name,
            path: location.pathname,
            detail: detail || null,
            ref: name === 'page_view' ? (document.referrer || null) : null,
            wd: navigator.webdriver === true
        });
        try {
            if (navigator.sendBeacon && navigator.sendBeacon('/a/e', new Blob([body], { type: 'application/json' }))) return;
            fetch('/a/e', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true });
        } catch (e) { /* counting must never break a page */ }
    }

    // Count a view only once the page has been visible for a moment: prefetchers and most crawlers never get there.
    function whenShown(fn) {
        function soon() { setTimeout(fn, 1200); }
        if (document.visibilityState === 'visible') { soon(); return; }
        document.addEventListener('visibilitychange', function onShow() {
            if (document.visibilityState !== 'visible') return;
            document.removeEventListener('visibilitychange', onShow);
            soon();
        });
    }
    whenShown(function () { send('page_view'); });

    function label(el) {
        var href = el.getAttribute('href') || '';
        if (el.hasAttribute('data-track')) return el.getAttribute('data-track');
        if (/^https?:\/\/(api\.)?wa\.me\//i.test(href)) return 'WhatsApp';
        if (/^mailto:/i.test(href)) return 'Email';
        if (/^tel:/i.test(href)) return 'Phone';
        if (/linkedin\.com\//i.test(href)) return 'LinkedIn';
        if (/github\.com\//i.test(href)) return 'GitHub';
        if (el.matches('.nav-cta')) return 'Taking work (menu)';
        if (el.matches('.btn')) return (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 60) || null;
        return null;
    }

    document.addEventListener('click', function (e) {
        var el = e.target.closest('a, button, [data-track]');
        var name = el ? label(el) : null;
        if (name) send('cta_click', name);
    });
})();
