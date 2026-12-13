'use strict';

(function () {
  var api = window.GMPlaces;
  var modalEl = document.getElementById('appointmentModal');
  var openBtn = document.getElementById('placeAppointmentBtn');
  var formEl = document.getElementById('appointmentForm');
  if (!api || !modalEl || !openBtn || !formEl || typeof api.createAppointment !== 'function') return;

  function byId(id) {
    return document.getElementById(id);
  }

  var DEFAULT_CODE = '970';
  var CODES = ['970', '972'];
  var DAY_KEYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
  var GAZA_TZ = 'Asia/Gaza';

  var doneEl = byId('appointmentDone');
  var formErrEl = byId('apptFormErr');
  var submitEl = byId('apptSubmit');
  var submitLabelEl = byId('apptSubmitLabel');
  var nameEl = byId('apptName');
  var codeEl = byId('apptCode');
  var codeBtn = byId('apptCodeBtn');
  var codeTextEl = byId('apptCodeText');
  var phoneEl = byId('apptPhone');
  var dateEl = byId('apptDate');
  var timeEl = byId('apptTime');
  var reasonEl = byId('apptReason');
  var noteEl = byId('apptNote');
  var timeHintEl = byId('apptTimeHint');
  var limitNoteEl = byId('placeAppointmentNote');

  var FIELDS = {
    name: { control: nameEl, error: byId('apptErrName') },
    phone: { control: phoneEl, error: byId('apptErrPhone') },
    date: { control: dateEl, error: byId('apptErrDate') },
    time: { control: timeEl, error: byId('apptErrTime') }
  };
  var ORDER = ['name', 'phone', 'date', 'time'];

  var state = { slug: '', hours: null, sending: false, done: false, limitHit: false };

  var toggleAttrs = {
    toggle: openBtn.getAttribute('data-bs-toggle'),
    target: openBtn.getAttribute('data-bs-target')
  };

  function t(key) {
    return typeof i18n !== 'undefined' && i18n.t ? i18n.t(key) : key;
  }

  function setI18n(node, key) {
    node.setAttribute('data-i18n', key);
    node.textContent = t(key);
  }

  function clearI18n(node) {
    node.removeAttribute('data-i18n');
    node.textContent = '';
  }

  function pad(n) {
    return n < 10 ? '0' + n : String(n);
  }

  function nextDay(value) {
    var p = value.split('-').map(Number);
    return new Date(Date.UTC(p[0], p[1] - 1, p[2] + 1)).toISOString().slice(0, 10);
  }

  function dayKeyFor(value) {
    var p = value.split('-').map(Number);
    return DAY_KEYS[new Date(Date.UTC(p[0], p[1] - 1, p[2])).getUTCDay()];
  }

  function toMinutes(hhmm) {
    var p = hhmm.split(':');
    return Number(p[0]) * 60 + Number(p[1]);
  }

  function gazaNowMinutes() {
    try {
      var parts = new Intl.DateTimeFormat('en-US', {
        timeZone: GAZA_TZ,
        hourCycle: 'h23',
        hour: 'numeric',
        minute: 'numeric'
      }).formatToParts(new Date());
      var hour = 0;
      var minute = 0;
      parts.forEach(function (part) {
        if (part.type === 'hour') hour = Number(part.value);
        else if (part.type === 'minute') minute = Number(part.value);
      });
      return (hour % 24) * 60 + minute;
    } catch (err) {
      var now = new Date();
      return now.getHours() * 60 + now.getMinutes();
    }
  }

  function slotLabel(minutes) {
    var hour = Math.floor(minutes / 60);
    var minute = minutes % 60;
    var h12 = hour % 12 === 0 ? 12 : hour % 12;
    return h12 + ':' + pad(minute) + ' ' + t(hour < 12 ? 'book.am' : 'book.pm');
  }

  function slotsFor(value) {
    var hours = state.hours;
    if (!hours || !value) return null;
    var key = dayKeyFor(value);
    var day = null;
    hours.days.forEach(function (item) {
      if (item.key === key) day = item;
    });
    if (!day || !day.open) return { closed: true, list: [] };

    var open = toMinutes(day.from);
    var close = toMinutes(day.to);
    var from = value === api.reservationWindow().min ? gazaNowMinutes() : -1;
    var list = [];
    for (var min = open; min + hours.slot <= close; min += hours.slot) {
      if (min > from) list.push(min);
    }
    return { closed: false, list: list };
  }

  function showFieldError(name, key) {
    var field = FIELDS[name];
    setI18n(field.error, key);
    field.error.classList.add('show');
    field.control.setAttribute('aria-invalid', 'true');
  }

  function clearFieldError(name) {
    var field = FIELDS[name];
    clearI18n(field.error);
    field.error.classList.remove('show');
    field.control.removeAttribute('aria-invalid');
  }

  function showFormError(key) {
    setI18n(formErrEl, key);
    formErrEl.hidden = false;
  }

  function clearErrors() {
    ORDER.forEach(clearFieldError);
    clearI18n(formErrEl);
    formErrEl.hidden = true;
  }

  function showErrors(errors) {
    var first = '';
    ORDER.forEach(function (name) {
      if (!errors || typeof errors[name] !== 'string' || !errors[name]) return;
      showFieldError(name, errors[name]);
      if (!first) first = name;
    });
    if (first) FIELDS[first].control.focus();
    return !!first;
  }

  function setHint(key) {
    if (key) {
      setI18n(timeHintEl, key);
      timeHintEl.hidden = false;
    } else {
      clearI18n(timeHintEl);
      timeHintEl.hidden = true;
    }
  }

  function updateSubmit() {
    submitEl.disabled = state.sending || state.limitHit || !state.hours;
  }

  function renderTimes() {
    var keep = timeEl.value;
    timeEl.textContent = '';

    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = t('book.timePh');
    timeEl.appendChild(placeholder);

    var result = slotsFor(dateEl.value);
    if (!result) {
      timeEl.disabled = true;
      setHint('');
      updateSubmit();
      return;
    }

    result.list.forEach(function (min) {
      var option = document.createElement('option');
      option.value = pad(Math.floor(min / 60)) + ':' + pad(min % 60);
      option.textContent = slotLabel(min);
      timeEl.appendChild(option);
    });

    if (keep) timeEl.value = keep;
    if (timeEl.value !== keep) timeEl.value = '';

    timeEl.disabled = !result.list.length;
    if (result.closed) setHint('appt.dayClosed');
    else if (!result.list.length) setHint('appt.noSlots');
    else setHint('');
    updateSubmit();
  }

  function prepareDates() {
    var win = api.reservationWindow();
    dateEl.min = win.min;
    dateEl.max = win.max;
    if (!dateEl.value) {
      var pick = win.min;
      var cursor = win.min;
      var found = false;
      while (cursor <= win.max && !found) {
        var result = slotsFor(cursor);
        if (result && result.list.length) {
          pick = cursor;
          found = true;
        }
        cursor = nextDay(cursor);
      }
      dateEl.value = pick;
    }
    renderTimes();
  }

  function setCode(code) {
    var next = CODES.indexOf(code) !== -1 ? code : DEFAULT_CODE;
    var other = next === CODES[0] ? CODES[1] : CODES[0];
    codeEl.value = next;
    codeTextEl.textContent = '+' + next;
    codeBtn.setAttribute(
      'aria-label',
      t('book.codeToggle').replace('{code}', '+' + next).replace('{other}', '+' + other)
    );
  }

  function setSending(on) {
    state.sending = on;
    if (on) submitEl.setAttribute('aria-busy', 'true');
    else submitEl.removeAttribute('aria-busy');
    setI18n(submitLabelEl, on ? 'book.sending' : 'appt.submit');
    updateSubmit();
  }

  function syncOpenBtn() {
    if (!state.limitHit) {
      if (toggleAttrs.toggle) openBtn.setAttribute('data-bs-toggle', toggleAttrs.toggle);
      if (toggleAttrs.target) openBtn.setAttribute('data-bs-target', toggleAttrs.target);
      openBtn.removeAttribute('aria-disabled');
      limitNoteEl.hidden = true;
    } else {
      openBtn.removeAttribute('data-bs-toggle');
      openBtn.removeAttribute('data-bs-target');
      openBtn.setAttribute('aria-disabled', 'true');
    }
  }

  function readForm() {
    return {
      name: nameEl.value,
      countryCode: codeEl.value,
      phone: phoneEl.value,
      date: dateEl.value,
      time: timeEl.value,
      reason: reasonEl.value,
      note: noteEl.value
    };
  }

  function resetForm() {
    formEl.reset();
    setCode(DEFAULT_CODE);
    clearErrors();
    setHint('');
    state.done = false;
    formEl.hidden = false;
    doneEl.hidden = true;
  }

  function onSent() {
    state.done = true;
    formEl.hidden = true;
    doneEl.hidden = false;
    doneEl.focus();
  }

  function onFailed(err) {
    var code = err && err.code;
    if (code === 'forbidden' && err.reason === 'plan_limit_reached') {
      state.limitHit = true;
      showFormError('appt.unavailable');
      syncOpenBtn();
      updateSubmit();
      return;
    }
    if (code === 'conflict') {
      showFieldError('time', 'appt.errTaken');
      timeEl.value = '';
      timeEl.focus();
      return;
    }
    if (code === 'validation') {
      if (!showErrors(err.errors)) showFormError('book.errServer');
      return;
    }
    if (code === 'rate_limited') showFormError('book.errRate');
    else if (code === 'network' || code === 'timeout') showFormError('book.errNetwork');
    else showFormError('book.errServer');
  }

  function onSubmit(event) {
    event.preventDefault();
    if (state.sending || !state.hours) return;

    var raw = readForm();
    clearErrors();

    var result = api.validateAppointment(raw);
    if (result.errors) {
      if (!showErrors(result.errors)) showFormError('book.errServer');
      return;
    }

    setSending(true);
    api.createAppointment(state.slug, raw).then(onSent, onFailed).then(function () {
      setSending(false);
    });
  }

  function setPlace(slug, hours) {
    var clean = typeof slug === 'string' ? slug : '';
    if (clean !== state.slug) {
      state.slug = clean;
      state.limitHit = false;
    }
    state.hours = hours && Array.isArray(hours.days) && hours.slot > 0 ? hours : null;
    openBtn.hidden = !(state.hours && clean);
    syncOpenBtn();
    updateSubmit();
    if (modalEl.classList.contains('show')) renderTimes();
  }

  openBtn.addEventListener('click', function (event) {
    if (!state.limitHit) return;
    event.preventDefault();
    event.stopPropagation();
    setI18n(limitNoteEl, 'appt.unavailable');
    limitNoteEl.hidden = false;
  });

  codeBtn.addEventListener('click', function () {
    setCode(codeEl.value === CODES[0] ? CODES[1] : CODES[0]);
    clearFieldError('phone');
  });

  setCode(DEFAULT_CODE);

  formEl.addEventListener('submit', onSubmit);

  ['name', 'phone'].forEach(function (name) {
    FIELDS[name].control.addEventListener('input', function () { clearFieldError(name); });
  });

  timeEl.addEventListener('change', function () {
    clearFieldError('date');
    clearFieldError('time');
  });

  dateEl.addEventListener('change', function () {
    clearFieldError('date');
    clearFieldError('time');
    timeEl.value = '';
    renderTimes();
  });

  modalEl.addEventListener('show.bs.modal', prepareDates);

  modalEl.addEventListener('shown.bs.modal', function () {
    if (!formEl.hidden) nameEl.focus();
  });

  modalEl.addEventListener('hidden.bs.modal', function () {
    if (state.done) resetForm();
  });

  var lastLang = document.documentElement.getAttribute('lang');
  new MutationObserver(function () {
    var lang = document.documentElement.getAttribute('lang');
    if (lang === lastLang) return;
    lastLang = lang;
    renderTimes();
    setCode(codeEl.value);
  }).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });

  window.GMAppointment = { setPlace: setPlace };
})();