document.addEventListener('DOMContentLoaded', async () => {

  const AUTH_STORAGE_KEY = window.GM_STORAGE_KEYS.user;
  const Session = window.GMSession;

  if (!Session) {
    console.error('profile.js: GMSession غير متوفر (auth.js لم يُحمّل).');
    return;
  }

  function t(key, fallback) {
    try {
      const lang = localStorage.getItem('gm_lang') === 'en' ? 'en' : 'ar';
      const v = typeof translations !== 'undefined' && translations[lang] && translations[lang][key];
      return v || fallback || key;
    } catch (err) {
      return fallback || key;
    }
  }

  function isEnglish() {
    try { return localStorage.getItem('gm_lang') === 'en'; } catch (err) { return false; }
  }

  function areaName(area) {
    if (!area) return '';
    return (isEnglish() ? area.name_en || area.name_ar : area.name_ar || area.name_en) || '';
  }

  function makeKeyboardClickable(node) {
    if (!node) return;
    node.setAttribute('role', 'button');
    node.tabIndex = 0;
    node.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        node.click();
      }
    });
  }

  const ids = [
    'avatarWrap', 'avatar', 'uploadStatus',
    'userName', 'userPhone', 'userRegion',
    'editModal', 'editProfileBtn', 'modalCloseBtn', 'modalCancelBtn', 'modalSaveBtn',
    'modalName', 'modalPhone', 'modalRegion',
    'phoneCodeGroup', 'modalPhoneCode',
    'modalAvatarWrap', 'modalAvatarInput', 'modalAvatar',
    'regionPicker', 'regionDropdown', 'regionCurrentBtn', 'regionCurrentText'
  ];

  const el = {};
  let missing = false;

  ids.forEach(id => {
    el[id] = document.getElementById(id);
    if (!el[id]) {
      console.error(`profile.js: العنصر بمعرّف "#${id}" غير موجود في الصفحة.`);
      missing = true;
    }
  });

  if (missing) {
    console.error('profile.js: توقف التنفيذ بسبب عناصر ناقصة أعلاه. تأكد من الـ HTML.');
    return;
  }

  const {
    avatarWrap, avatar: avatarEl, uploadStatus: statusEl,
    userName: userNameEl, userPhone: userPhoneEl, userRegion: userRegionEl,
    editModal, editProfileBtn, modalCloseBtn, modalCancelBtn, modalSaveBtn,
    modalName: modalNameInput, modalPhone: modalPhoneInput, modalRegion: modalRegionInput,
    phoneCodeGroup, modalPhoneCode: modalPhoneCodeInput,
    modalAvatarWrap, modalAvatarInput, modalAvatar: modalAvatarEl,
    regionPicker, regionDropdown, regionCurrentBtn, regionCurrentText
  } = el;

  // عناصر اختيارية: غيابها ما بوقف الصفحة
  const pointsEl = document.getElementById('userPoints');
  const joinDateEl = document.getElementById('userJoinDate');
  const listingsCountEl = document.getElementById('userListingsCount');
  const settingsSoundsToggle = document.getElementById('settingsSoundsToggle');

  const modalStatusEl = document.getElementById('modalStatus') || statusEl;

  // ------------------------------------------------------------------ الحالة

  let currentUser = null;      // آخر نسخة من السيرفر (GET /api/auth/me)
  let areas = [];              // من /api/product-options
  let areasPromise = null;
  let pendingAvatarFile = null;
  let phoneCodeSent = false;   // وصلنا لخطوة إدخال كود الرقم الجديد
  let pendingPhone = '';
  let saving = false;
  let lastFocusEl = null;

  function setStatus(node, message, kind) {
    node.textContent = message || '';
    node.className = 'upload-status' + (kind ? ' ' + kind : '');
  }

  function errorText(res, fallbackKey, fallback) {
    switch (res.code) {
      case 'NETWORK': return t('editModal.network', 'Connection problem. Please try again.');
      case 'RATE_LIMITED':
      case 'THROTTLED': return t('editModal.rateLimited', 'Too many attempts. Please wait a moment and try again.');
      case 'PHONE_TAKEN': return t('editModal.phoneTaken', 'This number is already used by another account.');
      case 'INVALID_CODE': return t('editModal.codeInvalid', 'The code is wrong or expired.');
      default: return t(fallbackKey || 'editModal.saveFailed', fallback || 'Could not save your changes. Please try again.');
    }
  }

  function mergeUser(next) {
    const merged = { ...(currentUser || {}) };
    Object.keys(next || {}).forEach(key => {
      if (next[key] !== undefined) merged[key] = next[key];
    });
    currentUser = merged;
    if (window.AuthUI && typeof window.AuthUI.setUser === 'function') window.AuthUI.setUser(currentUser);
  }

  // ------------------------------------------------------------------ العرض

  function setAvatarImage(target, src) {
    target.textContent = '';
    if (typeof src !== 'string' || !/^(data:image\/|blob:|https?:\/\/|\/(?!\/)|assets\/)/i.test(src)) return false;
    const img = document.createElement('img');
    img.src = src;
    img.alt = 'avatar';
    target.appendChild(img);
    return true;
  }

  makeKeyboardClickable(avatarWrap);
  makeKeyboardClickable(modalAvatarWrap);

  function renderUserData(user) {
    userNameEl.textContent = user.name || '';
    userPhoneEl.textContent = user.phone || '';

    if (!(user.avatar && setAvatarImage(avatarEl, user.avatar))) {
      avatarEl.textContent = (user.name || '').trim().charAt(0).toUpperCase() || '؟';
    }

    userRegionEl.textContent = user.area ? areaName(user.area) : '\u2014';
  }

  function renderUserStats(user) {
    const toCount = value => (Number.isFinite(Number(value)) && Number(value) > 0 ? Math.floor(Number(value)) : 0);

    if (pointsEl) pointsEl.textContent = String(toCount(user.points));

    if (joinDateEl) {
      const created = new Date(user.createdAt);
      joinDateEl.textContent = Number.isNaN(created.getTime()) ? '\u2014' : String(created.getFullYear());
    }
  }

  async function loadListingsCount() {
    if (!listingsCountEl) return;
    try {
      const res = await fetch('/api/market/mine/count', {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      if (!res.ok) return;
      const json = await res.json();
      const total = Number(json && json.data && json.data.total);
      listingsCountEl.textContent = String(Number.isFinite(total) && total > 0 ? Math.floor(total) : 0);
    } catch (err) {
      console.warn('profile.js: failed to load listings count', err);
    }
  }

  // ------------------------------------------------------------------ تحميل الحساب من السيرفر

  const meRes = await Session.me();

  if (!meRes.ok || !meRes.data.user) {
    if (meRes.code === 'UNAUTHENTICATED') {
      if (window.AuthUI && typeof window.AuthUI.forget === 'function') window.AuthUI.forget();
      else localStorage.removeItem(AUTH_STORAGE_KEY);
      window.location.href = 'home';
    } else {
      setStatus(statusEl, t('profile.loadFailed', 'Could not load your profile. Please refresh the page.'), 'error');
    }
    return;
  }

  mergeUser(meRes.data.user);
  renderUserData(currentUser);
  renderUserStats(currentUser);
  loadListingsCount();

  // ------------------------------------------------------------------ قائمة المناطق (من الداتابيس)

  function svgUse(href, className) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', className);
    svg.setAttribute('width', '1em');
    svg.setAttribute('height', '1em');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    const use = document.createElementNS(ns, 'use');
    use.setAttribute('href', href);
    svg.appendChild(use);
    return svg;
  }

  function buildRegionDropdown() {
    regionDropdown.textContent = '';

    const groups = new Map();
    areas.forEach(area => {
      const key = area.region_id === null || area.region_id === undefined ? 'none' : String(area.region_id);
      if (!groups.has(key)) {
        groups.set(key, {
          title: (isEnglish() ? area.region_name_en || area.region_name_ar : area.region_name_ar || area.region_name_en) || '',
          items: [],
        });
      }
      groups.get(key).items.push(area);
    });

    groups.forEach(group => {
      const zone = document.createElement('div');
      zone.className = 'region-zone';

      const header = document.createElement('button');
      header.type = 'button';
      header.className = 'region-zone-header';
      const title = document.createElement('span');
      title.textContent = group.title;
      header.appendChild(title);
      header.appendChild(svgUse('#gm-i-chevron-left', 'zone-arrow'));
      header.addEventListener('click', () => zone.classList.toggle('open'));

      const list = document.createElement('div');
      list.className = 'region-zone-list';

      group.items.forEach(area => {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'region-option';
        option.dataset.value = String(area.id);
        option.textContent = areaName({ name_ar: area.name_ar, name_en: area.name_en });
        option.addEventListener('click', () => {
          setRegionValue(String(area.id));
          closeRegionPicker();
        });
        list.appendChild(option);
      });

      zone.appendChild(header);
      zone.appendChild(list);
      regionDropdown.appendChild(zone);
    });
  }

  function loadAreas() {
    if (areas.length) return Promise.resolve(true);
    if (!areasPromise) {
      areasPromise = fetch('/api/product-options', {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      })
        .then(res => (res.ok ? res.json() : Promise.reject(new Error('HTTP ' + res.status))))
        .then(json => {
          areas = Array.isArray(json && json.data && json.data.areas) ? json.data.areas : [];
          buildRegionDropdown();
          return areas.length > 0;
        })
        .catch(err => {
          console.warn('profile.js: failed to load areas', err);
          return false;
        })
        .then(ok => {
          if (!ok) areasPromise = null;
          return ok;
        });
    }
    return areasPromise;
  }

  function setRegionValue(value) {
    modalRegionInput.value = value || '';
    const selected = areas.find(a => String(a.id) === String(value));

    regionCurrentText.removeAttribute('data-i18n');
    regionCurrentText.textContent = selected ? areaName(selected) : t('editModal.regionPlaceholder', 'Choose your region');
    regionCurrentText.classList.toggle('placeholder', !selected);

    regionDropdown.querySelectorAll('.region-option').forEach(opt => {
      opt.classList.toggle('selected', opt.dataset.value === String(value));
    });
  }

  function closeRegionPicker() {
    regionPicker.classList.remove('open');
    regionDropdown.querySelectorAll('.region-zone.open').forEach(z => z.classList.remove('open'));
  }

  regionCurrentBtn.addEventListener('click', async e => {
    e.stopPropagation();
    regionPicker.classList.toggle('open');
    if (!areas.length) {
      const ok = await loadAreas();
      if (ok) setRegionValue(modalRegionInput.value);
      else setStatus(modalStatusEl, t('editModal.areasFailed', 'Could not load the regions list.'), 'error');
    }
  });

  document.addEventListener('click', e => {
    if (!regionPicker.contains(e.target)) closeRegionPicker();
  });

  // تبديل اللغة: نعيد رسم أسماء المناطق بدون refresh
  document.addEventListener('languageChanged', () => {
    renderUserData(currentUser);
    if (areas.length) buildRegionDropdown();
    setRegionValue(modalRegionInput.value);
  });

  // ------------------------------------------------------------------ مودال التعديل

  function normalizePhone(raw) {
    const digits = String(raw || '')
      .replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
      .replace(/[\s\-]+/g, '')
      .replace(/^\+/, '')
      .replace(/^00/, '');
    const m = digits.match(/^(?:970|972)(5[69]\d{7})$/);
    return m ? '0' + m[1] : digits;
  }

  function resetPhoneStep() {
    phoneCodeSent = false;
    pendingPhone = '';
    modalPhoneCodeInput.value = '';
    phoneCodeGroup.style.display = 'none';
  }

  async function openEditModal() {
    lastFocusEl = document.activeElement;
    modalNameInput.value = currentUser.name || '';
    modalPhoneInput.value = currentUser.phone || '';
    resetPhoneStep();
    closeRegionPicker();
    pendingAvatarFile = null;

    setStatus(statusEl, '');
    setStatus(modalStatusEl, '');

    const currentImg = avatarEl.querySelector('img');
    if (!(currentImg && setAvatarImage(modalAvatarEl, currentImg.src))) {
      modalAvatarEl.textContent = avatarEl.textContent;
    }

    editModal.classList.add('open');
    modalNameInput.focus();

    const loaded = await loadAreas();
    setRegionValue(currentUser.areaId ? String(currentUser.areaId) : '');
    if (!loaded) setStatus(modalStatusEl, t('editModal.areasFailed', 'Could not load the regions list.'), 'error');
  }

  function hideEditModal() {
    editModal.classList.remove('open');
    closeRegionPicker();
    if (lastFocusEl && typeof lastFocusEl.focus === 'function') lastFocusEl.focus();
  }

  // أثناء الحفظ ما بنسكّر المودال (إلغاء/Escape/ضغط الخلفية)؛ بيسكّر لحاله لما ينجح الحفظ
  function closeEditModal() {
    if (saving) return;
    hideEditModal();
  }

  editProfileBtn.addEventListener('click', openEditModal);

  avatarWrap.addEventListener('click', e => {
    e.stopPropagation();
    openEditModal();
  });

  modalCloseBtn.addEventListener('click', closeEditModal);
  modalCancelBtn.addEventListener('click', closeEditModal);

  editModal.addEventListener('click', e => {
    if (e.target === editModal) closeEditModal();
  });

  modalAvatarWrap.addEventListener('click', () => modalAvatarInput.click());

  modalAvatarInput.addEventListener('change', () => {
    const file = modalAvatarInput.files[0];
    if (!file) return;

    if (!/^image\/(png|jpeg|webp)$/.test(file.type) || file.size > 5 * 1024 * 1024) {
      modalAvatarInput.value = '';
      pendingAvatarFile = null;
      setStatus(modalStatusEl, t('editModal.avatarInvalid', 'Please choose a PNG, JPG or WebP image up to 5MB.'), 'error');
      return;
    }
    setStatus(modalStatusEl, '');

    pendingAvatarFile = file;
    const reader = new FileReader();
    reader.onload = e => setAvatarImage(modalAvatarEl, e.target.result);
    reader.readAsDataURL(file);
  });

  // إذا غيّر الرقم بعد ما انبعت الكود: نبدأ من جديد
  modalPhoneInput.addEventListener('input', () => {
    if (phoneCodeSent && normalizePhone(modalPhoneInput.value) !== normalizePhone(pendingPhone)) {
      resetPhoneStep();
      setStatus(modalStatusEl, '');
    }
  });

  async function saveProfile() {
    const newName = modalNameInput.value.trim();
    if (newName.length < 2 || newName.length > 45) {
      setStatus(modalStatusEl, t('editModal.nameInvalid', 'Enter a name between 2 and 45 characters.'), 'error');
      modalNameInput.focus();
      return;
    }

    const typedPhone = modalPhoneInput.value.trim();
    const phoneChanged = normalizePhone(typedPhone) !== normalizePhone(currentUser.phone);

    if (phoneChanged && !/^05[69]\d{7}$/.test(normalizePhone(typedPhone))) {
      setStatus(modalStatusEl, t('editModal.phoneInvalid', 'Enter a valid phone number (05XXXXXXXX).'), 'error');
      modalPhoneInput.focus();
      return;
    }

    setStatus(modalStatusEl, '');

    // 1) الرقم: كود OTP على الرقم الجديد قبل ما يتبدّل
    if (phoneChanged) {
      if (!phoneCodeSent) {
        const sent = await Session.requestPhoneChange(typedPhone);
        if (!sent.ok) {
          setStatus(modalStatusEl, errorText(sent), 'error');
          return;
        }
        phoneCodeSent = true;
        pendingPhone = typedPhone;
        phoneCodeGroup.style.display = '';
        setStatus(modalStatusEl, t('editModal.codeSent', 'We sent a verification code to the new number on WhatsApp. Enter it, then tap Save.'), 'success');
        modalPhoneCodeInput.focus();
        return;
      }

      const code = modalPhoneCodeInput.value.trim();
      if (!/^\d{6}$/.test(code)) {
        setStatus(modalStatusEl, t('editModal.codeFormat', 'Enter the 6-digit code.'), 'error');
        modalPhoneCodeInput.focus();
        return;
      }

      const verified = await Session.verifyPhoneChange(pendingPhone, code);
      if (!verified.ok) {
        setStatus(modalStatusEl, errorText(verified), 'error');
        return;
      }
      mergeUser(verified.data.user);
      renderUserData(currentUser);
      resetPhoneStep();
    } else if (phoneCodeSent) {
      resetPhoneStep();
    }

    // 2) الاسم والمنطقة
    const fields = {};
    if (newName !== currentUser.name) fields.full_name = newName;

    const newAreaId = modalRegionInput.value ? Number(modalRegionInput.value) : null;
    if (newAreaId !== null && newAreaId !== currentUser.areaId) fields.area_id = newAreaId;

    let areaChanged = false;
    if (Object.keys(fields).length) {
      const updated = await Session.updateProfile(fields);
      if (!updated.ok) {
        renderUserData(currentUser);
        setStatus(modalStatusEl, errorText(updated), 'error');
        return;
      }
      areaChanged = fields.area_id !== undefined;
      mergeUser(updated.data.user);
      renderUserData(currentUser);
    }

    // 3) الصورة (بتنرفع للسيرفر وبنعرض الرابط اللي بيرجع منه)
    if (pendingAvatarFile) {
      const uploaded = await Session.uploadAvatar(pendingAvatarFile);
      if (!uploaded.ok) {
        renderUserData(currentUser);
        setStatus(modalStatusEl, errorText(uploaded), 'error');
        return;
      }
      pendingAvatarFile = null;
      mergeUser(uploaded.data.user);
      renderUserData(currentUser);
    }

    if (areaChanged && currentUser.area && typeof window.gmSaveSelectedArea === 'function') {
      const key = typeof window.gmNormalizeRegionKey === 'function'
        ? window.gmNormalizeRegionKey(currentUser.area.name_en)
        : currentUser.area.name_en;
      window.gmSaveSelectedArea(key, currentUser.area.name_en, '');
      document.dispatchEvent(new CustomEvent('gmRegionChanged', { detail: { region: key } }));
    }

    setStatus(statusEl, t('editModal.saved', 'تم حفظ التغييرات بنجاح'), 'success');
    hideEditModal();
  }

  // حالة التحميل أثناء الحفظ: الزر بيعرض "جارٍ الحفظ..." وكل الحقول بتتقفل لحد ما يرد السيرفر
  const saveBtnLabel = modalSaveBtn.textContent;
  const lockables = [modalNameInput, modalPhoneInput, modalPhoneCodeInput, modalCancelBtn, modalCloseBtn, modalAvatarWrap, regionCurrentBtn];

  function setSavingState(on) {
    saving = on;
    modalSaveBtn.disabled = on;
    modalSaveBtn.classList.toggle('is-loading', on);
    modalSaveBtn.setAttribute('aria-busy', on ? 'true' : 'false');
    modalSaveBtn.textContent = on ? t('editModal.saving', 'Saving...') : saveBtnLabel;
    lockables.forEach(node => {
      if ('disabled' in node) node.disabled = on;
      else node.style.pointerEvents = on ? 'none' : '';
    });
    if (on) closeRegionPicker();
  }

  modalSaveBtn.addEventListener('click', async () => {
    if (saving) return;
    setSavingState(true);
    try {
      await saveProfile();
    } catch (err) {
      console.error('profile.js: save failed', err);
      setStatus(modalStatusEl, t('editModal.saveFailed', 'Could not save your changes. Please try again.'), 'error');
    } finally {
      setSavingState(false);
    }
  });

  // ------------------------------------------------------------------ أصوات التطبيق (محلية بالمتصفح)

  const SOUNDS_STORAGE_KEY = 'appSoundsEnabled';

  if (settingsSoundsToggle) {
    let savedSoundsSetting = null;
    try { savedSoundsSetting = localStorage.getItem(SOUNDS_STORAGE_KEY); } catch (err) { }
    settingsSoundsToggle.checked = savedSoundsSetting !== 'false';

    settingsSoundsToggle.addEventListener('change', () => {
      try { localStorage.setItem(SOUNDS_STORAGE_KEY, settingsSoundsToggle.checked ? 'true' : 'false'); } catch (err) { }
    });
  }

  // ------------------------------------------------------------------ تأكيد الخروج والحذف

  const confirmModal = document.getElementById('confirmModal');
  const confirmTitle = document.getElementById('confirmTitle');
  const confirmMessage = document.getElementById('confirmMessage');
  const confirmActionBtn = document.getElementById('confirmActionBtn');
  const confirmCancelBtn = document.getElementById('confirmCancelBtn');
  const confirmCloseBtn = document.getElementById('confirmCloseBtn');

  let pendingConfirmAction = null;
  let confirmOpener = null;

  function openConfirmModal({ title, message, actionLabel, onConfirm }) {
    confirmOpener = document.activeElement;
    confirmTitle.textContent = title;
    confirmMessage.textContent = message;
    confirmActionBtn.textContent = actionLabel;
    pendingConfirmAction = onConfirm;
    confirmModal.classList.add('open');
    confirmCancelBtn.focus();
  }

  function closeConfirmModal() {
    confirmModal.classList.remove('open');
    pendingConfirmAction = null;
    if (confirmOpener && typeof confirmOpener.focus === 'function') confirmOpener.focus();
  }

  confirmActionBtn.addEventListener('click', () => {
    const action = pendingConfirmAction;
    closeConfirmModal();
    if (typeof action === 'function') action();
  });

  confirmCancelBtn.addEventListener('click', closeConfirmModal);
  confirmCloseBtn.addEventListener('click', closeConfirmModal);

  confirmModal.addEventListener('click', e => {
    if (e.target === confirmModal) closeConfirmModal();
  });

  // Escape: يسكّر التأكيد أولاً، وإلا مودال التعديل
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    if (confirmModal.classList.contains('open')) closeConfirmModal();
    else if (editModal.classList.contains('open')) closeEditModal();
  });

  function bindConfirmRow(rowId, onConfirm) {
    const row = document.getElementById(rowId);
    if (!row) return;
    makeKeyboardClickable(row);

    row.addEventListener('click', () => {
      openConfirmModal({
        title: t(row.dataset.i18nConfirmTitle, row.dataset.confirmTitle || ''),
        message: t(row.dataset.i18nConfirmMessage, row.dataset.confirmMessage || ''),
        actionLabel: t(row.dataset.i18nConfirmAction, row.dataset.confirmAction || ''),
        onConfirm
      });
    });
  }

  // الخروج: ننتظر رد السيرفر (POST /api/auth/logout) قبل ما نحول الصفحة
  bindConfirmRow('settingsLogoutRow', async () => {
    const ok = await window.AuthUI.logout();
    if (ok) window.location.href = 'home';
  });

  // حذف الحساب: بيتحذف حسابك نهائياً من السيرفر
  bindConfirmRow('settingsDeleteAccountRow', async () => {
    const res = await Session.deleteAccount();

    if (res.ok || res.code === 'UNAUTHENTICATED') {
      if (window.AuthUI && typeof window.AuthUI.forget === 'function') window.AuthUI.forget();
      else localStorage.removeItem(AUTH_STORAGE_KEY);
      window.location.href = 'home';
      return;
    }

    setStatus(statusEl, errorText(res, 'profile.deleteFailed', 'Could not delete your account. Please try again.'), 'error');
  });

});