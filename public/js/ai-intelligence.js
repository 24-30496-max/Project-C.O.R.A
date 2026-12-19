(function () {
    'use strict';

    function initCoraAi() {
        var root = document.getElementById('cora-ai-module');
        if (!root) { return; }

        var metaCsrf = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = (metaCsrf && metaCsrf.getAttribute('content')) || root.dataset.csrf || '';
        var analyzeUrl = root.dataset.analyzeUrl;
        var askUrl = root.dataset.askUrl;
        var deviceId = root.dataset.deviceId || 'esp32-01';
        var circumference = 339.29;

        var elScore = document.getElementById('ai-env-score');
        var elArc = document.getElementById('ai-gauge-arc');
        var elDelta = document.getElementById('ai-gauge-delta');
        var elPill = document.getElementById('ai-status-pill');
        var elErr = document.getElementById('ai-err-badge');
        var elErrText = document.getElementById('ai-err-text');
        var elModeBadge = document.getElementById('ai-mode-badge');
        var elWs = document.getElementById('ai-ws-pill');
        var elWsText = document.getElementById('ai-ws-text');
        var elInsight = document.getElementById('ai-insight-text');
        var elForecast = document.getElementById('ai-forecast-text');
        var elSync = document.getElementById('ai-tft-sync');
        var elUpdated = document.getElementById('ai-updated-at');
        var elRefreshBtn = document.getElementById('ai-refresh-btn');
        var elRefreshIcon = document.getElementById('ai-refresh-icon');
        var elRefreshLbl = document.getElementById('ai-refresh-label');
        var pushTft = document.getElementById('ai-push-tft');
        var historyList = document.getElementById('ai-history-list');

        var elTempVal = document.getElementById('ai-temp-val');
        var elHumVal = document.getElementById('ai-hum-val');
        var elSoilVal = document.getElementById('ai-soil-val');
        var elTankVal = document.getElementById('ai-tank-val');
        var elLuxVal = document.getElementById('ai-lux-val');
        var elMqVal = document.getElementById('ai-mq-val');
        var elTankCard = document.querySelector('[data-sensor="tank"]');
        var elTankPill = document.getElementById('ai-tank-pill');
        var elTankStatusText = document.getElementById('ai-tank-status-text');

        var thread = document.getElementById('ai-chat-thread');
        var form = document.getElementById('ai-chat-form');
        var input = document.getElementById('ai-chat-input');
        var sendBtn = document.getElementById('ai-send-btn');

        function setAnalyzing(isLoading) {
            if (isLoading) {
                root.setAttribute('data-state', 'analyzing');
                elScore.textContent = '--%';
                elArc.style.strokeDashoffset = '278.00';
                elDelta.textContent = 'Recalculating...';
                elPill.textContent = 'ANALYZING...';
                elPill.className = 'cora-pill cora-pill--warn';
                elRefreshLbl.textContent = 'Analyzing...';
                elRefreshBtn.disabled = true;
                elRefreshIcon.classList.add('cora-spin');
            } else {
                elRefreshLbl.textContent = 'Refresh AI Analysis';
                elRefreshBtn.disabled = false;
                elRefreshIcon.classList.remove('cora-spin');
            }
        }

        function applyAnalysis(a, updatedAt, apiError) {
            var status = String(a.status || 'OPTIMAL').toUpperCase();
            var score = Math.max(0, Math.min(100, Number(a.env_score !== undefined ? a.env_score : 98)));
            var stateKey = status === 'CRITICAL' ? 'critical' : (status === 'ATTENTION' ? 'attention' : 'optimal');

            root.setAttribute('data-state', stateKey);
            elScore.textContent = score + '%';
            elArc.style.strokeDashoffset = (circumference * (1 - score / 100)).toFixed(2);
            elDelta.textContent = a.source === 'gemini'
                ? 'Gemini 2.5 Flash'
                : (apiError ? 'Fallback (' + apiError.slice(0, 28) + ')' : 'Rule-based baseline');
            elPill.textContent = status === 'CRITICAL' ? '! CRITICAL' : (status === 'ATTENTION' ? '! ATTENTION' : '✓ OPTIMAL');
            elPill.className = 'cora-pill ' + (status === 'CRITICAL' ? 'cora-pill--crit' : (status === 'ATTENTION' ? 'cora-pill--warn' : 'cora-pill--ok'));
            elInsight.textContent = a.insight || '';
            elForecast.textContent = a.forecast || '';
            elSync.textContent = a.pushed_to_tft ? 'Pushed to TFT Page 6/6' : 'Synced with TFT Page 6/6';
            if (updatedAt) { elUpdated.textContent = 'Updated ' + updatedAt; }
            setAnalyzing(false);

            if (historyList) {
                var cls = status === 'CRITICAL' ? 'crit' : (status === 'ATTENTION' ? 'warn' : 'ok');
                var label = status.charAt(0) + status.slice(1).toLowerCase();
                var art = document.createElement('article');
                art.className = 'cora-history-item';

                var top = document.createElement('div');
                top.className = 'cora-history-top';

                var timeSpan = document.createElement('span');
                timeSpan.className = 'cora-history-time';
                timeSpan.textContent = updatedAt || 'Just now';

                var pillSpan = document.createElement('span');
                pillSpan.className = 'cora-pill cora-pill--' + cls;
                var dotSpan = document.createElement('span');
                dotSpan.className = 'cora-dot';
                pillSpan.appendChild(dotSpan);
                pillSpan.appendChild(document.createTextNode(label));

                top.appendChild(timeSpan);
                top.appendChild(pillSpan);

                var msgP = document.createElement('p');
                msgP.className = 'cora-history-text';
                msgP.textContent = 'ENV SCORE ' + score + '%. ' + (a.insight || '');

                art.appendChild(top);
                art.appendChild(msgP);
                historyList.insertBefore(art, historyList.firstChild);
            }
        }

        function applyTelemetry(t) {
            if (!t) { return; }
            if (t.temperature !== undefined && t.temperature !== null) { elTempVal.textContent = Number(t.temperature).toFixed(1) + ' °C'; }
            if (t.temp !== undefined && t.temp !== null) { elTempVal.textContent = Number(t.temp).toFixed(1) + ' °C'; }
            if (t.humidity !== undefined && t.humidity !== null) { elHumVal.textContent = Math.round(Number(t.humidity)) + ' %'; }
            if (t.soil_moisture !== undefined && t.soil_moisture !== null) { elSoilVal.textContent = Math.round(Number(t.soil_moisture)) + ' %'; }
            if (t.soil !== undefined && t.soil !== null) { elSoilVal.textContent = Math.round(Number(t.soil)) + ' %'; }
            var tank = t.water_level_cm !== undefined ? t.water_level_cm : t.tank_cm;
            if (tank !== undefined && tank !== null) {
                var tv = Number(tank);
                elTankVal.textContent = tv.toFixed(1) + ' cm';
                var st = tv > 15 ? 'crit' : (tv > 12 ? 'warn' : 'ok');
                elTankCard.setAttribute('data-status', st);
                elTankPill.className = 'cora-pill cora-pill--' + st;
                elTankStatusText.textContent = st === 'ok' ? 'Optimal' : (st === 'warn' ? 'Attention' : 'Critical');
            }
            if (t.lux !== undefined && t.lux !== null) { elLuxVal.textContent = Math.round(Number(t.lux)) + ' lx'; }
            var mq = t.air_volts !== undefined ? t.air_volts : t.mq135_v;
            if (mq !== undefined && mq !== null) { elMqVal.textContent = Number(mq).toFixed(2) + ' V'; }
            if (t.mode) { elModeBadge.textContent = String(t.mode).toUpperCase(); }
            if (t.estop) {
                elErr.hidden = false;
                elErrText.textContent = 'ERR 000: E-STOP ENGAGED';
            }
        }

        // Refresh AI Analysis (POST /admin/ai-intelligence/analyze)
        if (elRefreshBtn) {
            elRefreshBtn.addEventListener('click', function () {
                setAnalyzing(true);
                fetch(analyzeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ push_to_tft: !!(pushTft && pushTft.checked) })
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.ok && data.analysis) {
                        applyAnalysis(data.analysis, data.updated_at, data.error);
                        if (data.telemetry) { applyTelemetry(data.telemetry); }
                        elErr.hidden = !(data.active_errors && data.active_errors.length > 0);
                        if (data.active_errors && data.active_errors.length > 0) {
                            elErrText.textContent = data.active_errors[0];
                        }
                    } else {
                        setAnalyzing(false);
                    }
                })
                .catch(function (err) {
                    console.error(err);
                    setAnalyzing(false);
                });
            });
        }

        function appendFormattedInline(parent, text) {
            var str = String(text || '');
            var regex = /\*\*([^*]+)\*\*|\*([^*]+)\*/g;
            var lastIdx = 0;
            var match;

            while ((match = regex.exec(str)) !== null) {
                if (match.index > lastIdx) {
                    parent.appendChild(document.createTextNode(str.slice(lastIdx, match.index)));
                }
                if (match[1] !== undefined) {
                    var strong = document.createElement('strong');
                    if (/\b(warning|critical|alert|fault|danger)\b/i.test(match[1])) {
                        strong.className = 'cora-chat-warn';
                    }
                    strong.textContent = match[1];
                    parent.appendChild(strong);
                } else if (match[2] !== undefined) {
                    var em = document.createElement('em');
                    em.className = 'cora-chat-target';
                    em.textContent = match[2];
                    parent.appendChild(em);
                }
                lastIdx = regex.lastIndex;
            }
            if (lastIdx < str.length) {
                parent.appendChild(document.createTextNode(str.slice(lastIdx)));
            }
        }

        function appendMessage(role, text, timeLabel, telemetryTags, actionBadge, pushedToTft) {
            var row = document.createElement('div');
            row.className = 'cora-msg-row' + (role === 'user' ? ' cora-msg-row--user' : '');

            if (role !== 'user') {
                var avatar = document.createElement('div');
                avatar.className = 'cora-msg-avatar';
                avatar.setAttribute('aria-hidden', 'true');
                avatar.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/></svg>';
                row.appendChild(avatar);
            }

            var bubble = document.createElement('div');
            bubble.className = 'cora-msg-bubble ' + (role === 'user' ? 'cora-msg-bubble--user' : 'cora-msg-bubble--ai');

            var meta = document.createElement('span');
            meta.className = 'cora-msg-meta';
            meta.textContent = (role === 'user' ? 'Operator' : 'C.O.R.A. AI') + ' • ' + (timeLabel || 'Just now');

            var body = document.createElement('div');
            body.className = 'cora-msg-body';
            var normalized = String(text || '')
                .replace(/\r\n|\r/g, '\n')
                .replace(/^\s*#{1,6}\s+/gm, '')
                .replace(/`/g, '');
            var lines = normalized.split('\n');

            if (role === 'user') {
                lines.forEach(function (line, idx) {
                    body.appendChild(document.createTextNode(line));
                    if (idx < lines.length - 1) {
                        body.appendChild(document.createElement('br'));
                    }
                });
            } else {
                var currentList = null;
                lines.forEach(function (rawLine) {
                    var trimmed = rawLine.trim();
                    if (!trimmed) {
                        currentList = null;
                        return;
                    }
                    var bulletMatch = trimmed.match(/^[-•*]\s+(.*)$/);
                    if (bulletMatch) {
                        if (!currentList) {
                            currentList = document.createElement('ul');
                            currentList.className = 'cora-chat-list';
                            body.appendChild(currentList);
                        }
                        var li = document.createElement('li');
                        appendFormattedInline(li, bulletMatch[1]);
                        currentList.appendChild(li);
                    } else {
                        currentList = null;
                        var p = document.createElement('p');
                        p.className = 'cora-chat-p';
                        appendFormattedInline(p, trimmed);
                        body.appendChild(p);
                    }
                });
            }

            bubble.appendChild(meta);
            bubble.appendChild(body);

            if (actionBadge) {
                var badgeRow = document.createElement('div');
                badgeRow.className = 'cora-tel-row';
                var badge = document.createElement('span');
                badge.className = 'cora-pill cora-pill--ok cora-pill--mono';
                var dot = document.createElement('span');
                dot.className = 'cora-dot';
                dot.setAttribute('aria-hidden', 'true');
                badge.appendChild(dot);
                badge.appendChild(document.createTextNode('EXECUTED • ' + actionBadge));
                badgeRow.appendChild(badge);
                bubble.appendChild(badgeRow);
            }

            if (Array.isArray(telemetryTags) && telemetryTags.length > 0) {
                var tagRow = document.createElement('div');
                tagRow.className = 'cora-tel-row';
                telemetryTags.forEach(function (t) {
                    var tag = document.createElement('span');
                    tag.className = 'cora-tel-tag';
                    tag.textContent = t;
                    tagRow.appendChild(tag);
                });
                bubble.appendChild(tagRow);
            }

            if (role !== 'user' && pushedToTft === true) {
                var divider = document.createElement('hr');
                divider.className = 'cora-msg-divider';
                var footer = document.createElement('div');
                footer.className = 'cora-msg-footer';
                var tftBadge = document.createElement('span');
                tftBadge.className = 'cora-tft-badge';
                tftBadge.textContent = 'Pushed to TFT Page 6/6';
                footer.appendChild(tftBadge);
                bubble.appendChild(divider);
                bubble.appendChild(footer);
            }

            row.appendChild(bubble);
            thread.appendChild(row);
            thread.scrollTop = thread.scrollHeight;
        }

        function removeTypingBubble() {
            var existing = document.getElementById('cora-typing-bubble');
            if (existing) { existing.remove(); }
        }

        function showTypingBubble() {
            removeTypingBubble();
            var row = document.createElement('div');
            row.id = 'cora-typing-bubble';
            row.className = 'cora-msg-row';
            row.innerHTML =
                '<div class="cora-msg-avatar" aria-hidden="true">' +
                    '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/></svg>' +
                '</div>' +
                '<div class="cora-msg-bubble cora-msg-bubble--ai">' +
                    '<span class="cora-msg-meta">C.O.R.A. AI</span>' +
                    '<div>C.O.R.A. AI is typing<span class="cora-typing-dots" aria-hidden="true"><span></span><span></span><span></span></span></div>' +
                '</div>';
            thread.appendChild(row);
            thread.scrollTop = thread.scrollHeight;
        }

        var chatHistory = [];

        function submitQuery(text) {
            var q = String(text || '').trim();
            if (!q || (sendBtn && sendBtn.disabled)) { return; }

            appendMessage('user', q, 'Just now');
            if (input) { input.value = ''; }
            if (sendBtn) { sendBtn.disabled = true; }
            showTypingBubble();

            fetch(askUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    message: q,
                    question: q,
                    history: chatHistory.slice(-10),
                    push_to_tft: !!(pushTft && pushTft.checked)
                })
            })
            .then(function (res) {
                return res.json().then(function (data) { return { ok: res.ok, data: data }; });
            })
            .then(function (result) {
                removeTypingBubble();
                var data = result.data || {};
                if (result.ok && data.ok) {
                    var replyText = data.reply || data.answer || '';
                    chatHistory.push({ role: 'user', text: q });
                    chatHistory.push({ role: 'model', text: replyText });
                    appendMessage('ai', replyText, data.timestamp, null, data.action_badge, Boolean(data.pushed_to_tft));
                    if (data.telemetry) { applyTelemetry(data.telemetry); }
                } else {
                    var errMsg = data.error || data.reply || data.answer || data.message || 'Unable to process query right now.';
                    if (data.reply && data.error) {
                        appendMessage('ai', data.reply + '\n\n**Warning:** ' + data.error, data.timestamp || 'Error', null, data.action_badge, false);
                    } else {
                        appendMessage('ai', errMsg, 'Error');
                    }
                }
            })
            .catch(function (err) {
                console.error(err);
                removeTypingBubble();
                appendMessage('ai', 'Network error contacting C.O.R.A. AI endpoint.', 'Error');
            })
            .finally(function () {
                if (sendBtn) { sendBtn.disabled = false; }
                thread.scrollTop = thread.scrollHeight;
            });
        }

        document.querySelectorAll('.cora-prompt-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                var promptText = chip.getAttribute('data-prompt') || '';
                if (input) { input.value = promptText; }
                submitQuery(promptText);
            });
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                submitQuery(input ? input.value : '');
            });
        }

        // Subscribe to Laravel Echo / Reverb live telemetry updates
        window.addEventListener('cora:telemetry', function (e) {
            if (e.detail) {
                applyTelemetry(e.detail);
                if (elWsText) { elWsText.textContent = 'WS: CONNECTED'; }
                if (elWs) { elWs.className = 'cora-pill cora-pill--ok cora-pill--mono'; }
            }
        });

        if (window.Echo && typeof window.Echo.channel === 'function' && deviceId !== 'esp32-01') {
            window.Echo.channel('greenhouse.' + deviceId).listen('.telemetry.updated', function (payload) {
                applyTelemetry(payload);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCoraAi);
    } else {
        initCoraAi();
    }
})();
