(function () {
  'use strict';

  var GM = window.GMDash;
  if (!GM) { console.error('GMDash is missing: load js/dashboard/core.js and shell.js first.'); return; }

  var getStoreTypeConfig = GM.getStoreTypeConfig;
  var getFallbackAvatarLetter = GM.getFallbackAvatarLetter;
  var closeSidebarDrawerIfNeeded = GM.closeSidebarDrawerIfNeeded;
  var closeMobileMoreSheet = GM.closeMobileMoreSheet;
  var bootIcons = GM.bootIcons;
  var getServiceLockedFeatureKey = GM.getServiceLockedFeatureKey;
  var isServiceLocked = GM.isServiceLocked;
  var LOCK_OVERLAY_TEXT = GM.LOCK_OVERLAY_TEXT;
  var compressImageFile = GM.compressImageFile;
  var applyLockedFeaturesToUI = GM.applyLockedFeaturesToUI;
  var getStoredProfile = GM.getStoredProfile;
  var setStoredProfile = GM.setStoredProfile;
  var getPublicUrl = GM.getPublicUrl;
  var copyText = GM.copyText;
  var updateReservationsNavBadge = GM.updateReservationsNavBadge;
  var applyProfileToUI = GM.applyProfileToUI;
  var getTodayISODate = GM.getTodayISODate;
  var parseISODate = GM.parseISODate;
  var escapeHtml = GM.escapeHtml;
  var safeIcon = GM.safeIcon;
  var toCssUrl = GM.toCssUrl;
  var isValidCoordinate = GM.isValidCoordinate;
  var handleStorageError = GM.handleStorageError;
  var showToast = GM.showToast;
  var scopedKey = GM.scopedKey;
  var addNotification = GM.addNotification;
  var GAZA_LAT = GM.GAZA_LAT;
  var GAZA_LNG = GM.GAZA_LNG;

  var TABLES_STORAGE_KEY = 'gmDashboardTables';
  var RESERVATIONS_STORAGE_KEY = 'gmDashboardReservations';
  var ADS_STORAGE_KEY = 'gmDashboardAds';

  function getStoredReservations() {
    try {
      var raw = localStorage.getItem(scopedKey(RESERVATIONS_STORAGE_KEY));
      var parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (err) {
      return [];
    }
  }

  function getStoredTables() {
    try {
      var raw = localStorage.getItem(scopedKey(TABLES_STORAGE_KEY));
      var parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (err) {
      return [];
    }
  }

  function setStoredTables(list) {
    try {
      localStorage.setItem(scopedKey(TABLES_STORAGE_KEY), JSON.stringify(list));
    } catch (err) { handleStorageError(err); }
  }

  function getAdOptions() {
    var config = getStoreTypeConfig();
    return (config && config.adOptions) || {};
  }

  function getAdsStorageKey() {
    return scopedKey(ADS_STORAGE_KEY);
  }

  function getStoredAds() {
    try {
      var raw = localStorage.getItem(getAdsStorageKey());
      var parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (err) {
      return [];
    }
  }

  function setStoredAds(list) {
    try {
      localStorage.setItem(getAdsStorageKey(), JSON.stringify(list));
    } catch (err) { handleStorageError(err); }
  }

  function checkAdExpiryNotifications() {
    if (!getAdOptions().expiryNotice) return;
    var list = getStoredAds();
    var today = parseISODate(getTodayISODate()).getTime();
    var changed = false;
    list.forEach(function (ad) {
      if (ad.type !== 'offer' || !ad.date || ad.expiryNotified) return;
      if (parseISODate(ad.date).getTime() >= today) return;
      ad.expiryNotified = true;
      changed = true;
      addNotification({
        icon: 'calendar-x',
        title: 'انتهى موعد العرض',
        sub: ad.title
      });
    });
    if (changed) setStoredAds(list);
  }

  function initProfilePageExtras() {
    var copyBtn = document.getElementById('profile-copy-link-btn');
    var linkEl = document.getElementById('profile-public-link');
    if (!copyBtn) return;

    var originalHTML = copyBtn.innerHTML;
    var resetTimer = null;

    function showCopied() {
      showToast('تم نسخ الرابط', { icon: 'check', duration: 2000 });
      copyBtn.innerHTML = '<i data-lucide="check" class="icon"></i> تم النسخ';
      bootIcons();
      window.clearTimeout(resetTimer);
      resetTimer = window.setTimeout(function () {
        copyBtn.innerHTML = originalHTML;
        bootIcons();
      }, 1500);
    }

    copyBtn.addEventListener('click', function () {
      var linkText = linkEl ? linkEl.textContent : '';
      if (!linkText) return;

      copyText(linkText).then(showCopied, function () {
        showToast('تعذّر نسخ الرابط', { icon: 'x', danger: true });
      });
    });
  }

  function initCopyLinkButtons() {
    document.addEventListener('click', function (e) {
      var previewBtn = e.target.closest && e.target.closest('[data-action="open-public-page"]');
      if (previewBtn) {
        e.preventDefault();
        var url = getPublicUrl(getStoredProfile() || {});
        if (!url) {
          showToast('رابط صفحتك غير جاهز، حدّث الصفحة وجرّب مرة ثانية', { icon: 'x', danger: true });
          return;
        }
        var win = window.open(url, '_blank', 'noopener');
        if (!win) showToast('تعذّر فتح الصفحة، اسمح بالنوافذ المنبثقة وجرّب مرة ثانية', { icon: 'x', danger: true });
        return;
      }

      var btn = e.target.closest && e.target.closest('[data-action="copy-public-link"]');
      if (!btn) return;

      var shareUrl = getPublicUrl(getStoredProfile() || {});
      if (!shareUrl) {
        showToast('رابط صفحتك غير جاهز، حدّث الصفحة وجرّب مرة ثانية', { icon: 'x', danger: true });
        return;
      }

      copyText(shareUrl).then(function () {
        showToast('تم نسخ الرابط', { icon: 'check', duration: 2000 });
      }, function () {
        showToast('تعذّر نسخ الرابط', { icon: 'x', danger: true });
      });
    });
  }

  function initProfileEditPanel() {
    var panel = document.getElementById('pep-panel');
    var scrim = document.getElementById('pep-scrim');
    if (!panel) return;

    var nameInput = document.getElementById('pep-name');
    var regionSelect = document.getElementById('pep-region');
    var addressInput = document.getElementById('pep-address');
    var phoneInput = document.getElementById('pep-phone');
    var whatsappInput = document.getElementById('pep-whatsapp');
    var avatarPreview = document.getElementById('pep-avatar-preview');
    var imageInput = document.getElementById('pep-image-input');
    var uploadTriggerBtn = document.getElementById('pep-upload-btn');
    var mapBox = document.getElementById('pep-map');
    var mapPin = document.getElementById('pep-map-pin');
    var coordsStatus = document.getElementById('pep-coords-status');
    var coordsValue = document.getElementById('pep-coords-value');
    var useLocationBtn = document.getElementById('pep-use-my-location');
    var saveBtn = document.getElementById('pep-save-btn');

    var pendingImageDataUrl = null;
    var pendingLat = null;
    var pendingLng = null;

    function updatePinDisplay() {
      if (pendingLat === null || pendingLng === null) {
        mapPin.style.display = 'none';
        coordsStatus.textContent = 'أو انقر على الخريطة لتحديد الموقع';
        coordsStatus.classList.remove('pep-set');
        coordsValue.textContent = '';
        return;
      }
      coordsStatus.textContent = 'تم';
      coordsStatus.classList.add('pep-set');
      coordsValue.textContent = pendingLat.toFixed(5) + ', ' + pendingLng.toFixed(5);
    }

    function setPinFromRelative(relX, relY) {
      var lngRange = 0.06;
      var latRange = 0.05;
      pendingLng = GAZA_LNG - lngRange / 2 + relX * lngRange;
      pendingLat = GAZA_LAT + latRange / 2 - relY * latRange;
      mapPin.style.left = (relX * 100) + '%';
      mapPin.style.top = (relY * 100) + '%';
      mapPin.style.display = 'block';
      updatePinDisplay();
    }

    function open() {
      var profile = getStoredProfile() || {};
      if (nameInput) nameInput.value = profile.name || '';
      if (regionSelect) regionSelect.value = profile.region || '';
      if (addressInput) addressInput.value = profile.address || '';
      if (phoneInput) phoneInput.value = profile.phone || '';
      if (whatsappInput) whatsappInput.value = profile.whatsapp || '';

      pendingImageDataUrl = profile.image || null;
      pendingLat = isValidCoordinate(profile.lat, -90, 90) ? profile.lat : null;
      pendingLng = isValidCoordinate(profile.lng, -180, 180) ? profile.lng : null;

      if (pendingImageDataUrl) {
        avatarPreview.style.backgroundImage = toCssUrl(pendingImageDataUrl);
        avatarPreview.textContent = '';
      } else {
        avatarPreview.style.backgroundImage = '';
        avatarPreview.textContent = (profile.name || getFallbackAvatarLetter()).trim().charAt(0);
      }

      updatePinDisplay();

      panel.classList.add('open');
      if (scrim) scrim.classList.add('open');
      document.body.style.overflow = 'hidden';
    }

    function close() {
      panel.classList.remove('open');
      if (scrim) scrim.classList.remove('open');
      document.body.style.overflow = '';
    }

    document.addEventListener('click', function (e) {
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-profile-edit"]');
      if (openTrigger) {
        closeMobileMoreSheet();
        open();
        return;
      }
      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-profile-edit"]');
      if (closeTrigger) {
        close();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });

    if (mapBox) {
      mapBox.addEventListener('click', function (e) {
        var rect = mapBox.getBoundingClientRect();
        var relX = (e.clientX - rect.left) / rect.width;
        var relY = (e.clientY - rect.top) / rect.height;
        relX = Math.max(0, Math.min(1, relX));
        relY = Math.max(0, Math.min(1, relY));
        setPinFromRelative(relX, relY);
      });
    }

    if (useLocationBtn) {
      useLocationBtn.addEventListener('click', function () {
        if (!navigator.geolocation) return;
        coordsStatus.textContent = 'جارِ تحديد موقعك…';
        navigator.geolocation.getCurrentPosition(function (pos) {
          pendingLat = pos.coords.latitude;
          pendingLng = pos.coords.longitude;
          mapPin.style.left = '50%';
          mapPin.style.top = '50%';
          mapPin.style.display = 'block';
          updatePinDisplay();
        }, function () {
          coordsStatus.textContent = 'تعذّر تحديد موقعك';
          coordsStatus.classList.remove('pep-set');
        });
      });
    }

    if (imageInput) {
      imageInput.addEventListener('change', function () {
        var file = imageInput.files && imageInput.files[0];
        if (!file) return;
        compressImageFile(file, 480, 0.85, function (dataUrl) {
          pendingImageDataUrl = dataUrl;
          avatarPreview.style.backgroundImage = toCssUrl(pendingImageDataUrl);
          avatarPreview.textContent = '';
        });
      });
    }

    if (uploadTriggerBtn && imageInput) {
      uploadTriggerBtn.addEventListener('click', function () {
        imageInput.click();
      });
    }

    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        if (profileSaving) return;

        var hasPin = pendingLat !== null && pendingLng !== null;
        var fields = {
          name: nameInput ? nameInput.value.trim() : '',
          address: addressInput ? addressInput.value.trim() : '',
          phone: phoneInput ? phoneInput.value.trim() : '',
          whatsapp: whatsappInput ? whatsappInput.value.trim() : '',
          area_slug: regionSelect ? regionSelect.value : '',
          lat: hasPin ? Number(pendingLat.toFixed(7)) : null,
          lng: hasPin ? Number(pendingLng.toFixed(7)) : null
        };
        var newImage = pendingImageDataUrl && /^data:image\//i.test(pendingImageDataUrl) ? pendingImageDataUrl : null;

        profileSaving = true;
        saveBtn.disabled = true;

        saveProfileToServer(fields, newImage).then(function (result) {
          profileSaving = false;
          saveBtn.disabled = false;

          if (!result.ok) {
            showToast(result.message, { icon: 'alert-triangle', danger: true });
            return;
          }

          var profile = Object.assign({}, getStoredProfile() || {}, result.profile);
          if (!newImage && pendingImageDataUrl === null) profile.image = null;
          setStoredProfile(profile);
          applyProfileToUI(profile);
          close();
          showToast(result.warning || 'تم حفظ بيانات المساحة', {
            icon: result.warning ? 'alert-triangle' : 'check',
            danger: !!result.warning
          });
        });
      });
    }
  }

  var profileSaving = false;

  function dataUrlToBlob(dataUrl) {
    var parts = String(dataUrl).split(',');
    var mimeMatch = parts[0].match(/data:([^;]+)/);
    var mime = mimeMatch ? mimeMatch[1] : 'image/jpeg';
    var binary = atob(parts[1] || '');
    var bytes = new Uint8Array(binary.length);
    for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return new Blob([bytes], { type: mime });
  }

  function profileFromPlace(place) {
    return {
      name: place.name || '',
      address: place.address || '',
      phone: place.phone || '',
      whatsapp: place.whatsapp || '',
      image: place.logo_url || null,
      region: place.area_slug || '',
      regionLabel: place.area_name_ar || '',
      lat: typeof place.lat === 'number' ? place.lat : null,
      lng: typeof place.lng === 'number' ? place.lng : null
    };
  }

  function profileSaveError(res) {
    if (res.status === 409 || res.code === 'CONFLICT') {
      var field = res.payload && res.payload.field;
      if (field === 'whatsapp') return 'رقم الواتساب مستخدم لمحل ثاني';
      if (field === 'phone') return 'رقم الهاتف مستخدم لمحل ثاني';
      return 'الرقم مستخدم لمحل ثاني';
    }
    if (res.code === 'VALIDATION') return 'تأكد من الاسم والعنوان وأرقام الهاتف والواتساب وجرّب مرة ثانية';
    if (res.code === 'NETWORK') return 'تعذّر الاتصال بالسيرفر، تأكد من الإنترنت وجرّب مرة ثانية';
    if (res.code === 'RATE_LIMITED') return 'طلبات كثيرة بوقت قصير، استنى شوي وجرّب';
    return 'صار خطأ بالسيرفر، جرّب مرة ثانية';
  }

  // الحقول الفارغة لا تُرسل (السيرفر يرفض الفارغ)، فتبقى قيمتها الحالية.
  function saveProfileToServer(fields, newImage) {
    var body = {};
    Object.keys(fields).forEach(function (key) {
      if (fields[key] !== '' && fields[key] !== null) body[key] = fields[key];
    });

    var step = Object.keys(body).length
      ? apiCall('PATCH', '/place', body)
      : apiCall('GET', '/place');

    return step.then(function (res) {
      if (!res.ok) {
        if (redirectIfUnauthenticated(res)) return { ok: false, message: 'انتهت الجلسة' };
        return { ok: false, message: profileSaveError(res) };
      }

      var place = res.data || {};
      if (!newImage) return { ok: true, profile: profileFromPlace(place) };

      var form = new FormData();
      var blob = dataUrlToBlob(newImage);
      var ext = blob.type === 'image/png' ? 'png' : (blob.type === 'image/webp' ? 'webp' : 'jpg');
      form.append('logo', blob, 'logo.' + ext);

      return apiCall('POST', '/place/logo', form).then(function (up) {
        if (!up.ok) {
          return {
            ok: true,
            profile: profileFromPlace(place),
            warning: 'انحفظت البيانات لكن تعذّر رفع الصورة، جرّب ترفعها مرة ثانية'
          };
        }
        return { ok: true, profile: profileFromPlace(up.data || place) };
      });
    });
  }

  // يحمّل بيانات المحل من السيرفر ويعرضها (بما فيها المنطقة والموقع).
  function syncProfileFromServer() {
    return apiCall('GET', '/place').then(function (res) {
      if (!res.ok || !res.data) return;
      var profile = Object.assign({}, getStoredProfile() || {}, profileFromPlace(res.data));
      setStoredProfile(profile);
      applyProfileToUI(profile);
    });
  }

  var API_BASE = '/api/dashboard';
  var CSRF_REFRESH_URL = '/api/auth/me';
  var LOGIN_URL = '/places/login';
  var API_TIMEOUT_MS = 15000;
  var SERVICE_DETAILS_MAX = 120;
  var PRICE_MAX = 999999.99;
  var SEATS_MAX = 65535;
  var apiCsrfPromise = null;
  var panelBusy = false;

  function getXsrfToken() {
    var match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
  }

  function ensureCsrfCookie(force) {
    if (!force && getXsrfToken()) return Promise.resolve();
    if (!apiCsrfPromise) {
      apiCsrfPromise = fetch(CSRF_REFRESH_URL, {
        method: 'GET',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        cache: 'no-store'
      }).then(function () {}, function () {}).then(function () { apiCsrfPromise = null; });
    }
    return apiCsrfPromise;
  }

  function apiSend(method, path, body) {
    var controller = typeof AbortController === 'function' ? new AbortController() : null;
    var timer = controller ? window.setTimeout(function () { controller.abort(); }, API_TIMEOUT_MS) : null;
    var prepare = method === 'GET' ? Promise.resolve() : ensureCsrfCookie(false);

    return prepare.then(function () {
      var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      var init = {
        method: method,
        headers: headers,
        credentials: 'same-origin',
        cache: 'no-store',
        signal: controller ? controller.signal : undefined
      };
      if (method !== 'GET') {
        var token = getXsrfToken();
        if (token) headers['X-XSRF-TOKEN'] = token;
        if (typeof FormData === 'function' && body instanceof FormData) {
          init.body = body;
        } else if (body !== undefined) {
          headers['Content-Type'] = 'application/json';
          init.body = JSON.stringify(body);
        }
      }
      return fetch(API_BASE + path, init);
    }).then(function (response) {
      return response.json().then(
        function (payload) { return { status: response.status, payload: payload || {} }; },
        function () { return { status: response.status, payload: {} }; }
      );
    }, function () {
      return { status: 0, payload: {} };
    }).then(function (result) {
      window.clearTimeout(timer);
      return result;
    });
  }

  function apiCodeFromStatus(status) {
    if (status === 0) return 'NETWORK';
    if (status === 401 || status === 419) return 'UNAUTHENTICATED';
    if (status === 403) return 'FORBIDDEN';
    if (status === 404) return 'NOT_FOUND';
    if (status === 409) return 'CONFLICT';
    if (status === 422) return 'VALIDATION';
    if (status === 429) return 'RATE_LIMITED';
    return 'SERVER';
  }

  function apiCall(method, path, body) {
    return apiSend(method, path, body).then(function (res) {
      if (res.status === 419 && method !== 'GET') {
        return ensureCsrfCookie(true).then(function () { return apiSend(method, path, body); });
      }
      return res;
    }).then(function (res) {
      var payload = res.payload || {};
      if (res.status >= 200 && res.status < 300) {
        return { ok: true, status: res.status, data: payload.data, meta: payload.meta || {} };
      }
      return {
        ok: false,
        status: res.status,
        code: typeof payload.code === 'string' ? payload.code : apiCodeFromStatus(res.status),
        payload: payload,
        errors: res.status === 422 && payload.errors && typeof payload.errors === 'object' ? payload.errors : null
      };
    });
  }

  function apiFailureMessage(res, validationText) {
    switch (res.code) {
      case 'NETWORK': return 'تعذّر الاتصال بالسيرفر، تأكد من الإنترنت وجرّب مرة ثانية';
      case 'RATE_LIMITED': return 'طلبات كثيرة بوقت قصير، استنى شوي وجرّب';
      case 'NOT_FOUND': return 'نوع نشاطك ما بيدعم هذه الصفحة';
      case 'VALIDATION': return validationText || 'تأكد من البيانات المدخلة وجرّب مرة ثانية';
      default: return 'صار خطأ بالسيرفر، جرّب مرة ثانية';
    }
  }

  function redirectIfUnauthenticated(res) {
    if (res.status === 401 || res.status === 419) {
      window.location.href = LOGIN_URL;
      return true;
    }
    return false;
  }

  function parseOptionalPrice(raw) {
    var text = String(raw == null ? '' : raw).trim();
    if (text === '') return { value: null };
    var n = Number(text);
    if (!isFinite(n) || n < 0 || n > PRICE_MAX) return { error: true };
    return { value: Math.round(n * 100) / 100 };
  }

  function parseOptionalInt(raw) {
    var text = String(raw == null ? '' : raw).trim();
    if (text === '') return { value: null };
    var n = Number(text);
    if (!isFinite(n) || Math.floor(n) !== n || n < 0 || n > SEATS_MAX) return { error: true };
    return { value: n };
  }

  function initPricesHoursEditPanel() {
    var panel = document.getElementById('phe-panel');
    var scrim = document.getElementById('phe-scrim');
    if (!panel) return;

    var priceHourInput = document.getElementById('phe-price-hour');
    var priceHalfDayInput = document.getElementById('phe-price-half-day');
    var priceFullDayInput = document.getElementById('phe-price-full-day');
    var priceWeekInput = document.getElementById('phe-price-week');
    var priceMonthInput = document.getElementById('phe-price-month');
    var openTimeInput = document.getElementById('phe-open-time');
    var closeTimeInput = document.getElementById('phe-close-time');
    var seatsTotalInput = document.getElementById('phe-seats-total');
    var seatsAvailableInput = document.getElementById('phe-seats-available');
    var saveBtn = document.getElementById('phe-save-btn');

    function setValue(input, value) {
      if (input) input.value = value !== null && value !== undefined ? value : '';
    }

    function fillForm(data) {
      var d = data || {};
      setValue(priceHourInput, d.priceHour);
      setValue(priceHalfDayInput, d.priceHalfDay);
      setValue(priceFullDayInput, d.priceFullDay);
      setValue(priceWeekInput, d.priceWeek);
      setValue(priceMonthInput, d.priceMonth);
      setValue(openTimeInput, d.openTime);
      setValue(closeTimeInput, d.closeTime);
      setValue(seatsTotalInput, d.seatsTotal);
      setValue(seatsAvailableInput, d.seatsAvailable);
    }

    function open() {
      closeSidebarDrawerIfNeeded();
      closeMobileMoreSheet();

      fillForm(null);
      if (saveBtn) saveBtn.disabled = true;

      panel.classList.add('open');
      if (scrim) scrim.classList.add('open');
      document.body.style.overflow = 'hidden';

      apiCall('GET', '/workspace-pricing').then(function (res) {
        if (!res.ok) {
          if (redirectIfUnauthenticated(res)) return;
          close();
          showToast(apiFailureMessage(res), { danger: true, icon: 'alert-triangle' });
          return;
        }
        fillForm(res.data);
        if (saveBtn) saveBtn.disabled = false;
      });
    }

    function close() {
      panel.classList.remove('open');
      if (scrim) scrim.classList.remove('open');
      document.body.style.overflow = '';
    }

    document.addEventListener('click', function (e) {
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-prices-edit"]');
      if (openTrigger) {
        e.preventDefault();
        open();
        return;
      }
      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-prices-edit"]');
      if (closeTrigger) {
        close();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });

    function invalid(message, input) {
      showToast(message, { danger: true, icon: 'alert-triangle' });
      if (input) input.focus();
    }

    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var prices = [
          ['priceHour', priceHourInput],
          ['priceHalfDay', priceHalfDayInput],
          ['priceFullDay', priceFullDayInput],
          ['priceWeek', priceWeekInput],
          ['priceMonth', priceMonthInput]
        ];
        var body = {};

        for (var i = 0; i < prices.length; i++) {
          var parsedPrice = parseOptionalPrice(prices[i][1] ? prices[i][1].value : '');
          if (parsedPrice.error) { invalid('السعر غير صالح (رقم من 0 بحد أقصى خانتين عشريتين)', prices[i][1]); return; }
          body[prices[i][0]] = parsedPrice.value;
        }

        var openTime = openTimeInput ? String(openTimeInput.value).trim() : '';
        var closeTime = closeTimeInput ? String(closeTimeInput.value).trim() : '';
        body.openTime = openTime === '' ? null : openTime;
        body.closeTime = closeTime === '' ? null : closeTime;

        var seatsTotal = parseOptionalInt(seatsTotalInput ? seatsTotalInput.value : '');
        if (seatsTotal.error || (seatsTotal.value !== null && seatsTotal.value < 1)) {
          invalid('إجمالي المقاعد لازم يكون رقم صحيح من 1', seatsTotalInput);
          return;
        }
        var seatsAvailable = parseOptionalInt(seatsAvailableInput ? seatsAvailableInput.value : '');
        if (seatsAvailable.error) {
          invalid('المقاعد المتاحة لازم تكون رقم صحيح من 0', seatsAvailableInput);
          return;
        }
        if (seatsAvailable.value !== null && seatsTotal.value !== null && seatsAvailable.value > seatsTotal.value) {
          invalid('المقاعد المتاحة لازم ما تزيد عن إجمالي المقاعد', seatsAvailableInput);
          return;
        }
        body.seatsTotal = seatsTotal.value;
        body.seatsAvailable = seatsAvailable.value;

        if (panelBusy) return;
        panelBusy = true;
        saveBtn.disabled = true;

        apiCall('PUT', '/workspace-pricing', body).then(function (res) {
          panelBusy = false;
          saveBtn.disabled = false;
          if (!res.ok) {
            if (redirectIfUnauthenticated(res)) return;
            showToast(apiFailureMessage(res, 'تأكد من الأسعار والمقاعد المدخلة'), { danger: true, icon: 'alert-triangle' });
            return;
          }
          close();
          showToast('تم حفظ الأسعار والدوام', { icon: 'check-circle' });
        });
      });
    }
  }

  function getCurrentTypeServices() {
    var config = getStoreTypeConfig();
    return (config && Array.isArray(config.services)) ? config.services : [];
  }

  function renderServiceRows() {
    var container = document.getElementById('sve-rows');
    if (!container) return;
    var services = getCurrentTypeServices();
    container.innerHTML = services.map(function (svc) {
      var lockedKey = getServiceLockedFeatureKey(svc.id);
      var locked = isServiceLocked(svc.id);
      var iconHtml = svc.icon
        ? '<div class="sve-row-icon"><i data-lucide="' + safeIcon(svc.icon) + '" class="icon"></i></div>'
        : '';
      return (
        '<div class="sve-row">' +
          iconHtml +
          '<div class="switch" id="sve-switch-' + escapeHtml(svc.id) + '"' + (locked ? ' data-locked-feature="' + escapeHtml(lockedKey) + '"' : '') + '></div>' +
          '<span class="sve-row-label">' + escapeHtml(svc.label) + (locked ? ' <i data-lucide="lock" class="icon" style="width:14px;height:14px;vertical-align:middle;"></i>' : '') + '</span>' +
          '<input type="text" id="sve-details-' + escapeHtml(svc.id) + '" class="sve-details-input" maxlength="' + SERVICE_DETAILS_MAX + '" placeholder="' + (locked ? LOCK_OVERLAY_TEXT : 'تفاصيل إضافية (اختياري)...') + '"' + (locked ? ' disabled' : '') + '>' +
        '</div>'
      );
    }).join('');

    container.querySelectorAll('.switch').forEach(function (el) {
      el.setAttribute('role', 'switch');
      el.setAttribute('tabindex', '0');
      el.addEventListener('click', function () {
        el.classList.toggle('on');
      });
      el.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          el.click();
        }
      });
    });
  }

  function initServicesEditPanel() {
    var panel = document.getElementById('sve-panel');
    var scrim = document.getElementById('sve-scrim');
    if (!panel) return;

    var saveBtn = document.getElementById('sve-save-btn');

    function fillRows(stored) {
      var services = getCurrentTypeServices();
      var data = stored || {};
      services.forEach(function (svc) {
        var switchEl = document.getElementById('sve-switch-' + svc.id);
        var detailsInput = document.getElementById('sve-details-' + svc.id);
        var entry = data[svc.id] || {};
        var lockedSvc = isServiceLocked(svc.id);
        if (switchEl) switchEl.classList.toggle('on', !lockedSvc && entry.enabled === true);
        if (detailsInput) detailsInput.value = lockedSvc ? '' : (entry.details || '');
      });
    }

    function open() {
      closeSidebarDrawerIfNeeded();
      closeMobileMoreSheet();

      renderServiceRows();
      fillRows(null);
      applyLockedFeaturesToUI();
      bootIcons();
      if (saveBtn) saveBtn.disabled = true;

      panel.classList.add('open');
      if (scrim) scrim.classList.add('open');
      document.body.style.overflow = 'hidden';

      apiCall('GET', '/amenities').then(function (res) {
        if (!res.ok) {
          if (redirectIfUnauthenticated(res)) return;
          close();
          showToast(apiFailureMessage(res), { danger: true, icon: 'alert-triangle' });
          return;
        }
        fillRows(res.data && res.data.services);
        if (saveBtn) saveBtn.disabled = false;
      });
    }

    function close() {
      panel.classList.remove('open');
      if (scrim) scrim.classList.remove('open');
      document.body.style.overflow = '';
    }

    document.addEventListener('click', function (e) {
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-services-edit"]');
      if (openTrigger) {
        e.preventDefault();
        open();
        return;
      }
      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-services-edit"]');
      if (closeTrigger) {
        close();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });

    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        if (panelBusy) return;

        var services = getCurrentTypeServices();
        var body = { services: {} };
        services.forEach(function (svc) {
          var switchEl = document.getElementById('sve-switch-' + svc.id);
          var detailsInput = document.getElementById('sve-details-' + svc.id);
          var lockedSvc = isServiceLocked(svc.id);
          body.services[svc.id] = {
            enabled: !lockedSvc && !!(switchEl && switchEl.classList.contains('on')),
            details: lockedSvc || !detailsInput ? '' : detailsInput.value.trim().slice(0, SERVICE_DETAILS_MAX)
          };
        });

        panelBusy = true;
        saveBtn.disabled = true;

        apiCall('PUT', '/amenities', body).then(function (res) {
          panelBusy = false;
          saveBtn.disabled = false;
          if (!res.ok) {
            if (redirectIfUnauthenticated(res)) return;
            if (res.code === 'FEATURE_LOCKED') {
              var lockedIds = res.payload && Array.isArray(res.payload.services) ? res.payload.services : [];
              GM.openUpgradeModal({ featureKey: lockedIds.length ? getServiceLockedFeatureKey(lockedIds[0]) : null });
              return;
            }
            showToast(apiFailureMessage(res), { danger: true, icon: 'alert-triangle' });
            return;
          }
          close();
          showToast('تم حفظ الخدمات', { icon: 'check-circle' });
        });
      });
    }
  }

  function refreshReservationsNavBadge() {
    var pendingCount = 0;
    getStoredReservations().forEach(function (res) {
      if (res.status === 'pending') pendingCount++;
    });
    updateReservationsNavBadge(pendingCount);
  }

  GM.getStoredReservations = getStoredReservations;
  GM.getStoredTables = getStoredTables;
  GM.setStoredTables = setStoredTables;
  GM.getAdOptions = getAdOptions;
  GM.getAdsStorageKey = getAdsStorageKey;
  GM.getStoredAds = getStoredAds;
  GM.setStoredAds = setStoredAds;
  GM.getCurrentTypeServices = getCurrentTypeServices;
  GM.apiCall = apiCall;

  GM.registerCommon({
    partials: [
      ['#profile-edit-slot', 'profile-edit-panel.html'],
      ['#prices-edit-slot', 'prices-hours-edit-panel.html'],
      ['#services-edit-slot', 'services-edit-panel.html']
    ],
    afterNotifications: checkAdExpiryNotifications,
    init: function () {
      refreshReservationsNavBadge();
      initProfileEditPanel();
      syncProfileFromServer();
      initPricesHoursEditPanel();
      initServicesEditPanel();
      initProfilePageExtras();
      initCopyLinkButtons();
    }
  });

})();