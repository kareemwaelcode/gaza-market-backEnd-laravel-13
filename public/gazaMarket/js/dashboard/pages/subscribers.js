(function () {
  'use strict';

  var GM = window.GMDash;
  if (!GM) { console.error('GMDash is missing: load js/dashboard/core.js and shell.js first.'); return; }

  var closeSidebarDrawerIfNeeded = GM.closeSidebarDrawerIfNeeded;
  var closeMobileMoreSheet = GM.closeMobileMoreSheet;
  var bootIcons = GM.bootIcons;
  var GAZA_TZ = GM.GAZA_TZ;
  var updateSubscriptionRequestsNavBadge = GM.updateSubscriptionRequestsNavBadge;
  var getTodayISODate = GM.getTodayISODate;
  var parseISODate = GM.parseISODate;
  var addDaysToDate = GM.addDaysToDate;
  var addMonthsToDate = GM.addMonthsToDate;
  var formatDisplayDate = GM.formatDisplayDate;
  var escapeHtml = GM.escapeHtml;
  var showToast = GM.showToast;
  var openConfirmModal = GM.openConfirmModal;

  var LOGIN_URL = '/places/login';
  var PAGE_LIMIT = 100;
  var MAX_PAGES = 10;

  var state = { subscribers: [], requests: [], loaded: false, failed: false };
  var busy = false;

  function apiCall(method, path, body) {
    if (typeof GM.apiCall !== 'function') {
      return Promise.resolve({ ok: false, status: 0, code: 'NETWORK' });
    }
    return GM.apiCall(method, path, body);
  }

  function handleAuth(res) {
    if (res && (res.status === 401 || res.status === 419)) {
      window.location.href = LOGIN_URL;
      return true;
    }
    return false;
  }

  function failureMessage(res) {
    switch (res && res.code) {
      case 'NETWORK': return 'تعذّر الاتصال بالسيرفر، تأكد من الإنترنت وجرّب مرة ثانية';
      case 'RATE_LIMITED': return 'طلبات كثيرة بوقت قصير، استنى شوي وجرّب';
      case 'NOT_FOUND': return 'العنصر غير موجود أو نوع نشاطك ما بيدعم هذه الصفحة';
      case 'ALREADY_HANDLED': return 'هذا الطلب انعالج من قبل';
      case 'VALIDATION': return 'تأكد من البيانات المدخلة وجرّب مرة ثانية';
      default: return 'صار خطأ بالسيرفر، جرّب مرة ثانية';
    }
  }

  function fetchAll(path) {
    var collected = [];
    function page(cursor, n) {
      var sep = path.indexOf('?') === -1 ? '?' : '&';
      var url = path + sep + 'limit=' + PAGE_LIMIT + (cursor ? '&cursor=' + encodeURIComponent(cursor) : '');
      return apiCall('GET', url).then(function (res) {
        if (!res.ok) return res;
        collected = collected.concat(Array.isArray(res.data) ? res.data : []);
        var meta = res.meta || {};
        if (meta.has_more && meta.next_cursor && n < MAX_PAGES) return page(meta.next_cursor, n + 1);
        res.data = collected;
        return res;
      });
    }
    return page(null, 1);
  }

  function loadSubscribers() {
    return fetchAll('/subscribers').then(function (res) {
      if (res.ok) state.subscribers = res.data;
      return res;
    });
  }

  function loadRequests() {
    return fetchAll('/subscription-requests?status=pending').then(function (res) {
      if (res.ok) state.requests = res.data;
      return res;
    });
  }

  function finishLoad(res, render) {
    if (!res.ok && handleAuth(res)) return;
    state.loaded = true;
    state.failed = !res.ok;
    if (!res.ok) showToast(failureMessage(res), { icon: 'x', danger: true });
    render();
  }

  function reloadSubscribers() {
    return loadSubscribers().then(function (res) { finishLoad(res, renderSubscribersPage); });
  }

  function reloadRequests() {
    return loadRequests().then(function (res) { finishLoad(res, renderSubscriptionRequestsPage); });
  }

  // ينفذ عملية كتابة بقفل ضد الضغط المزدوج. يرجع Promise<{ok}> بعد إظهار الخطأ إن وجد.
  function mutate(method, path, body) {
    if (busy) return Promise.resolve({ ok: false, busy: true });
    busy = true;
    return apiCall(method, path, body).then(function (res) {
      busy = false;
      if (handleAuth(res)) return { ok: false, handled: true };
      if (!res.ok) showToast(failureMessage(res), { icon: 'x', danger: true });
      return res;
    }, function () {
      busy = false;
      return { ok: false };
    });
  }

  var WHATSAPP_NATIONAL_RE = /^5[0-9]{8}$/;

  function normalizeWhatsappNumber(raw, countryCode) {
    var code = String(countryCode || '970');
    var digits = String(raw == null ? '' : raw).replace(/\D/g, '');
    if (digits.indexOf('00') === 0) digits = digits.slice(2);
    if (digits.indexOf(code) === 0 && digits.length === code.length + 9) digits = digits.slice(code.length);
    else if (digits.charAt(0) === '0') digits = digits.slice(1);
    return WHATSAPP_NATIONAL_RE.test(digits) ? digits : '';
  }

  function whatsappForDisplay(item) {
    var normalized = normalizeWhatsappNumber(item.whatsapp, item.countryCode);
    return '+' + (item.countryCode || '970') + (normalized || item.whatsapp);
  }

  function getVisibleSubscriptionRequests() {
    return state.requests;
  }

  function findSubscriptionRequestById(id) {
    for (var i = 0; i < state.requests.length; i++) {
      if (state.requests[i].id === id) return state.requests[i];
    }
    return null;
  }

  function formatRequestDateTime(timestamp) {
    try {
      return new Intl.DateTimeFormat('ar', {
        day: 'numeric',
        month: 'long',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: GAZA_TZ
      }).format(new Date(timestamp));
    } catch (err) {
      return new Date(timestamp).toLocaleString();
    }
  }

  function renderSubscriptionRequestsPage() {
    var tbody = document.getElementById('req-table-body');
    var cardsWrap = document.getElementById('req-cards-wrap');
    var dataWrap = document.getElementById('req-data-wrap');
    var emptyState = document.getElementById('req-empty-state');
    if (!tbody) return;
    if (isSubscriptionRequestsLocked()) return;

    var list = getVisibleSubscriptionRequests();

    if (!state.loaded) {
      if (dataWrap) dataWrap.style.display = 'none';
      if (emptyState) emptyState.style.display = 'none';
      return;
    }

    var rowsHtml = '';
    var cardsHtml = '';

    list.forEach(function (req) {
      var whatsappDisplay = '+' + (req.countryCode || '970') + req.whatsapp;
      var avatarLetter = escapeHtml((req.name || '').trim().charAt(0) || '؟');
      var durationLabel = DURATION_LABELS[req.duration] || req.duration;
      var dateLabel = formatRequestDateTime(req.createdAt);
      var startParsed = req.startDate ? parseISODate(req.startDate) : null;
      var startLabel = startParsed && !isNaN(startParsed.getTime()) ? formatDisplayDate(startParsed) : '—';

      rowsHtml +=
        '<tr>' +
          '<td><div class="flex gap-12">' +
              '<div class="avatar">' + avatarLetter + '</div>' +
              '<div>' +
                '<div style="font-weight:700;display:flex;align-items:center;gap:6px;">' +
                  escapeHtml(req.name) +
                  '<span class="badge amber">جديد</span>' +
                '</div>' +
                '<div class="sub" style="font-size:12px;color:var(--db-text-tertiary);">' +
                  (req.note ? escapeHtml(req.note) : 'لا يوجد') +
                '</div>' +
              '</div>' +
            '</div>' +
          '</td>' +
          '<td><div class="flex gap-8">' +
              '<i data-lucide="message-circle" class="icon" style="color:var(--db-text-tertiary);"></i>' +
              '<span class="mono">' + escapeHtml(whatsappDisplay) + '</span>' +
            '</div></td>' +
          '<td>' + durationLabel + '</td>' +
          '<td>' + escapeHtml(startLabel) + '</td>' +
          '<td class="mono" style="direction:ltr;text-align:right;">' + dateLabel + '</td>' +
          '<td>' +
            '<div class="flex gap-8">' +
              '<button type="button" class="btn btn-primary btn-sm" data-action="approve-request" data-id="' + escapeHtml(req.id) + '">موافقة</button>' +
              '<button type="button" class="btn btn-danger btn-sm" data-action="reject-request" data-id="' + escapeHtml(req.id) + '">رفض</button>' +
            '</div>' +
          '</td>' +
        '</tr>';

      cardsHtml +=
        '<div class="sub-card" data-id="' + escapeHtml(req.id) + '">' +
          '<div class="sub-card-top">' +
            '<span class="badge amber">جديد</span>' +
            '<div class="sub-card-name">' + escapeHtml(req.name) + '</div>' +
          '</div>' +
          '<div class="sub-card-row mono">' +
            '<i data-lucide="message-circle" class="icon"></i>' +
            '<span>' + escapeHtml(whatsappDisplay) + '</span>' +
          '</div>' +
          '<div class="sub-card-row">' + durationLabel + ' \u00b7 ' + dateLabel + '</div>' +
          '<div class="sub-card-row">\u0627\u0644\u0628\u062f\u0621 \u0627\u0644\u0645\u0637\u0644\u0648\u0628: ' + escapeHtml(startLabel) + '</div>' +
          (req.note ? '<div class="sub-card-note">' + escapeHtml(req.note) + '</div>' : '') +
          '<div class="sub-card-actions" style="grid-template-columns:repeat(2,1fr);">' +
            '<button type="button" class="btn btn-primary btn-sm" data-action="approve-request" data-id="' + escapeHtml(req.id) + '">' +
              '<i data-lucide="check" class="icon"></i> موافقة' +
            '</button>' +
            '<button type="button" class="btn btn-danger btn-sm" data-action="reject-request" data-id="' + escapeHtml(req.id) + '">' +
              '<i data-lucide="x" class="icon"></i> رفض' +
            '</button>' +
          '</div>' +
        '</div>';
    });

    tbody.innerHTML = rowsHtml;
    if (cardsWrap) cardsWrap.innerHTML = cardsHtml;

    if (dataWrap && emptyState) {
      var hasRequests = list.length > 0;
      dataWrap.style.display = hasRequests ? '' : 'none';
      emptyState.style.display = hasRequests ? 'none' : '';
    }

    updateSubscriptionRequestsNavBadge(list.length);

    bootIcons();
  }

  window.renderSubscriptionRequestsPage = renderSubscriptionRequestsPage;

  function initSubscriptionRequestActions() {
    document.addEventListener('click', function (e) {
      var approveBtn = e.target.closest && e.target.closest('[data-action="approve-request"]');
      if (approveBtn) {
        var idToApprove = approveBtn.getAttribute('data-id');
        var reqToApprove = findSubscriptionRequestById(idToApprove);
        if (!reqToApprove) return;

        openConfirmModal({
          icon: 'thumbs-up',
          danger: false,
          title: 'الموافقة على الطلب؟',
          message: 'رح يتم إضافة «<strong>' + escapeHtml(reqToApprove.name) + '</strong>» كمشترك نشط.',
          confirmLabel: 'موافقة وإضافة',
          cancelLabel: 'إلغاء',
          onConfirm: function () {
            mutate('POST', '/subscription-requests/' + encodeURIComponent(idToApprove) + '/accept').then(function (res) {
              if (res.ok) showToast('تمت الموافقة وإضافة المشترك', { icon: 'user-check' });
              if (res.ok || res.code === 'ALREADY_HANDLED' || res.code === 'NOT_FOUND') return reloadRequests();
            });
          }
        });
        return;
      }

      var rejectBtn = e.target.closest && e.target.closest('[data-action="reject-request"]');
      if (rejectBtn) {
        var idToReject = rejectBtn.getAttribute('data-id');
        var reqToReject = findSubscriptionRequestById(idToReject);
        var nameHtml = reqToReject ? '<strong>' + escapeHtml(reqToReject.name) + '</strong>' : 'هذا الطلب';

        openConfirmModal({
          icon: 'x',
          danger: true,
          title: 'رفض الطلب؟',
          message: 'رح يتم رفض طلب «' + nameHtml + '» وإخفاؤه من القائمة.',
          confirmLabel: 'رفض الطلب',
          cancelLabel: 'تراجع',
          onConfirm: function () {
            mutate('POST', '/subscription-requests/' + encodeURIComponent(idToReject) + '/reject').then(function (res) {
              if (res.ok) showToast('تم رفض الطلب', { icon: 'x', danger: true });
              if (res.ok || res.code === 'ALREADY_HANDLED' || res.code === 'NOT_FOUND') return reloadRequests();
            });
          }
        });
        return;
      }
    });
  }

  var DURATION_LABELS = { day: 'يومي', week: 'أسبوعي', month: 'شهري' };

  function computeSubscriberExpiryDate(subscriber) {
    var start = parseISODate(subscriber.startDate);
    if (subscriber.duration === 'day') return addDaysToDate(start, 1);
    if (subscriber.duration === 'week') return addDaysToDate(start, 7);
    return addMonthsToDate(start, 1);
  }

  function isSubscriberExpired(subscriber) {
    var expiry = computeSubscriberExpiryDate(subscriber);
    var today = parseISODate(getTodayISODate());
    return expiry.getTime() < today.getTime();
  }

  function findSubscriberById(id) {
    for (var i = 0; i < state.subscribers.length; i++) {
      if (state.subscribers[i].id === id) return state.subscribers[i];
    }
    return null;
  }

  function buildSubscriberStatusBadge(sub, expired) {
    if (sub.stopped) return '<span class="badge gray"><span>\u25cf</span> متوقف</span>';
    if (expired) return '<span class="badge red"><span>\u25cf</span> منتهي</span>';
    return '<span class="badge green"><span>\u25cf</span> نشط</span>';
  }

  function renderSubscribersPage() {
    var tbody = document.getElementById('sub-table-body');
    var cardsWrap = document.getElementById('sub-cards-wrap');
    var dataWrap = document.getElementById('sub-data-wrap');
    var emptyState = document.getElementById('sub-empty-state');
    var statExpiredEl = document.getElementById('sub-stat-expired');
    var statActiveEl = document.getElementById('sub-stat-active');
    var statTotalEl = document.getElementById('sub-stat-total');
    if (!tbody) return;

    if (!state.loaded) {
      if (dataWrap) dataWrap.style.display = 'none';
      if (emptyState) emptyState.style.display = 'none';
      return;
    }

    var list = state.subscribers;
    var expiredCount = 0;
    var activeCount = 0;

    var rowsHtml = '';
    var cardsHtml = '';

    list.forEach(function (sub) {
      var startDate = parseISODate(sub.startDate);
      var expiryDate = computeSubscriberExpiryDate(sub);
      var expired = isSubscriberExpired(sub);

      if (sub.stopped) {
      } else if (expired) {
        expiredCount++;
      } else {
        activeCount++;
      }

      var statusBadge = buildSubscriberStatusBadge(sub, expired);
      var whatsappDisplay = whatsappForDisplay(sub);
      var avatarLetter = escapeHtml((sub.name || '').trim().charAt(0) || '؟');
      var todayForDiff = parseISODate(getTodayISODate());
      var diffDays = Math.round((expiryDate.getTime() - todayForDiff.getTime()) / 86400000);
      var remainingLine = diffDays >= 0
        ? 'متبقي ' + diffDays + ' يوم'
        : 'منتهي منذ ' + Math.abs(diffDays) + ' يوم';
      var durationLabel = DURATION_LABELS[sub.duration] || sub.duration;

      rowsHtml +=
        '<tr>' +
          '<td><div class="flex gap-12">' +
              '<div class="avatar">' + avatarLetter + '</div>' +
              '<div>' +
                '<div style="font-weight:700;">' + escapeHtml(sub.name) + '</div>' +
                (sub.note ? '<div class="sub" style="font-size:12px;color:var(--db-text-tertiary);">' + escapeHtml(sub.note) + '</div>' : '') +
              '</div>' +
            '</div>' +
          '</td>' +
          '<td><div class="flex gap-8">' +
              '<i data-lucide="message-circle" class="icon" style="color:var(--db-text-tertiary);"></i>' +
              '<span class="mono">' + escapeHtml(whatsappDisplay) + '</span>' +
            '</div></td>' +
          '<td>' + durationLabel + '</td>' +
          '<td>' +
              '<div>' + formatDisplayDate(expiryDate) + '</div>' +
              '<div class="sub" style="font-size:12px;color:var(--db-text-tertiary);">' + remainingLine + '</div>' +
            '</td>' +
          '<td>' + statusBadge + '</td>' +
          '<td>' +
            '<div class="flex gap-8">' +
              '<button type="button" class="icon-btn" data-action="delete-subscriber" data-id="' + escapeHtml(sub.id) + '" aria-label="حذف" title="حذف"><i data-lucide="trash-2" class="icon"></i></button>' +
              '<button type="button" class="icon-btn" data-action="stop-subscriber" data-id="' + escapeHtml(sub.id) + '" aria-label="إيقاف" title="إيقاف"><i data-lucide="ban" class="icon"></i></button>' +
              '<button type="button" class="icon-btn" data-action="renew-subscriber" data-id="' + escapeHtml(sub.id) + '" aria-label="تجديد" title="تجديد"><i data-lucide="refresh-cw" class="icon"></i></button>' +
              '<button type="button" class="icon-btn" data-action="edit-subscriber" data-id="' + escapeHtml(sub.id) + '" aria-label="تعديل" title="تعديل"><i data-lucide="pencil" class="icon"></i></button>' +
            '</div>' +
          '</td>' +
        '</tr>';

      cardsHtml +=
        '<div class="sub-card" data-id="' + escapeHtml(sub.id) + '">' +
          '<div class="sub-card-top">' +
            statusBadge +
            '<div class="sub-card-name">' + escapeHtml(sub.name) + '</div>' +
          '</div>' +
          '<div class="sub-card-row mono">' +
            '<i data-lucide="message-circle" class="icon"></i>' +
            '<span>' + escapeHtml(whatsappDisplay) + '</span>' +
          '</div>' +
          '<div class="sub-card-row">' +
            durationLabel + ' \u00b7 ' + formatDisplayDate(startDate) + ' \u2190 ' + formatDisplayDate(expiryDate) +
          '</div>' +
          (sub.note ? '<div class="sub-card-note">' + escapeHtml(sub.note) + '</div>' : '') +
          '<div class="sub-card-actions">' +
            '<button type="button" class="btn btn-sm btn-danger" data-action="delete-subscriber" data-id="' + escapeHtml(sub.id) + '">' +
              '<i data-lucide="trash-2" class="icon"></i> حذف' +
            '</button>' +
            '<button type="button" class="btn btn-sm btn-ghost" data-action="stop-subscriber" data-id="' + escapeHtml(sub.id) + '">' +
              '<i data-lucide="ban" class="icon"></i> إلغاء' +
            '</button>' +
            '<button type="button" class="btn btn-sm btn-ghost" data-action="edit-subscriber" data-id="' + escapeHtml(sub.id) + '">' +
              '<i data-lucide="pencil" class="icon"></i> تعديل' +
            '</button>' +
          '</div>' +
          '<button type="button" class="btn btn-primary sub-card-renew" data-action="renew-subscriber" data-id="' + escapeHtml(sub.id) + '">' +
            '<i data-lucide="refresh-cw" class="icon"></i> تجديد' +
          '</button>' +
        '</div>';
    });

    tbody.innerHTML = rowsHtml;
    if (cardsWrap) cardsWrap.innerHTML = cardsHtml;

    if (statExpiredEl) statExpiredEl.textContent = String(expiredCount);
    if (statActiveEl) statActiveEl.textContent = String(activeCount);
    if (statTotalEl) statTotalEl.textContent = String(list.length);

    if (dataWrap && emptyState) {
      var hasSubscribers = list.length > 0;
      dataWrap.style.display = hasSubscribers ? '' : 'none';
      emptyState.style.display = hasSubscribers ? 'none' : '';
    }

    bootIcons();
  }

  window.renderSubscribersPage = renderSubscribersPage;

  function initSubscriberAddPanel() {
    var panel = document.getElementById('sap-panel');
    var scrim = document.getElementById('sap-scrim');
    if (!panel) return;

    var titleEl = document.getElementById('sap-title');
    var subtitleEl = document.getElementById('sap-subtitle');
    var nameInput = document.getElementById('sap-name');
    var whatsappInput = document.getElementById('sap-whatsapp');
    var countryCodeBtn = document.getElementById('sap-country-code');
    var countryCodeLabel = countryCodeBtn ? countryCodeBtn.querySelector('.phone-cc-text') : null;
    var durationGroup = document.getElementById('sap-duration-group');
    var amountInput = document.getElementById('sap-amount');
    var startDateInput = document.getElementById('sap-start-date');
    var noteInput = document.getElementById('sap-note');
    var saveBtn = document.getElementById('sap-save-btn');
    var saveBtnLabel = saveBtn ? saveBtn.innerHTML : '';

    var selectedDuration = 'month';
    var editingId = null;

    function getCountryCode() {
      return (countryCodeBtn && countryCodeBtn.getAttribute('data-value')) || '970';
    }

    function setCountryCode(value) {
      if (!countryCodeBtn) return;
      var code = String(value || '970');
      countryCodeBtn.setAttribute('data-value', code);
      if (countryCodeLabel) countryCodeLabel.textContent = '+' + code;
      countryCodeBtn.setAttribute('aria-label', 'مفتاح الدولة +' + code + ' — اضغط للتبديل');
    }

    if (countryCodeBtn) {
      countryCodeBtn.addEventListener('click', function () {
        setCountryCode(getCountryCode() === '970' ? '972' : '970');
        if (whatsappInput) whatsappInput.focus();
      });
    }

    function setDuration(value) {
      selectedDuration = value;
      if (!durationGroup) return;
      durationGroup.querySelectorAll('.seg-btn').forEach(function (btn) {
        btn.classList.toggle('active', btn.getAttribute('data-value') === value);
      });
    }

    function resetForm() {
      if (nameInput) nameInput.value = '';
      if (whatsappInput) whatsappInput.value = '';
      setCountryCode('970');
      if (amountInput) amountInput.value = '';
      if (noteInput) noteInput.value = '';
      if (startDateInput) startDateInput.value = getTodayISODate();
      setDuration('month');
    }

    function fillFormFromSubscriber(sub) {
      if (nameInput) nameInput.value = sub.name || '';
      if (whatsappInput) whatsappInput.value = normalizeWhatsappNumber(sub.whatsapp, sub.countryCode) || sub.whatsapp || '';
      setCountryCode(sub.countryCode || '970');
      if (amountInput) amountInput.value = sub.amount != null ? sub.amount : '';
      if (noteInput) noteInput.value = sub.note || '';
      if (startDateInput) startDateInput.value = sub.startDate || getTodayISODate();
      setDuration(sub.duration || 'month');
    }

    function open(subscriberToEdit) {
      closeSidebarDrawerIfNeeded();
      closeMobileMoreSheet();

      editingId = subscriberToEdit ? subscriberToEdit.id : null;

      if (subscriberToEdit) {
        fillFormFromSubscriber(subscriberToEdit);
        if (titleEl) titleEl.textContent = 'تعديل مشترك';
        if (subtitleEl) subtitleEl.textContent = 'تحديث بيانات اشتراك ' + (subscriberToEdit.name || '');
        if (saveBtn) saveBtn.innerHTML = '<i data-lucide="check" class="icon"></i> حفظ التعديلات';
      } else {
        resetForm();
        if (titleEl) titleEl.textContent = 'إضافة مشترك';
        if (subtitleEl) subtitleEl.textContent = 'أدخل بيانات المشترك الجديد';
        if (saveBtn) saveBtn.innerHTML = saveBtnLabel;
      }

      panel.classList.add('open');
      if (scrim) scrim.classList.add('open');
      document.body.style.overflow = 'hidden';
      bootIcons();
      if (nameInput) nameInput.focus();
    }

    function close() {
      panel.classList.remove('open');
      if (scrim) scrim.classList.remove('open');
      document.body.style.overflow = '';
      editingId = null;
    }

    document.addEventListener('click', function (e) {
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-subscriber-add"]');
      if (openTrigger) {
        e.preventDefault();
        open(null);
        return;
      }
      var editTrigger = e.target.closest && e.target.closest('[data-action="edit-subscriber"]');
      if (editTrigger) {
        e.preventDefault();
        var subToEdit = findSubscriberById(editTrigger.getAttribute('data-id'));
        if (subToEdit) open(subToEdit);
        return;
      }
      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-subscriber-add"]');
      if (closeTrigger) {
        close();
        return;
      }
      var segBtn = e.target.closest && e.target.closest('#sap-duration-group .seg-btn');
      if (segBtn) setDuration(segBtn.getAttribute('data-value'));
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });

    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var name = nameInput ? nameInput.value.trim() : '';
        var whatsapp = whatsappInput ? whatsappInput.value.trim() : '';

        if (!name) { if (nameInput) nameInput.focus(); return; }
        if (!whatsapp) { if (whatsappInput) whatsappInput.focus(); return; }

        whatsapp = normalizeWhatsappNumber(whatsapp, getCountryCode());
        if (!whatsapp) {
          showToast('رقم الواتساب غير صحيح. اكتب 9 أرقام تبدأ بـ 5، مثل 592194533', { icon: 'x', danger: true });
          if (whatsappInput) whatsappInput.focus();
          return;
        }

        var body = {
          name: name,
          countryCode: getCountryCode(),
          whatsapp: whatsapp,
          duration: selectedDuration,
          amount: amountInput && amountInput.value !== '' ? Number(amountInput.value) : 0,
          startDate: startDateInput && startDateInput.value ? startDateInput.value : getTodayISODate(),
          note: noteInput ? noteInput.value.trim() : ''
        };

        var wasEditing = !!editingId;
        var request = wasEditing
          ? mutate('PATCH', '/subscribers/' + encodeURIComponent(editingId), body)
          : mutate('POST', '/subscribers', body);

        request.then(function (res) {
          if (!res.ok) return;
          close();
          showToast(wasEditing ? 'تم حفظ التعديلات' : 'تمت إضافة المشترك', { icon: 'check-circle' });
          return reloadSubscribers();
        });
      });
    }
  }

  function initSubscriberActions() {
    document.addEventListener('click', function (e) {
      var deleteBtn = e.target.closest && e.target.closest('[data-action="delete-subscriber"]');
      if (deleteBtn) {
        var idToDelete = deleteBtn.getAttribute('data-id');
        var subToDelete = findSubscriberById(idToDelete);
        var nameHtml = subToDelete ? '<strong>' + escapeHtml(subToDelete.name) + '</strong>' : 'هذا المشترك';

        openConfirmModal({
          icon: 'trash-2',
          danger: true,
          title: 'حذف المشترك؟',
          message: 'سيتم حذف «' + nameHtml + '» نهائياً',
          confirmLabel: 'حذف',
          cancelLabel: 'إلغاء',
          onConfirm: function () {
            mutate('DELETE', '/subscribers/' + encodeURIComponent(idToDelete)).then(function (res) {
              if (res.ok || res.code === 'NOT_FOUND') return reloadSubscribers();
            });
          }
        });
        return;
      }

      var stopBtn = e.target.closest && e.target.closest('[data-action="stop-subscriber"]');
      if (stopBtn) {
        var idToStop = stopBtn.getAttribute('data-id');
        mutate('POST', '/subscribers/' + encodeURIComponent(idToStop) + '/toggle-stop').then(function (res) {
          if (!res.ok) return;
          var nowStopped = !!(res.data && res.data.stopped);
          showToast(nowStopped ? 'تم إلغاء الاشتراك' : 'تم إعادة تفعيل الاشتراك', {
            icon: nowStopped ? 'ban' : 'check-circle',
            danger: nowStopped
          });
          return reloadSubscribers();
        });
        return;
      }

      var renewBtn = e.target.closest && e.target.closest('[data-action="renew-subscriber"]');
      if (renewBtn) {
        var idToRenew = renewBtn.getAttribute('data-id');
        mutate('POST', '/subscribers/' + encodeURIComponent(idToRenew) + '/renew').then(function (res) {
          if (!res.ok) return;
          showToast('تم تجديد الاشتراك', { icon: 'refresh-cw' });
          return reloadSubscribers();
        });
        return;
      }
    });
  }

  GM.registerPage('subscribers', {
    partials: [['#subscriber-add-slot', 'subscriber-add-panel.html']],
    init: function () {
      renderSubscribersPage();
      initSubscriberAddPanel();
      initSubscriberActions();
      reloadSubscribers();
    }
  });

  function isSubscriptionRequestsLocked() {
    return typeof GM.isFeatureLockedForPlan === 'function' && GM.isFeatureLockedForPlan('subscriptionRequests');
  }

  function showSubscriptionRequestsLockedState() {
    var dataWrap = document.getElementById('req-data-wrap');
    var emptyState = document.getElementById('req-empty-state');
    if (dataWrap) dataWrap.style.display = 'none';
    if (!emptyState) return;
    emptyState.style.display = '';
    emptyState.innerHTML =
      '<i data-lucide="lock" class="icon"></i>' +
      '<div class="title">طلبات الاشتراك متاحة في الباقة المدفوعة</div>' +
      '<div class="sub">اشترك بالباقة المدفوعة ليظهر زر «اطلب اشتراك» في صفحة مساحتك وتوصلك الطلبات هون.</div>' +
      '<a href="/places/packages" class="btn btn-primary btn-sm">اشترك بالباقة المدفوعة</a>';
    bootIcons();
  }

  GM.registerPage('subscription-requests', {
    init: function () {
      if (isSubscriptionRequestsLocked()) {
        showSubscriptionRequestsLockedState();
        return;
      }
      renderSubscriptionRequestsPage();
      initSubscriptionRequestActions();
      reloadRequests();
    }
  });

})();