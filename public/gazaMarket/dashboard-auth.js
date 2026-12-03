(function () {
  'use strict';

  var THEME_STORAGE_KEY = 'gaza-market-dashboard-theme';
  var DASHBOARD_URL = '/places/dashboard';
  var PURPOSE = 'dashboard';
  var CODE_LENGTH = 6;

  // الرقم المحلي 059/056 أو بصيغة دولية 970/972؛ السيرفر يوحّد الصيغة بنفسه.
  var PHONE_PATTERN = /^(?:0|97[02])5[69]\d{7}$/;

  var MESSAGES = {
    NETWORK: 'تعذّر الاتصال بالخادم. تأكد من الإنترنت وحاول مرة ثانية.',
    SERVER: 'حصل خطأ غير متوقع. حاول مرة ثانية بعد قليل.',
    RATE_LIMITED: 'محاولات كثيرة. حاول مرة ثانية بعد قليل.',
    THROTTLED: 'لا يمكن إرسال كود الآن. حاول مرة ثانية بعد قليل.',
    VALIDATION: 'تحقق من الرقم وحاول مرة ثانية.',
    INVALID_PHONE: 'اكتب رقماً صحيحاً بصيغة 059… أو 056…، أو بدءاً بـ 970 أو 972',
    INVALID_CODE: 'الكود غير صحيح أو انتهت صلاحيته. اطلب كوداً جديداً إن لزم.',
    FORBIDDEN: 'هذا الرقم غير مرتبط بنشاط مقبول في لوحة التحكم.',
    CSRF: 'انتهت صلاحية الصفحة. أعد تحميلها وحاول مرة ثانية.'
  };

  function icons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
  }

  function digits(value) {
    return String(value || '')
      .replace(/[\u0660-\u0669]/g, function (d) { return String(d.charCodeAt(0) - 0x0660); })
      .replace(/[\u06F0-\u06F9]/g, function (d) { return String(d.charCodeAt(0) - 0x06F0); })
      .replace(/[^0-9]/g, '');
  }

  function byId(id) { return document.getElementById(id); }

  function setFieldError(fieldId, errorId, message) {
    var field = byId(fieldId);
    var el = byId(errorId);
    if (field) field.classList.toggle('has-error', !!message);
    if (el) el.textContent = message || '';
  }

  function showAlert(message) {
    var box = byId('login-alert');
    var text = byId('login-alert-text');
    if (!box || !text) return;
    text.textContent = message;
    box.hidden = false;
  }

  function hideAlert() {
    var box = byId('login-alert');
    if (box) box.hidden = true;
  }

  function errorText(res) {
    if ((res.code === 'THROTTLED' || res.code === 'RATE_LIMITED') && res.retryAfter > 0) {
      var minutes = Math.ceil(res.retryAfter / 60);
      return 'محاولات كثيرة. حاول مرة ثانية بعد ' + (minutes <= 1 ? 'دقيقة' : minutes + ' دقائق') + '.';
    }
    return MESSAGES[res.code] || MESSAGES.SERVER;
  }

  function maskPhone(phone) {
    return phone.slice(0, 3) + ' •••••• ' + phone.slice(-3);
  }

  function wireTheme() {
    function apply(theme) {
      var dark = theme === 'dark';
      document.body.classList.toggle('dark-mode', dark);
      var btn = document.querySelector('[data-action="toggle-theme"]');
      if (btn) {
        btn.innerHTML = '<i data-lucide="' + (dark ? 'sun' : 'moon') + '" class="icon"></i>';
        btn.setAttribute('aria-label', dark ? 'التبديل إلى الوضع الفاتح' : 'التبديل إلى الوضع الليلي');
        icons();
      }
    }

    var stored = null;
    try { stored = localStorage.getItem(THEME_STORAGE_KEY); } catch (err) {}
    apply(stored === 'dark' ? 'dark' : 'light');

    document.addEventListener('click', function (e) {
      if (!(e.target.closest && e.target.closest('[data-action="toggle-theme"]'))) return;
      var next = document.body.classList.contains('dark-mode') ? 'light' : 'dark';
      apply(next);
      try { localStorage.setItem(THEME_STORAGE_KEY, next); } catch (err) {}
    });
  }

  function wireLogin() {
    var phoneStep = byId('login-phone-step');
    var codeStep = byId('login-code-step');
    var phoneForm = byId('login-form');
    var codeForm = byId('login-code-form');
    var phoneInput = byId('login-whatsapp');
    var phoneBtn = byId('login-submit');
    var codeBtn = byId('login-code-submit');
    var codeWrap = byId('login-code-inputs');
    var target = byId('login-code-target');
    var resendBtn = byId('login-resend-btn');
    var changeBtn = byId('login-change-number');
    if (!phoneStep || !codeStep || !phoneForm || !codeForm || !phoneInput || !phoneBtn ||
        !codeBtn || !codeWrap || !target || !resendBtn || !changeBtn) return;

    var api = window.GMAuthApi;
    var codeInputs = Array.prototype.slice.call(codeWrap.querySelectorAll('.auth-code-input'));
    var phoneHtml = phoneBtn.innerHTML;
    var codeHtml = codeBtn.innerHTML;
    var phone = '';
    var busy = false;
    var timer = null;
    var resendAt = 0;

    function codeValue() { return codeInputs.map(function (i) { return i.value; }).join(''); }
    function clearCode() { codeInputs.forEach(function (i) { i.value = ''; }); }

    function showStep(name) {
      phoneStep.hidden = name !== 'phone';
      codeStep.hidden = name !== 'code';
      hideAlert();
      setFieldError('login-whatsapp-field', 'login-whatsapp-error', '');
      setFieldError('login-code-field', 'login-code-error', '');
    }

    function release() {
      busy = false;
      phoneBtn.disabled = false;
      phoneBtn.innerHTML = phoneHtml;
      codeBtn.disabled = false;
      codeBtn.innerHTML = codeHtml;
      icons();
    }

    function tick() {
      var left = Math.ceil((resendAt - Date.now()) / 1000);
      if (left > 0) {
        resendBtn.disabled = true;
        resendBtn.textContent = 'إعادة الإرسال بعد ' + left + ' ثانية';
      } else {
        resendBtn.disabled = false;
        resendBtn.textContent = 'إعادة إرسال الكود';
        window.clearInterval(timer);
        timer = null;
      }
    }

    function startCooldown(seconds) {
      resendAt = Date.now() + seconds * 1000;
      window.clearInterval(timer);
      tick();
      timer = window.setInterval(tick, 1000);
    }

    function sendCode(onSent) {
      return api.requestOtp({ phone: phone, purpose: PURPOSE }).then(function (res) {
        release();
        if (!res.ok) {
          if ((res.code === 'THROTTLED' || res.code === 'RATE_LIMITED') && res.retryAfter > 0 && !codeStep.hidden) {
            startCooldown(res.retryAfter);
          }
          if (res.code === 'VALIDATION') {
            setFieldError('login-whatsapp-field', 'login-whatsapp-error', MESSAGES.INVALID_PHONE);
          } else {
            showAlert(errorText(res));
          }
          return;
        }
        onSent(res.data.resendAfter || 60);
      });
    }

    phoneInput.addEventListener('input', function () {
      var cleaned = digits(phoneInput.value).slice(0, 12);
      if (phoneInput.value !== cleaned) phoneInput.value = cleaned;
      setFieldError('login-whatsapp-field', 'login-whatsapp-error', '');
      hideAlert();
    });

    phoneForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) return;
      hideAlert();

      var value = digits(phoneInput.value);
      if (!value) {
        setFieldError('login-whatsapp-field', 'login-whatsapp-error', 'أدخل رقم الواتساب');
        phoneInput.focus();
        return;
      }
      if (!PHONE_PATTERN.test(value)) {
        setFieldError('login-whatsapp-field', 'login-whatsapp-error', MESSAGES.INVALID_PHONE);
        phoneInput.focus();
        return;
      }

      busy = true;
      phone = value;
      phoneBtn.disabled = true;
      phoneBtn.textContent = 'جارِ إرسال الكود…';

      sendCode(function (resendAfter) {
        target.textContent = maskPhone(phone);
        clearCode();
        showStep('code');
        startCooldown(resendAfter);
        codeInputs[0].focus();
      });
    });

    codeWrap.addEventListener('input', function (e) {
      var index = codeInputs.indexOf(e.target);
      if (index === -1) return;
      var d = digits(e.target.value);
      e.target.value = d.slice(-1);
      setFieldError('login-code-field', 'login-code-error', '');
      hideAlert();
      if (d && index < codeInputs.length - 1) codeInputs[index + 1].focus();
    });

    codeWrap.addEventListener('keydown', function (e) {
      var index = codeInputs.indexOf(e.target);
      if (index === -1) return;
      if (e.key === 'Backspace' && !e.target.value && index > 0) {
        e.preventDefault();
        codeInputs[index - 1].value = '';
        codeInputs[index - 1].focus();
      }
    });

    codeWrap.addEventListener('paste', function (e) {
      if (codeInputs.indexOf(e.target) === -1) return;
      e.preventDefault();
      var text = e.clipboardData ? e.clipboardData.getData('text') : '';
      var d = digits(text).slice(0, CODE_LENGTH);
      if (!d) return;
      clearCode();
      for (var i = 0; i < d.length; i++) codeInputs[i].value = d.charAt(i);
      codeInputs[Math.min(d.length, CODE_LENGTH - 1)].focus();
    });

    codeWrap.addEventListener('focusin', function (e) {
      if (codeInputs.indexOf(e.target) !== -1) e.target.select();
    });

    codeForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) return;
      hideAlert();

      var code = codeValue();
      if (code.length !== CODE_LENGTH) {
        setFieldError('login-code-field', 'login-code-error', 'أدخل الكود المكوّن من 6 أرقام');
        return;
      }

      busy = true;
      codeBtn.disabled = true;
      codeBtn.textContent = 'جارِ التحقق…';

      api.verifyOtp({ phone: phone, purpose: PURPOSE, code: code }).then(function (res) {
        if (res.ok) {
          window.location.replace(DASHBOARD_URL);
          return;
        }
        release();
        if (res.code === 'INVALID_CODE' || res.code === 'VALIDATION') {
          setFieldError('login-code-field', 'login-code-error', MESSAGES.INVALID_CODE);
          clearCode();
          codeInputs[0].focus();
          return;
        }
        showAlert(errorText(res));
      });
    });

    resendBtn.addEventListener('click', function () {
      if (busy || Date.now() < resendAt) return;
      busy = true;
      resendBtn.disabled = true;
      hideAlert();

      sendCode(function (resendAfter) {
        clearCode();
        startCooldown(resendAfter);
        codeInputs[0].focus();
      });
    });

    changeBtn.addEventListener('click', function () {
      window.clearInterval(timer);
      timer = null;
      clearCode();
      showStep('phone');
      phoneInput.focus();
    });

    showStep('phone');
  }

  function init() {
    if (!window.GMAuthApi) {
      console.error('auth-api.js must be loaded before dashboard-auth.js');
      return;
    }
    wireTheme();
    wireLogin();
    icons();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();