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

  // Double verification for dashboard approval
  var approvalDialog = document.getElementById('approval-dialog');
  var approvalForm = null;
  document.querySelectorAll('[data-approval-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var checkbox = document.querySelector('input[name="is_approved"][type="checkbox"][form="' + form.id + '"]');
      var wasApproved = form.getAttribute('data-current-approved') === '1';
      if (checkbox && checkbox.checked && !wasApproved && approvalDialog && typeof approvalDialog.showModal === 'function') {
        e.preventDefault();
        approvalForm = form;
        var message = document.getElementById('approval-dialog-message');
        if (message) { message.textContent = 'Are you sure you want ' + (form.getAttribute('data-user-name') || 'this user') + ' to be approved to access the dashboard?'; }
        approvalDialog.showModal();
      }
    });
  });
  if (approvalDialog) {
    approvalDialog.querySelector('[data-approval-cancel]').addEventListener('click', function () { approvalDialog.close(); approvalForm = null; });
    approvalDialog.querySelector('[data-approval-confirm]').addEventListener('click', function () { var form = approvalForm; approvalDialog.close(); approvalForm = null; if (form) { form.submit(); } });
  }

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

  // Optimistic equipment command feedback.
  document.querySelectorAll('[data-actuator-form]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var button = form.querySelector('[data-actuator-button]');
      var card = form.closest('[data-actuator]');
      var pending = card && card.querySelector('[data-pending]');
      if (button) {
        button.disabled = true;
        button.dataset.previousLabel = button.textContent;
        button.textContent = 'Turning on...';
        if (form.querySelector('input[name="on"]')?.value === '0') { button.textContent = 'Turning off...'; }
      }
      if (pending) { pending.hidden = false; pending.textContent = 'Sending command to controller...'; }
    });
  });

  function subscribeTelemetry() {
    if (!window.Echo || typeof window.Echo.channel !== 'function') { return; }
    window.Echo.channel('greenhouse.esp32-01')
      .listen('.telemetry.updated', function (event) {
        var payload = event.payload || event;
        window.dispatchEvent(new CustomEvent('cora:telemetry', { detail: payload }));
      })
      .listen('.equipment.command', function (event) {
        window.dispatchEvent(new CustomEvent('cora:equipment-command', { detail: event }));
      });
  }
  subscribeTelemetry();

  // Target ranges: live card calibration state & summary count
  var targetsForm = document.querySelector('[data-targets-form]');
  if (targetsForm) {
    var summary = targetsForm.querySelector('[data-cal-summary]');
    var countEl = targetsForm.querySelector('[data-cal-count]');
    var toggles = targetsForm.querySelectorAll('[data-cal-toggle]');

    var syncCalibration = function () {
      var checked = 0;
      toggles.forEach(function (input) {
        var card = input.closest('[data-range-card]');
        if (input.checked) { checked += 1; }
        if (card) {
          card.classList.toggle('is-calibrated', input.checked);
          card.classList.toggle('is-uncalibrated', !input.checked);
        }
      });
      if (countEl) { countEl.textContent = checked + ' of ' + toggles.length + ' calibrated'; }
      if (summary) {
        var allCalibrated = toggles.length > 0 && checked === toggles.length;
        summary.classList.toggle('chip-ok', allCalibrated);
        summary.classList.toggle('chip-warn', !allCalibrated);
      }
    };

    targetsForm.addEventListener('change', function (e) {
      if (e.target && e.target.matches('[data-cal-toggle]')) { syncCalibration(); }
    });
  }

  // Auto-dismissible flash notifications
  document.querySelectorAll('[data-flash]').forEach(function (flash) {
    var dismiss = function () {
      if (flash.dataset.dismissed) { return; }
      flash.dataset.dismissed = '1';
      flash.classList.add('is-hiding');
      setTimeout(function () { flash.remove(); }, 200);
    };
    var timer = setTimeout(dismiss, 4500);
    var closeBtn = flash.querySelector('[data-flash-close]');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        clearTimeout(timer);
        dismiss();
      });
    }
  });
})();
