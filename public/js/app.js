/* Leaf Loop: small shared behaviours. No inline scripts anywhere (strict CSP). */
(function () {
  'use strict';

  // Mobile navigation
  var toggle = document.querySelector('[data-nav-toggle]');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Confirm dangerous actions
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });

  // Share button: native share sheet, otherwise copy the link. Counts the share.
  var share = document.querySelector('[data-share]');
  if (share) {
    share.addEventListener('click', function () {
      var url = share.getAttribute('data-url');
      var status = document.getElementById('share-status');
      var done = function (text) { if (status) { status.textContent = text; } };
      var count = function () {
        var token = document.querySelector('meta[name="csrf-token"]');
        fetch(share.getAttribute('data-count-url'), {
          method: 'POST', headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json' }, credentials: 'same-origin'
        }).catch(function () {});
      };
      if (navigator.share) {
        navigator.share({ title: document.title, url: url }).then(function () { count(); }).catch(function () {});
      } else if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () { done('Link copied.'); count(); }, function () { done('Copy the link from the address bar.'); });
      } else {
        done('Copy the link from the address bar.');
      }
    });
  }

  // Time on page: report once when the page is hidden or closed.
  var meta = document.querySelector('meta[name="view-token"]');
  var csrf = document.querySelector('meta[name="csrf-token"]');
  if (meta && csrf && navigator.sendBeacon) {
    var started = Date.now(), sent = false;
    var report = function () {
      if (sent) { return; }
      var seconds = Math.round((Date.now() - started) / 1000);
      if (seconds < 1) { return; }
      sent = true;
      var data = new FormData();
      data.append('token', meta.content);
      data.append('seconds', String(seconds));
      data.append('_token', csrf.content);
      navigator.sendBeacon('/track/duration', data);
    };
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { report(); } });
    window.addEventListener('pagehide', report);
  }
})();
