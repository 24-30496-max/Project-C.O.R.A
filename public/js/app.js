/* Project C.O.R.A.: small shared behaviours. No inline scripts anywhere (strict CSP). */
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
    if (form.closest('#live')) { return; }
    var toggle = form.querySelector('input[type="checkbox"][data-actuator-button]');
    if (toggle) {
      toggle.addEventListener('change', function () {
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      });
    }
    form.addEventListener('submit', function () {
      var button = form.querySelector('[data-actuator-button]');
      var card = form.closest('[data-actuator]');
      var pending = card && card.querySelector('[data-pending]');
      if (button) {
        button.disabled = true;
        if (button.tagName !== 'INPUT') {
          button.dataset.previousLabel = button.textContent;
          button.textContent = 'Turning on...';
          if (form.querySelector('input[name="on"]')?.value === '0') { button.textContent = 'Turning off...'; }
        }
      }
      if (pending) {
        pending.hidden = false;
        if (pending.hasAttribute('data-sync-pill')) {
          pending.classList.remove('chip-ok');
          pending.classList.add('chip-warn');
          pending.textContent = 'Pending ESP32 Sync...';
        } else {
          pending.textContent = 'Sending command to controller...';
        }
      }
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
          var stateEl = card.querySelector('[data-cal-state]');
          if (stateEl) { stateEl.textContent = input.checked ? 'Yes' : 'No'; }
        }
      });
      if (countEl) { countEl.textContent = checked + ' of ' + toggles.length + ' sensors calibrated'; }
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
  var initFlash = function (flash) {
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
  };
  document.querySelectorAll('[data-flash]').forEach(initFlash);

  // Password visibility toggle
  document.addEventListener('click', function (e) {
    var btn = e.target && e.target.closest('[data-toggle-password], .password-toggle-btn');
    if (!btn) { return; }
    var sel = btn.getAttribute('data-toggle-password');
    var input = sel ? document.querySelector(sel) : document.getElementById(btn.getAttribute('data-target'));
    if (!input) { return; }
    var nextType = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', nextType);
    var showing = nextType === 'text';
    btn.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
    btn.setAttribute('aria-pressed', showing ? 'true' : 'false');
    var svg = btn.querySelector('svg');
    if (svg) {
      svg.innerHTML = showing
        ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24M1 1l22 22"/>'
        : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
    }
  });

  var showFlash = function (message, isError) {
    var host = document.getElementById('main') || document.querySelector('main') || document.body;
    var el = document.createElement('div');
    el.className = 'flash ' + (isError ? 'flash-error' : 'flash-ok');
    el.setAttribute('role', isError ? 'alert' : 'status');
    el.setAttribute('data-flash', '');
    var span = document.createElement('span');
    span.textContent = message;
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'flash-close';
    btn.setAttribute('data-flash-close', '');
    btn.setAttribute('aria-label', 'Dismiss notification');
    btn.innerHTML = '&times;';
    el.appendChild(span);
    el.appendChild(btn);
    var pageHead = host.querySelector('.page-head');
    if (pageHead && pageHead.parentNode) {
      pageHead.parentNode.insertBefore(el, pageHead);
    } else {
      host.prepend(el);
    }
    initFlash(el);
  };

  // Profile password change: AJAX OTP request + modal verification without page reload
  var passwordForm = document.querySelector('[data-password-form]');
  var otpDialog = document.getElementById('password-otp-dialog');
  if (passwordForm && otpDialog && typeof otpDialog.showModal === 'function') {
    var otpModalForm = otpDialog.querySelector('[data-otp-modal-form]');
    var otpInput = document.getElementById('modal_password_otp');
    var otpModalError = otpDialog.querySelector('[data-otp-modal-error]');
    var otpChannelMsg = otpDialog.querySelector('[data-otp-channel-msg]');
    var otpCancelBtn = otpDialog.querySelector('[data-otp-cancel]');
    var otpConfirmBtn = otpDialog.querySelector('[data-otp-confirm]');
    var passwordSubmitBtn = passwordForm.querySelector('[data-password-submit]');

    var clearPasswordErrors = function () {
      passwordForm.querySelectorAll('[data-ajax-error]').forEach(function (el) {
        el.textContent = '';
        el.hidden = true;
      });
      passwordForm.querySelectorAll('input[aria-invalid]').forEach(function (input) {
        input.removeAttribute('aria-invalid');
      });
    };

    var currentPwInput = passwordForm.querySelector('[name="current_password"]');
    if (currentPwInput) {
      currentPwInput.value = '';
      setTimeout(function () {
        if (!passwordForm.dataset.userEditedCurrent) { currentPwInput.value = ''; }
      }, 150);
      currentPwInput.addEventListener('input', function () {
        passwordForm.dataset.userEditedCurrent = '1';
      });
    }

    var spinnerSvg = '<svg class="btn-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke-opacity="0.25"/><path d="M21 12a9 9 0 0 0-9-9" stroke-linecap="round"/></svg>';

    var showPasswordErrors = function (errors) {
      Object.keys(errors || {}).forEach(function (field) {
        var msg = Array.isArray(errors[field]) ? errors[field][0] : errors[field];
        var errEl = passwordForm.querySelector('[data-ajax-error="' + field + '"]');
        var inputEl = passwordForm.querySelector('[name="' + field + '"]');
        if (errEl) { errEl.textContent = msg; errEl.hidden = false; }
        if (inputEl) { inputEl.setAttribute('aria-invalid', 'true'); }
      });
    };

    passwordForm.addEventListener('submit', function (e) {
      e.preventDefault();
      clearPasswordErrors();
      var prevHtml = passwordSubmitBtn ? passwordSubmitBtn.innerHTML : '';
      if (passwordSubmitBtn) { passwordSubmitBtn.disabled = true; passwordSubmitBtn.innerHTML = spinnerSvg + '<span>Sending code...</span>'; }

      fetch(passwordForm.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: new FormData(passwordForm),
        credentials: 'same-origin'
      }).then(function (res) {
        return res.json().then(function (data) { return { ok: res.ok, data: data }; });
      }).then(function (result) {
        if (!result.ok) {
          showPasswordErrors(result.data.errors || { password_otp: [result.data.message || 'Could not send verification code.'] });
          return;
        }
        if (result.data.otp_required) {
          if (otpChannelMsg && result.data.message) { otpChannelMsg.textContent = result.data.message; }
          if (otpModalError) { otpModalError.textContent = ''; otpModalError.hidden = true; }
          if (otpInput) { otpInput.value = ''; otpInput.removeAttribute('aria-invalid'); }
          otpDialog.showModal();
          if (otpInput) { otpInput.focus(); }
        }
      }).catch(function () {
        showPasswordErrors({ password_otp: ['Network error. Please try again.'] });
      }).finally(function () {
        if (passwordSubmitBtn) { passwordSubmitBtn.disabled = false; passwordSubmitBtn.innerHTML = prevHtml; }
      });
    });

    if (otpCancelBtn) {
      otpCancelBtn.addEventListener('click', function () { otpDialog.close(); });
    }

    if (otpModalForm) {
      otpModalForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (otpModalError) { otpModalError.textContent = ''; otpModalError.hidden = true; }
        if (otpInput) { otpInput.removeAttribute('aria-invalid'); }

        var code = otpInput ? otpInput.value.trim() : '';
        if (!/^\d{6}$/.test(code)) {
          if (otpModalError) { otpModalError.textContent = 'Enter the 6-digit verification code.'; otpModalError.hidden = false; }
          if (otpInput) { otpInput.setAttribute('aria-invalid', 'true'); otpInput.focus(); }
          return;
        }

        var prevConfirmHtml = otpConfirmBtn ? otpConfirmBtn.innerHTML : '';
        if (otpConfirmBtn) { otpConfirmBtn.disabled = true; otpConfirmBtn.innerHTML = spinnerSvg + '<span>Updating...</span>'; }

        var formData = new FormData(passwordForm);
        formData.set('password_otp', code);

        fetch(passwordForm.action, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: formData,
          credentials: 'same-origin'
        }).then(function (res) {
          return res.json().then(function (data) { return { ok: res.ok, data: data }; });
        }).then(function (result) {
          if (!result.ok) {
            var errs = result.data.errors || {};
            var msg = (errs.password_otp && errs.password_otp[0]) || result.data.message || 'Verification failed.';
            if (otpModalError) { otpModalError.textContent = msg; otpModalError.hidden = false; }
            if (otpInput) { otpInput.setAttribute('aria-invalid', 'true'); otpInput.focus(); }
            return;
          }
          otpDialog.close();
          passwordForm.reset();
          showFlash(result.data.message || 'Password changed.', false);
        }).catch(function () {
          if (otpModalError) { otpModalError.textContent = 'Network error. Please try again.'; otpModalError.hidden = false; }
        }).finally(function () {
          if (otpConfirmBtn) { otpConfirmBtn.disabled = false; otpConfirmBtn.innerHTML = prevConfirmHtml; }
        });
      });
    }
  }

  // Owner Tasks filter tabs (All / Active / Completed)
  var taskFilterTabs = document.querySelectorAll('[data-task-filter]');
  if (taskFilterTabs.length) {
    var taskSections = document.querySelectorAll('[data-task-section]');
    taskFilterTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var filter = tab.getAttribute('data-task-filter');
        taskFilterTabs.forEach(function (t) {
          var active = t === tab;
          t.classList.toggle('btn-primary', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        taskSections.forEach(function (sec) {
          var kind = sec.getAttribute('data-task-section');
          sec.hidden = filter !== 'all' && filter !== kind;
        });
      });
    });
  }
  // Owner Tasks quick-fill preset pills
  var presetPills = document.querySelectorAll('[data-task-preset]');
  if (presetPills.length) {
    var titleInput = document.getElementById('title');
    var descInput = document.getElementById('description');
    var prioritySelect = document.getElementById('priority');

    presetPills.forEach(function (pill) {
      pill.addEventListener('click', function () {
        if (titleInput) { titleInput.value = pill.getAttribute('data-title') || ''; }
        if (descInput) { descInput.value = pill.getAttribute('data-description') || ''; }
        var targetPriority = pill.getAttribute('data-priority');
        if (prioritySelect && targetPriority) {
          var hasOption = Array.prototype.some.call(prioritySelect.options, function (opt) { return opt.value === targetPriority; });
          if (hasOption) { prioritySelect.value = targetPriority; }
        }
        presetPills.forEach(function (p) { p.classList.toggle('is-active', p === pill); });
        if (titleInput) { titleInput.focus(); }
      });
    });
  }

  // Articles CMS: inline Article Editor (Create / Edit / Cover Photo / Markdown toolbar)
  var articleForm = document.querySelector('[data-article-editor-form]');
  if (articleForm) {
    var methodInput = articleForm.querySelector('[data-editor-method]');
    var subtitleEl = document.querySelector('[data-editor-subtitle]');
    var statusPillEl = document.querySelector('[data-editor-status-pill]');
    var titleEl = document.getElementById('editor-title');
    var catEl = document.getElementById('editor-category');
    var minsEl = document.getElementById('editor-reading-minutes');
    var altEl = document.getElementById('editor-cover-alt');
    var summaryEl = document.getElementById('editor-summary');
    var bodyEl = document.getElementById('editor-body');
    var pubToggle = articleForm.querySelector('[data-editor-publish-toggle]');
    var removeCoverInput = articleForm.querySelector('[data-remove-cover-input]');
    var coverPreviewBox = articleForm.querySelector('[data-cover-preview-box]');
    var coverPreviewImg = articleForm.querySelector('[data-cover-preview-img]');
    var coverFilename = articleForm.querySelector('[data-cover-filename]');
    var coverUploadBox = articleForm.querySelector('[data-cover-upload-box]');
    var coverFileInput = articleForm.querySelector('[data-cover-file-input]');
    var storeUrl = articleForm.getAttribute('data-store-url');

    var syncPublishPill = function () {
      if (!statusPillEl || !pubToggle) { return; }
      var pub = pubToggle.checked;
      statusPillEl.textContent = pub ? 'Published' : 'Draft';
      statusPillEl.classList.toggle('chip-ok', pub);
      statusPillEl.classList.toggle('chip-mute', !pub);
    };
    if (pubToggle) { pubToggle.addEventListener('change', syncPublishPill); }

    var setCoverPreview = function (url, name) {
      if (url) {
        if (coverPreviewImg) { coverPreviewImg.src = url; }
        if (coverFilename) { coverFilename.textContent = name || 'Cover image'; }
        if (coverPreviewBox) { coverPreviewBox.hidden = false; }
        if (coverUploadBox) { coverUploadBox.hidden = true; }
      } else {
        if (coverPreviewImg) { coverPreviewImg.src = ''; }
        if (coverFilename) { coverFilename.textContent = ''; }
        if (coverPreviewBox) { coverPreviewBox.hidden = true; }
        if (coverUploadBox) { coverUploadBox.hidden = false; }
      }
    };

    var resetToCreateMode = function () {
      articleForm.action = storeUrl;
      if (methodInput) { methodInput.disabled = true; }
      if (subtitleEl) { subtitleEl.textContent = 'Create a new public article'; }
      if (titleEl) { titleEl.value = ''; }
      if (catEl && catEl.options.length) { catEl.selectedIndex = 0; }
      if (minsEl) { minsEl.value = '3'; }
      if (altEl) { altEl.value = ''; }
      if (summaryEl) { summaryEl.value = ''; }
      if (bodyEl) { bodyEl.value = ''; }
      if (pubToggle) { pubToggle.checked = true; syncPublishPill(); }
      if (removeCoverInput) { removeCoverInput.value = '0'; }
      if (coverFileInput) { coverFileInput.value = ''; }
      setCoverPreview('', '');
      document.querySelectorAll('[data-article-row]').forEach(function (r) { r.classList.remove('is-editing'); });
    };

    var newBtn = document.querySelector('[data-article-new]');
    var cancelBtn = articleForm.querySelector('[data-article-cancel]');
    if (newBtn) { newBtn.addEventListener('click', function () { resetToCreateMode(); if (titleEl) { titleEl.focus(); } }); }
    if (cancelBtn) { cancelBtn.addEventListener('click', resetToCreateMode); }

    document.querySelectorAll('[data-article-edit]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var data;
        try { data = JSON.parse(btn.getAttribute('data-article-edit')); } catch (err) { return; }
        articleForm.action = data.update_url;
        if (methodInput) { methodInput.disabled = false; }
        if (subtitleEl) { subtitleEl.textContent = 'Edit selected article'; }
        if (titleEl) { titleEl.value = data.title || ''; }
        if (catEl && data.category) {
          var exists = Array.prototype.some.call(catEl.options, function (o) { return o.value === data.category; });
          if (!exists) {
            var opt = document.createElement('option');
            opt.value = data.category;
            opt.textContent = data.category;
            catEl.appendChild(opt);
          }
          catEl.value = data.category;
        }
        if (minsEl) { minsEl.value = String(data.reading_minutes || 3); }
        if (altEl) { altEl.value = data.cover_alt || ''; }
        if (summaryEl) { summaryEl.value = data.summary || ''; }
        if (bodyEl) { bodyEl.value = data.body || ''; }
        if (pubToggle) { pubToggle.checked = !!data.is_published; syncPublishPill(); }
        if (removeCoverInput) { removeCoverInput.value = '0'; }
        if (coverFileInput) { coverFileInput.value = ''; }
        setCoverPreview(data.cover_url || '', data.cover_name || '');
        document.querySelectorAll('[data-article-row]').forEach(function (r) {
          r.classList.toggle('is-editing', r.getAttribute('data-article-row') === data.slug);
        });
        articleForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });

    var replaceBtn = articleForm.querySelector('[data-cover-replace]');
    var removeBtn = articleForm.querySelector('[data-cover-remove]');
    if (replaceBtn && coverFileInput) {
      replaceBtn.addEventListener('click', function () { coverFileInput.click(); });
    }
    if (removeBtn) {
      removeBtn.addEventListener('click', function () {
        if (removeCoverInput) { removeCoverInput.value = '1'; }
        if (coverFileInput) { coverFileInput.value = ''; }
        if (altEl) { altEl.value = ''; }
        setCoverPreview('', '');
      });
    }
    if (coverFileInput) {
      coverFileInput.addEventListener('change', function () {
        var file = coverFileInput.files && coverFileInput.files[0];
        if (!file) { return; }
        if (removeCoverInput) { removeCoverInput.value = '0'; }
        setCoverPreview(URL.createObjectURL(file), file.name);
      });
    }

    articleForm.querySelectorAll('[data-md-action]').forEach(function (tool) {
      tool.addEventListener('click', function () {
        if (!bodyEl) { return; }
        var action = tool.getAttribute('data-md-action');
        var start = bodyEl.selectionStart || 0;
        var end = bodyEl.selectionEnd || 0;
        var selected = bodyEl.value.slice(start, end);
        var insert = '';
        if (action === 'bold') { insert = '**' + (selected || 'bold text') + '**'; }
        else if (action === 'italic') { insert = '*' + (selected || 'italic text') + '*'; }
        else if (action === 'ul') { insert = '\n- ' + (selected || 'List item'); }
        else if (action === 'ol') { insert = '\n1. ' + (selected || 'List item'); }
        else if (action === 'link') { insert = '[' + (selected || 'link text') + '](https://example.org)'; }
        else { insert = '\n\n' + (selected || ''); }
        bodyEl.setRangeText(insert, start, end, 'end');
        bodyEl.focus();
      });
    });
  }

  // Articles CMS: instant Preview Modal (works for Published and Draft articles)
  var previewDialog = document.getElementById('article-preview-dialog');
  if (previewDialog && typeof previewDialog.showModal === 'function') {
    var pTitle = previewDialog.querySelector('[data-preview-title]');
    var pCat = previewDialog.querySelector('[data-preview-category]');
    var pStatus = previewDialog.querySelector('[data-preview-status]');
    var pMeta = previewDialog.querySelector('[data-preview-meta]');
    var pSummary = previewDialog.querySelector('[data-preview-summary]');
    var pFigure = previewDialog.querySelector('[data-preview-figure]');
    var pImg = previewDialog.querySelector('[data-preview-img]');
    var pAlt = previewDialog.querySelector('[data-preview-alt]');
    var pBody = previewDialog.querySelector('[data-preview-body]');

    document.querySelectorAll('[data-article-preview]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var data;
        try { data = JSON.parse(btn.getAttribute('data-article-preview')); } catch (err) { return; }
        if (pTitle) { pTitle.textContent = data.title || ''; }
        if (pCat) { pCat.textContent = data.category || ''; }
        if (pStatus) {
          pStatus.textContent = data.is_published ? 'Published' : 'Draft';
          pStatus.className = 'chip ' + (data.is_published ? 'chip-ok' : 'chip-mute');
        }
        if (pMeta) { pMeta.textContent = (data.reading_minutes || 3) + ' min read · ' + (data.published_label || ''); }
        if (pSummary) { pSummary.textContent = data.summary || ''; }
        if (pFigure && pImg) {
          if (data.cover_url) {
            pImg.src = data.cover_url;
            pImg.alt = data.cover_alt || data.title || '';
            pFigure.hidden = false;
            if (pAlt) {
              pAlt.textContent = data.cover_alt || '';
              pAlt.hidden = !data.cover_alt;
            }
          } else {
            pImg.src = '';
            pFigure.hidden = true;
          }
        }
        if (pBody) { pBody.innerHTML = data.body_html || ''; }
        previewDialog.showModal();
      });
    });

    previewDialog.querySelectorAll('[data-preview-close]').forEach(function (btn) {
      btn.addEventListener('click', function () { previewDialog.close(); });
    });

    previewDialog.addEventListener('click', function (e) {
      if (e.target === previewDialog) { previewDialog.close(); }
    });
  }

  // Unified FAQ & Testimonials sidebar active pill sync (hash + scroll)
  var faqSection = document.getElementById('faq-manager');
  var testimonialsSection = document.getElementById('testimonials-moderation');
  var sectionNavLinks = document.querySelectorAll('[data-nav-section]');
  if (faqSection && testimonialsSection && sectionNavLinks.length) {
    var setActiveSection = function (id) {
      sectionNavLinks.forEach(function (link) {
        if (link.getAttribute('data-nav-section') === id) {
          link.setAttribute('aria-current', 'page');
        } else {
          link.removeAttribute('aria-current');
        }
      });
    };

    var syncFromHash = function () {
      if (window.location.hash === '#testimonials-moderation') {
        setActiveSection('testimonials-moderation');
      } else if (window.location.hash === '#faq-manager') {
        setActiveSection('faq-manager');
      }
    };
    window.addEventListener('hashchange', syncFromHash);
    syncFromHash();

    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            setActiveSection(entry.target.id);
          }
        });
      }, { rootMargin: '-25% 0px -55% 0px', threshold: 0 });
      observer.observe(faqSection);
      observer.observe(testimonialsSection);
    }
  }

  // Contact Messages 2-column inbox reader, filters, search, Prev/Next, Copy & Reply
  var inboxReader = document.querySelector('[data-inbox-reader]');
  var inboxItems = Array.prototype.slice.call(document.querySelectorAll('[data-inbox-item]'));
  if (inboxReader && inboxItems.length) {
    var rCategory = inboxReader.querySelector('[data-reader-category]');
    var rStatus = inboxReader.querySelector('[data-reader-status]');
    var rSubject = inboxReader.querySelector('[data-reader-subject]');
    var rName = inboxReader.querySelector('[data-reader-name]');
    var rEmail = inboxReader.querySelector('[data-reader-email]');
    var rCopyBtn = inboxReader.querySelector('[data-reader-copy]');
    var rReceived = inboxReader.querySelector('[data-reader-received]');
    var rBody = inboxReader.querySelector('[data-reader-body]');
    var rReply = inboxReader.querySelector('[data-reader-reply]');
    var rForm = inboxReader.querySelector('[data-reader-form]');
    var rNextStatus = inboxReader.querySelector('[data-reader-next-status]');
    var rSubmit = inboxReader.querySelector('[data-reader-submit]');
    var prevBtn = inboxReader.querySelector('[data-inbox-prev]');
    var nextBtn = inboxReader.querySelector('[data-inbox-next]');
    var filterBtns = document.querySelectorAll('[data-inbox-filter]');
    var searchInput = document.querySelector('[data-inbox-search]');
    var noMatchEl = document.querySelector('[data-inbox-no-match]');
    var currentFilter = 'all';

    var getVisibleItems = function () {
      return inboxItems.filter(function (item) { return !item.hidden; });
    };

    var syncNavButtons = function () {
      var visible = getVisibleItems();
      var activeIdx = visible.findIndex(function (item) { return item.classList.contains('is-active'); });
      if (prevBtn) { prevBtn.disabled = activeIdx <= 0; }
      if (nextBtn) { nextBtn.disabled = activeIdx === -1 || activeIdx >= visible.length - 1; }
    };

    var selectInboxItem = function (btn) {
      if (!btn) { return; }
      var data;
      try { data = JSON.parse(btn.getAttribute('data-inbox-item')); } catch (err) { return; }

      inboxItems.forEach(function (item) { item.classList.toggle('is-active', item === btn); });
      if (rCategory) { rCategory.textContent = data.category || 'General'; }
      if (rStatus) {
        rStatus.textContent = data.status_label || '';
        rStatus.className = 'chip ' + (data.status_class || 'chip-mute');
      }
      if (rSubject) { rSubject.textContent = data.subject || ''; }
      if (rName) { rName.textContent = data.name || ''; }
      if (rEmail) {
        rEmail.textContent = data.email || '';
        rEmail.href = 'mailto:' + (data.email || '');
      }
      if (rCopyBtn) { rCopyBtn.textContent = 'Copy'; }
      if (rReceived) { rReceived.textContent = data.received_at || '–'; }
      if (rBody) { rBody.textContent = data.message || ''; }

      if (rReply) {
        var subject = encodeURIComponent('Re: ' + (data.subject || ''));
        var body = encodeURIComponent('Hi ' + (data.name || 'there') + ',\n\nThank you for contacting Project C.O.R.A.\n\n');
        rReply.href = 'mailto:' + (data.email || '') + '?subject=' + subject + '&body=' + body;
      }

      var rTriageCat = inboxReader.querySelector('[data-triage-category]');
      var rTriagePri = inboxReader.querySelector('[data-triage-priority]');
      var rTriageBtn = inboxReader.querySelector('[data-inbox-triage-btn]');
      var rTriageDraft = inboxReader.querySelector('[data-triage-draft]');
      var rTriageStatus = inboxReader.querySelector('[data-triage-status]');
      var rTriageCopy = inboxReader.querySelector('[data-triage-copy]');
      var rTriageMailto = inboxReader.querySelector('[data-triage-mailto]');
      if (rTriageCat) {
        rTriageCat.textContent = data.triage_category || 'Support';
        rTriageCat.className = 'chip ' + (data.triage_priority === 'urgent' ? 'chip-bad' : (data.triage_priority === 'high' ? 'chip-warn' : 'chip-mute'));
      }
      if (rTriagePri) {
        var pri = data.triage_priority || 'normal';
        rTriagePri.textContent = 'Priority: ' + pri.charAt(0).toUpperCase() + pri.slice(1);
      }
      if (rTriageBtn && data.triage_url) {
        rTriageBtn.setAttribute('data-triage-url', data.triage_url);
      }
      if (rTriageDraft) {
        rTriageDraft.value = '';
        rTriageDraft.setAttribute('data-email', data.email || '');
        rTriageDraft.setAttribute('data-subject', data.subject || '');
      }
      if (rTriageCopy) { rTriageCopy.disabled = true; }
      if (rTriageStatus) { rTriageStatus.textContent = 'Generate a category classification and tailored reply draft for this message.'; }
      if (rTriageMailto) {
        rTriageMailto.href = 'mailto:' + (data.email || '') + '?subject=' + encodeURIComponent('Re: ' + (data.subject || ''));
      }

      if (rForm && data.update_url) { rForm.action = data.update_url; }
      var isReplied = data.status === 'replied';
      if (rNextStatus) { rNextStatus.value = isReplied ? 'new' : 'replied'; }
      if (rSubmit) {
        rSubmit.textContent = isReplied ? 'Mark as New' : 'Mark as Replied';
        rSubmit.classList.toggle('btn-primary', !isReplied);
      }
      syncNavButtons();
    };

    var applyInboxFilters = function () {
      var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var visibleCount = 0;
      inboxItems.forEach(function (item) {
        var status = item.getAttribute('data-status') || '';
        var text = item.getAttribute('data-search-text') || '';
        var matchesFilter = currentFilter === 'all' || status === currentFilter;
        var matchesSearch = q === '' || text.indexOf(q) !== -1;
        item.hidden = !(matchesFilter && matchesSearch);
        if (!item.hidden) { visibleCount += 1; }
      });
      if (noMatchEl) { noMatchEl.hidden = visibleCount > 0; }
      syncNavButtons();
    };

    inboxItems.forEach(function (btn) {
      btn.addEventListener('click', function () { selectInboxItem(btn); });
    });

    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        currentFilter = btn.getAttribute('data-inbox-filter') || 'all';
        filterBtns.forEach(function (b) {
          var active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        applyInboxFilters();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', applyInboxFilters);
    }

    var stepMessage = function (delta) {
      var visible = getVisibleItems();
      if (!visible.length) { return; }
      var idx = visible.findIndex(function (item) { return item.classList.contains('is-active'); });
      var nextIdx = idx === -1 ? 0 : idx + delta;
      if (nextIdx >= 0 && nextIdx < visible.length) {
        selectInboxItem(visible[nextIdx]);
        visible[nextIdx].scrollIntoView({ block: 'nearest' });
      }
    };

    if (prevBtn) { prevBtn.addEventListener('click', function () { stepMessage(-1); }); }
    if (nextBtn) { nextBtn.addEventListener('click', function () { stepMessage(1); }); }

    document.addEventListener('keydown', function (e) {
      var tag = document.activeElement && document.activeElement.tagName;
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') { return; }
      if (e.key === 'ArrowUp') { e.preventDefault(); stepMessage(-1); }
      else if (e.key === 'ArrowDown') { e.preventDefault(); stepMessage(1); }
    });

    if (rCopyBtn && rEmail) {
      rCopyBtn.addEventListener('click', function () {
        var email = rEmail.textContent.trim();
        if (!email || !navigator.clipboard) { return; }
        navigator.clipboard.writeText(email).then(function () {
          rCopyBtn.textContent = 'Copied!';
          setTimeout(function () { rCopyBtn.textContent = 'Copy'; }, 1800);
        }).catch(function () {});
      });
    }

    syncNavButtons();
  }

  // Version 0.3 Smart Operations & Content Assistants
  var metaCsrfEl = document.querySelector('meta[name="csrf-token"]');
  var csrfToken = metaCsrfEl ? metaCsrfEl.getAttribute('content') : '';

  // 1. AI-Suggested Staff Maintenance Tasks
  var suggestBtn = document.querySelector('[data-task-suggest-btn]');
  var suggestPanel = document.querySelector('[data-task-suggestions]');
  if (suggestBtn && suggestPanel) {
    var suggestStatus = suggestPanel.querySelector('[data-task-suggest-status]');
    var suggestList = suggestPanel.querySelector('[data-task-suggest-list]');
    var suggestClose = suggestPanel.querySelector('[data-task-suggest-close]');
    var activeTbody = document.querySelector('[data-active-tasks-tbody]');
    var activeWrap = document.querySelector('[data-active-tasks-wrap]');
    var activeEmpty = document.querySelector('[data-active-tasks-empty]');
    var activeCountEl = document.querySelector('[data-active-tasks-count]');
    var assigneeSelect = document.getElementById('assigned_to');

    if (suggestClose) {
      suggestClose.addEventListener('click', function () { suggestPanel.hidden = true; });
    }

    var appendSavedTaskRow = function (task) {
      if (!activeTbody) { return; }
      if (activeEmpty) { activeEmpty.hidden = true; }
      if (activeWrap) { activeWrap.hidden = false; }

      var tr = document.createElement('tr');
      var tdTask = document.createElement('td');
      var strong = document.createElement('strong');
      strong.textContent = task.title;
      tdTask.appendChild(strong);
      if (task.description) {
        var desc = document.createElement('div');
        desc.className = 'small muted';
        desc.textContent = task.description;
        tdTask.appendChild(desc);
      }

      var tdPri = document.createElement('td');
      var priChip = document.createElement('span');
      priChip.className = 'chip ' + (task.priority === 'high' ? 'chip-warn' : 'chip-mute');
      priChip.textContent = task.priority.charAt(0).toUpperCase() + task.priority.slice(1);
      tdPri.appendChild(priChip);

      var tdAssignee = document.createElement('td');
      tdAssignee.textContent = task.assignee_name || '–';

      var tdStatus = document.createElement('td');
      var stChip = document.createElement('span');
      stChip.className = 'chip chip-warn';
      stChip.textContent = (task.status || 'Pending').charAt(0).toUpperCase() + (task.status || 'pending').slice(1);
      tdStatus.appendChild(stChip);

      var tdAction = document.createElement('td');
      tdAction.className = 'text-right';
      var delForm = document.createElement('form');
      delForm.method = 'post';
      delForm.action = task.delete_url;
      var tokInput = document.createElement('input');
      tokInput.type = 'hidden';
      tokInput.name = '_token';
      tokInput.value = csrfToken;
      var methInput = document.createElement('input');
      methInput.type = 'hidden';
      methInput.name = '_method';
      methInput.value = 'DELETE';
      var delBtn = document.createElement('button');
      delBtn.className = 'btn btn-sm btn-danger';
      delBtn.type = 'submit';
      delBtn.textContent = 'Delete';
      delForm.appendChild(tokInput);
      delForm.appendChild(methInput);
      delForm.appendChild(delBtn);
      tdAction.appendChild(delForm);

      tr.appendChild(tdTask);
      tr.appendChild(tdPri);
      tr.appendChild(tdAssignee);
      tr.appendChild(tdStatus);
      tr.appendChild(tdAction);
      activeTbody.insertBefore(tr, activeTbody.firstChild);

      if (activeCountEl) {
        activeCountEl.textContent = String((parseInt(activeCountEl.textContent, 10) || 0) + 1);
      }
    };

    suggestBtn.addEventListener('click', function () {
      var suggestUrl = suggestBtn.getAttribute('data-suggest-url');
      var storeUrl = suggestBtn.getAttribute('data-store-url');
      if (!suggestUrl) { return; }

      suggestBtn.disabled = true;
      suggestBtn.textContent = 'Suggesting...';
      suggestPanel.hidden = false;
      if (suggestStatus) { suggestStatus.textContent = 'Analyzing live sensor readings, alerts, and equipment logs...'; }
      if (suggestList) { suggestList.innerHTML = ''; }

      fetch(suggestUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({})
      })
        .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
        .then(function (result) {
          if (!result.ok || !result.data.ok || !Array.isArray(result.data.tasks)) {
            if (suggestStatus) { suggestStatus.textContent = (result.data && result.data.message) || 'Unable to generate task suggestions right now.'; }
            return;
          }

          if (suggestStatus) {
            suggestStatus.textContent = result.data.source === 'gemini'
              ? 'Generated from live greenhouse telemetry, alerts, and equipment logs.'
              : 'Generated via deterministic greenhouse rules (offline/fallback mode).';
          }

          result.data.tasks.forEach(function (item) {
            var card = document.createElement('article');
            card.className = 'ai-suggest-card';

            var meta = document.createElement('div');
            meta.className = 'cluster';
            var priChip = document.createElement('span');
            priChip.className = 'chip ' + (item.priority === 'high' ? 'chip-warn' : 'chip-mute');
            priChip.textContent = (item.priority || 'normal').toUpperCase();
            var catChip = document.createElement('span');
            catChip.className = 'chip chip-mute';
            catChip.textContent = item.category || 'Operations';
            meta.appendChild(priChip);
            meta.appendChild(catChip);

            var title = document.createElement('h3');
            title.className = 'ai-suggest-title';
            title.textContent = item.title || 'Maintenance Task';

            var reason = document.createElement('p');
            reason.className = 'small muted';
            reason.textContent = item.reason || '';

            var actions = document.createElement('div');
            actions.className = 'ai-suggest-actions';
            var addBtn = document.createElement('button');
            addBtn.type = 'button';
            addBtn.className = 'btn btn-sm btn-primary';
            addBtn.textContent = 'Add to Tasks';

            addBtn.addEventListener('click', function () {
              var assignedTo = assigneeSelect ? assigneeSelect.value : '';
              if (!assignedTo || !storeUrl) {
                if (suggestStatus) { suggestStatus.textContent = 'Please add at least one staff account before assigning tasks.'; }
                return;
              }
              addBtn.disabled = true;
              addBtn.textContent = 'Saving...';

              fetch(storeUrl, {
                method: 'POST',
                headers: {
                  'Content-Type': 'application/json',
                  'Accept': 'application/json',
                  'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                  title: item.title,
                  description: item.reason,
                  priority: item.priority || 'normal',
                  assigned_to: assignedTo
                })
              })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                .then(function (saved) {
                  if (saved.ok && saved.data.ok && saved.data.task) {
                    appendSavedTaskRow(saved.data.task);
                    addBtn.textContent = 'Added';
                  } else {
                    addBtn.disabled = false;
                    addBtn.textContent = 'Add to Tasks';
                    if (suggestStatus) { suggestStatus.textContent = (saved.data && saved.data.message) || 'Could not save task.'; }
                  }
                })
                .catch(function () {
                  addBtn.disabled = false;
                  addBtn.textContent = 'Add to Tasks';
                  if (suggestStatus) { suggestStatus.textContent = 'Network error saving task.'; }
                });
            });

            actions.appendChild(addBtn);
            card.appendChild(meta);
            card.appendChild(title);
            card.appendChild(reason);
            card.appendChild(actions);
            if (suggestList) { suggestList.appendChild(card); }
          });
        })
        .catch(function () {
          if (suggestStatus) { suggestStatus.textContent = 'Network error contacting task assistant.'; }
        })
        .finally(function () {
          suggestBtn.disabled = false;
          suggestBtn.textContent = 'Suggest Maintenance Tasks';
        });
    });
  }

  // 2. Contact Inbox Triage & Reply Draft
  var triagePanel = document.querySelector('[data-triage-panel]');
  if (triagePanel) {
    var triageBtn = triagePanel.querySelector('[data-inbox-triage-btn]');
    var triageStatus = triagePanel.querySelector('[data-triage-status]');
    var triageDraft = triagePanel.querySelector('[data-triage-draft]');
    var triageCopy = triagePanel.querySelector('[data-triage-copy]');
    var triageMailto = triagePanel.querySelector('[data-triage-mailto]');
    var triageCatBadge = document.querySelector('[data-triage-category]');
    var triagePriBadge = document.querySelector('[data-triage-priority]');

    var syncMailtoHref = function () {
      if (!triageMailto || !triageDraft) { return; }
      var email = triageDraft.getAttribute('data-email') || triageMailto.getAttribute('data-email') || '';
      var subject = triageDraft.getAttribute('data-subject') || triageMailto.getAttribute('data-subject') || '';
      if (!email) {
        var rEmailLink = document.querySelector('[data-reader-email]');
        var rSubjEl = document.querySelector('[data-reader-subject]');
        email = rEmailLink ? rEmailLink.textContent.trim() : '';
        subject = rSubjEl ? rSubjEl.textContent.trim() : '';
      }
      triageMailto.href = 'mailto:' + email + '?subject=' + encodeURIComponent('Re: ' + subject) + '&body=' + encodeURIComponent(triageDraft.value || '');
    };

    if (triageDraft) {
      triageDraft.addEventListener('input', function () {
        if (triageCopy) { triageCopy.disabled = triageDraft.value.trim() === ''; }
        syncMailtoHref();
      });
    }

    if (triageCopy && triageDraft) {
      triageCopy.addEventListener('click', function () {
        if (!triageDraft.value.trim() || !navigator.clipboard) { return; }
        navigator.clipboard.writeText(triageDraft.value).then(function () {
          triageCopy.textContent = 'Copied!';
          setTimeout(function () { triageCopy.textContent = 'Copy Draft'; }, 1800);
        }).catch(function () {});
      });
    }

    if (triageBtn) {
      triageBtn.addEventListener('click', function () {
        var url = triageBtn.getAttribute('data-triage-url');
        if (!url) { return; }

        triageBtn.disabled = true;
        triageBtn.textContent = 'Triaging...';
        if (triageStatus) { triageStatus.textContent = 'Classifying message and drafting reply...'; }

        fetch(url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({})
        })
          .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
          .then(function (result) {
            if (!result.ok || !result.data.ok) {
              if (triageStatus) { triageStatus.textContent = (result.data && result.data.message) || 'Unable to triage message.'; }
              return;
            }
            var d = result.data;
            var badgeClass = d.priority === 'urgent' ? 'chip-bad' : (d.priority === 'high' ? 'chip-warn' : 'chip-mute');
            if (triageCatBadge) {
              triageCatBadge.textContent = d.category;
              triageCatBadge.className = 'chip ' + badgeClass;
            }
            if (triagePriBadge) {
              triagePriBadge.textContent = 'Priority: ' + d.priority.charAt(0).toUpperCase() + d.priority.slice(1);
            }
            var activeRowBadge = document.querySelector('.inbox-row.is-active [data-row-triage-badge]');
            if (activeRowBadge) {
              activeRowBadge.textContent = d.category;
              activeRowBadge.className = 'chip ' + badgeClass;
            }
            if (triageDraft) {
              triageDraft.value = d.reply_draft || '';
              syncMailtoHref();
            }
            if (triageCopy) { triageCopy.disabled = !(d.reply_draft && d.reply_draft.trim()); }
            if (triageStatus) { triageStatus.textContent = d.reason || 'Triage complete.'; }
          })
          .catch(function () {
            if (triageStatus) { triageStatus.textContent = 'Network error contacting inbox assistant.'; }
          })
          .finally(function () {
            triageBtn.disabled = false;
            triageBtn.textContent = 'Triage & Draft Reply';
          });
      });
    }
  }

  // 3. CMS Field-Note Drafting from Greenhouse Logs
  var cmsDraftBar = document.querySelector('[data-cms-draft-bar]');
  if (cmsDraftBar) {
    var draftBtn = cmsDraftBar.querySelector('[data-draft-btn]');
    var draftTopic = cmsDraftBar.querySelector('[data-draft-topic]');
    var draftRange = cmsDraftBar.querySelector('[data-draft-range]');
    var draftStatus = cmsDraftBar.querySelector('[data-draft-status]');

    if (draftBtn) {
      draftBtn.addEventListener('click', function () {
        var url = draftBtn.getAttribute('data-draft-url');
        if (!url) { return; }

        draftBtn.disabled = true;
        draftBtn.textContent = 'Drafting...';
        if (draftStatus) {
          draftStatus.hidden = false;
          draftStatus.textContent = 'Summarizing sensor trends, alerts, and equipment activity...';
        }

        fetch(url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({
            topic: draftTopic ? draftTopic.value.trim() : '',
            date_range: draftRange ? draftRange.value : '7d'
          })
        })
          .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
          .then(function (result) {
            if (!result.ok || !result.data.ok || !result.data.draft) {
              if (draftStatus) { draftStatus.textContent = (result.data && result.data.message) || 'Unable to generate field-note draft.'; }
              return;
            }
            var draft = result.data.draft;
            var titleField = document.getElementById('editor-title') || document.getElementById('title');
            var catField = document.getElementById('editor-category') || document.getElementById('category');
            var summaryField = document.getElementById('editor-summary') || document.getElementById('summary');
            var bodyField = document.getElementById('editor-body') || document.getElementById('body');
            var readField = document.getElementById('editor-reading-minutes') || document.getElementById('reading_minutes');

            if (titleField && draft.title) { titleField.value = draft.title; }
            if (summaryField && draft.summary) { summaryField.value = draft.summary; }
            if (bodyField && draft.body) { bodyField.value = draft.body; }
            if (readField && draft.reading_minutes) { readField.value = String(draft.reading_minutes); }
            if (catField && draft.category) {
              if (catField.tagName === 'SELECT') {
                var matched = Array.prototype.some.call(catField.options, function (opt) { return opt.value === draft.category; });
                if (matched) { catField.value = draft.category; }
              } else {
                catField.value = draft.category;
              }
            }
            if (draftStatus) {
              draftStatus.textContent = draft.source === 'gemini'
                ? 'Draft populated from greenhouse logs using Gemini. Review and edit before saving.'
                : 'Draft populated from greenhouse logs (fallback mode). Review and edit before saving.';
            }
          })
          .catch(function () {
            if (draftStatus) { draftStatus.textContent = 'Network error contacting field-note assistant.'; }
          })
          .finally(function () {
            draftBtn.disabled = false;
            draftBtn.textContent = 'Draft from Greenhouse Logs';
          });
      });
    }
  }
})();
