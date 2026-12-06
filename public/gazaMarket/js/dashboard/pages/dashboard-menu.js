(function () {
  'use strict';

  var GM = window.GMDash;
  if (!GM || !GM.registerPage) { console.error('GMDash is missing: load js/dashboard/core.js, shell.js, page-runner.js and common.js first.'); return; }

  var closeSidebarDrawerIfNeeded = GM.closeSidebarDrawerIfNeeded;
  var closeMobileMoreSheet = GM.closeMobileMoreSheet;
  var bootIcons = GM.bootIcons;
  var LIMIT_NOUNS = GM.LIMIT_NOUNS;
  var compressImageFile = GM.compressImageFile;
  var openUpgradeModal = GM.openUpgradeModal;
  var escapeHtml = GM.escapeHtml;
  var safeImageSrc = GM.safeImageSrc;
  var toCssUrl = GM.toCssUrl;
  var debounce = GM.debounce;
  var showToast = GM.showToast;
  var openConfirmModal = GM.openConfirmModal;

  var API_BASE = '/api/dashboard';
  var CSRF_REFRESH_URL = '/api/auth/me';
  var LOGIN_URL = '/places/login';
  var TIMEOUT_MS = 15000;
  var UPLOAD_TIMEOUT_MS = 60000;
  var ITEM_NAME_MAX = 80;
  var CATEGORY_NAME_MAX = 45;
  var PRICE_MAX = 999999.99;

  var state = {
    categories: [],
    items: [],
    categoryLimit: null,
    itemLimit: null,
    loaded: false,
    failed: false
  };

  var busy = false;
  var csrfPromise = null;
  var menuEditingCategoryId = null;
  var menuSearchTerm = '';

  function lock() {
    if (busy) return false;
    busy = true;
    return true;
  }

  function unlock() {
    busy = false;
  }

  function getXsrfToken() {
    var match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
  }

  function ensureCsrfCookie(force) {
    if (!force && getXsrfToken()) return Promise.resolve();
    if (!csrfPromise) {
      csrfPromise = fetch(CSRF_REFRESH_URL, {
        method: 'GET',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        cache: 'no-store'
      }).then(function () {}, function () {}).then(function () { csrfPromise = null; });
    }
    return csrfPromise;
  }

  function send(method, path, body, timeoutMs) {
    var controller = typeof AbortController === 'function' ? new AbortController() : null;
    var timer = controller ? window.setTimeout(function () { controller.abort(); }, timeoutMs || TIMEOUT_MS) : null;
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

  function request(method, path, body, timeoutMs) {
    return send(method, path, body, timeoutMs).then(function (res) {
      if (res.status === 419 && method !== 'GET') {
        return ensureCsrfCookie(true).then(function () { return send(method, path, body, timeoutMs); });
      }
      return res;
    });
  }

  function codeFromStatus(status) {
    if (status === 0) return 'NETWORK';
    if (status === 401 || status === 419) return 'UNAUTHENTICATED';
    if (status === 403) return 'FORBIDDEN';
    if (status === 404) return 'NOT_FOUND';
    if (status === 409) return 'CONFLICT';
    if (status === 422) return 'VALIDATION';
    if (status === 429) return 'RATE_LIMITED';
    return 'SERVER';
  }

  function call(method, path, body, timeoutMs) {
    return request(method, path, body, timeoutMs).then(function (res) {
      var payload = res.payload || {};
      if (res.status >= 200 && res.status < 300) {
        return { ok: true, status: res.status, data: payload.data, meta: payload.meta || {} };
      }
      return {
        ok: false,
        status: res.status,
        code: typeof payload.code === 'string' ? payload.code : codeFromStatus(res.status),
        payload: payload,
        errors: res.status === 422 && payload.errors && typeof payload.errors === 'object' ? payload.errors : null
      };
    });
  }

  function limitOf(meta) {
    if (!meta || meta.limit === null || meta.limit === undefined || meta.limit === '') return null;
    var n = Number(meta.limit);
    return isFinite(n) && n >= 0 ? Math.floor(n) : null;
  }

  function normalizeCategory(raw) {
    if (!raw || raw.id === null || raw.id === undefined) return null;
    return { id: String(raw.id), name: String(raw.name || ''), overLimit: raw.overLimit === true };
  }

  function normalizeItem(raw) {
    if (!raw || raw.id === null || raw.id === undefined) return null;
    var price = raw.price === null || raw.price === undefined || raw.price === '' ? null : Number(raw.price);
    return {
      id: String(raw.id),
      name: String(raw.name || ''),
      price: price !== null && isFinite(price) ? price : null,
      available: raw.available !== false,
      categoryId: raw.categoryId === null || raw.categoryId === undefined ? '' : String(raw.categoryId),
      image: raw.image ? String(raw.image) : '',
      overLimit: raw.overLimit === true
    };
  }

  function normalizeList(list, mapper) {
    var out = [];
    (Array.isArray(list) ? list : []).forEach(function (raw) {
      var mapped = mapper(raw);
      if (mapped) out.push(mapped);
    });
    return out;
  }

  function validationMessage(res, nameMax) {
    var errors = res.errors || {};
    if (errors.name) return 'الاسم مطلوب ولازم ما يزيد عن ' + nameMax + ' حرف';
    if (errors.price) return 'السعر غير صالح (رقم من 0 مع خانتين عشريتين كحد أقصى)';
    if (errors.item_category_id) return 'التصنيف المختار غير صالح';
    if (errors.image) return 'الصورة غير مقبولة (JPG أو PNG أو WEBP وبحد أقصى 5 ميجابايت)';
    return 'تأكد من البيانات المدخلة وجرّب مرة ثانية';
  }

  function failureMessage(res, nameMax) {
    switch (res.code) {
      case 'NETWORK': return 'تعذّر الاتصال بالسيرفر، تأكد من الإنترنت وجرّب مرة ثانية';
      case 'RATE_LIMITED': return 'طلبات كثيرة بوقت قصير، استنى شوي وجرّب';
      case 'CATEGORY_EXISTS': return 'هذا التصنيف موجود مسبقاً';
      case 'VALIDATION': return validationMessage(res, nameMax);
      case 'MENU_NOT_SUPPORTED':
      case 'FORBIDDEN': return 'نوع نشاطك ما بيدعم المنيو';
      case 'NOT_FOUND': return 'العنصر مش موجود، حدّث الصفحة وجرّب';
      default: return 'صار خطأ بالسيرفر، جرّب مرة ثانية';
    }
  }

  function handleFailure(res, limitKey, nameMax) {
    if (res.status === 401 || res.status === 419) {
      window.location.href = LOGIN_URL;
      return;
    }
    if (res.code === 'PLAN_LIMIT_REACHED') {
      var limit = res.payload && res.payload.limit !== undefined && res.payload.limit !== null ? res.payload.limit : null;
      if (limitKey && limit !== null) {
        openUpgradeModal({ limitKey: limitKey, limit: limit });
      } else {
        showToast('وصلت للحد الأقصى في باقتك الحالية', { danger: true, icon: 'alert-triangle' });
      }
      return;
    }
    showToast(failureMessage(res, nameMax || ITEM_NAME_MAX), { danger: true, icon: 'alert-triangle' });
  }

  function loadAll() {
    state.failed = false;
    return Promise.all([
      call('GET', '/item-categories?kind=menu'),
      call('GET', '/menu-items')
    ]).then(function (results) {
      var cats = results[0];
      var items = results[1];

      if (!cats.ok || !items.ok) {
        var bad = !cats.ok ? cats : items;
        if (bad.status === 401 || bad.status === 419) { window.location.href = LOGIN_URL; return; }
        state.failed = true;
        state.loaded = false;
        renderMenuPage();
        showToast(failureMessage(bad), { danger: true, icon: 'alert-triangle' });
        return;
      }

      state.categories = normalizeList(cats.data, normalizeCategory);
      state.items = normalizeList(items.data, normalizeItem);
      state.categoryLimit = limitOf(cats.meta);
      state.itemLimit = limitOf(items.meta);
      state.loaded = true;
      state.failed = false;

      renderMenuCategoryList();
      renderMenuCategorySelectOptions();
      renderMenuPage();
    });
  }

  function findMenuCategoryById(id) {
    for (var i = 0; i < state.categories.length; i++) {
      if (state.categories[i].id === id) return state.categories[i];
    }
    return null;
  }

  function findMenuItemById(id) {
    for (var i = 0; i < state.items.length; i++) {
      if (state.items[i].id === id) return state.items[i];
    }
    return null;
  }

  function menuCategoryLabel(categoryId) {
    var cat = categoryId ? findMenuCategoryById(categoryId) : null;
    return cat ? cat.name : 'بدون تصنيف';
  }

  function countItemsInCategory(categoryId) {
    return state.items.filter(function (it) { return it.categoryId === categoryId; }).length;
  }

  function upsertItem(item) {
    for (var i = 0; i < state.items.length; i++) {
      if (state.items[i].id === item.id) { state.items[i] = item; return; }
    }
    state.items.unshift(item);
  }

  function dataUrlToBlob(dataUrl) {
    var parts = String(dataUrl).split(',');
    var mimeMatch = parts[0].match(/data:([^;]+)/);
    var mime = mimeMatch ? mimeMatch[1] : 'image/jpeg';
    var binary = atob(parts[1] || '');
    var bytes = new Uint8Array(binary.length);
    for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return new Blob([bytes], { type: mime });
  }

  function imageExtension(mime) {
    if (mime === 'image/png') return 'png';
    if (mime === 'image/webp') return 'webp';
    return 'jpg';
  }

  function renderMenuCategoryList() {
    var list = document.getElementById('mcp-list');
    var empty = document.getElementById('mcp-empty');
    if (!list) return;

    var categories = state.categories;

    if (!categories.length) {
      list.innerHTML = '';
      if (empty) empty.style.display = '';
      bootIcons();
      return;
    }
    if (empty) empty.style.display = 'none';

    list.innerHTML = categories.map(function (cat) {
      var itemsCount = countItemsInCategory(cat.id);

      if (cat.id === menuEditingCategoryId) {
        return (
          '<div class="list-row" data-id="' + escapeHtml(cat.id) + '">' +
            '<input type="text" id="mcp-rename-' + escapeHtml(cat.id) + '" value="' + escapeHtml(cat.name) + '" maxlength="' + CATEGORY_NAME_MAX + '" style="flex:1;">' +
            '<div class="flex gap-8">' +
              '<button type="button" class="icon-btn" data-action="save-menu-category" data-id="' + escapeHtml(cat.id) + '" aria-label="حفظ"><i data-lucide="check" class="icon"></i></button>' +
              '<button type="button" class="icon-btn" data-action="cancel-edit-menu-category" aria-label="إلغاء"><i data-lucide="x" class="icon"></i></button>' +
            '</div>' +
          '</div>'
        );
      }

      return (
        '<div class="list-row" data-id="' + escapeHtml(cat.id) + '">' +
          '<div class="title">' + escapeHtml(cat.name) + '</div>' +
          '<div class="flex gap-8">' +
            '<span class="badge gray">' + itemsCount + ' صنف</span>' +
            '<button type="button" class="icon-btn" data-action="edit-menu-category" data-id="' + escapeHtml(cat.id) + '" aria-label="تعديل"><i data-lucide="pencil" class="icon"></i></button>' +
            '<button type="button" class="icon-btn" data-action="delete-menu-category" data-id="' + escapeHtml(cat.id) + '" aria-label="حذف"><i data-lucide="trash-2" class="icon"></i></button>' +
          '</div>' +
        '</div>'
      );
    }).join('');

    bootIcons();
  }

  function renderMenuCategorySelectOptions() {
    var select = document.getElementById('mie-category');
    if (!select) return;
    var current = select.value;
    var categories = state.categories;

    select.innerHTML = '<option value="">بدون تصنيف</option>' + categories.map(function (cat) {
      return '<option value="' + escapeHtml(cat.id) + '">' + escapeHtml(cat.name) + '</option>';
    }).join('');

    if (categories.some(function (c) { return c.id === current; })) select.value = current;
  }

  function initMenuCategoryPanel() {
    var panel = document.getElementById('mcp-panel');
    var scrim = document.getElementById('mcp-scrim');
    if (!panel) return;

    var newNameInput = document.getElementById('mcp-new-name');
    var addBtn = document.getElementById('mcp-add-btn');

    if (newNameInput) newNameInput.setAttribute('maxlength', String(CATEGORY_NAME_MAX));

    function open() {
      closeSidebarDrawerIfNeeded();
      closeMobileMoreSheet();
      menuEditingCategoryId = null;
      renderMenuCategoryList();

      panel.classList.add('open');
      if (scrim) scrim.classList.add('open');
      document.body.style.overflow = 'hidden';
      bootIcons();
      if (newNameInput) { newNameInput.value = ''; newNameInput.focus(); }
    }

    function close() {
      panel.classList.remove('open');
      if (scrim) scrim.classList.remove('open');
      document.body.style.overflow = '';
      menuEditingCategoryId = null;
    }

    function addCategory() {
      var name = newNameInput ? newNameInput.value.trim() : '';
      if (!name) { if (newNameInput) newNameInput.focus(); return; }
      if (name.length > CATEGORY_NAME_MAX) {
        showToast('اسم التصنيف لازم ما يزيد عن ' + CATEGORY_NAME_MAX + ' حرف', { danger: true, icon: 'alert-triangle' });
        return;
      }
      if (state.categoryLimit !== null && state.categories.length >= state.categoryLimit) {
        openUpgradeModal({ limitKey: 'menuCategories', limit: state.categoryLimit });
        return;
      }
      if (!lock()) return;
      if (addBtn) addBtn.disabled = true;

      call('POST', '/item-categories', { kind: 'menu', name: name }).then(function (res) {
        unlock();
        if (addBtn) addBtn.disabled = false;
        if (!res.ok) { handleFailure(res, 'menuCategories', CATEGORY_NAME_MAX); return; }

        var cat = normalizeCategory(res.data);
        if (cat) state.categories.push(cat);

        if (newNameInput) newNameInput.value = '';
        renderMenuCategoryList();
        renderMenuCategorySelectOptions();
        renderMenuPage();
        showToast('تمت إضافة التصنيف', { icon: 'folder-plus' });
      });
    }

    function saveCategory(id) {
      var input = document.getElementById('mcp-rename-' + id);
      var newName = input ? input.value.trim() : '';
      if (!newName) { if (input) input.focus(); return; }
      if (newName.length > CATEGORY_NAME_MAX) {
        showToast('اسم التصنيف لازم ما يزيد عن ' + CATEGORY_NAME_MAX + ' حرف', { danger: true, icon: 'alert-triangle' });
        return;
      }
      if (!lock()) return;

      call('PATCH', '/item-categories/' + encodeURIComponent(id), { name: newName }).then(function (res) {
        unlock();
        if (!res.ok) { handleFailure(res, null, CATEGORY_NAME_MAX); return; }

        var updated = normalizeCategory(res.data);
        var current = findMenuCategoryById(id);
        if (current && updated) current.name = updated.name;

        menuEditingCategoryId = null;
        renderMenuCategoryList();
        renderMenuCategorySelectOptions();
        renderMenuPage();
        showToast('تم تعديل التصنيف', { icon: 'pencil' });
      });
    }

    function deleteCategory(id) {
      var cat = findMenuCategoryById(id);
      var itemsCount = countItemsInCategory(id);
      var name = cat ? cat.name : 'هذا التصنيف';

      var message = 'سيتم حذف «<strong>' + escapeHtml(name) + '</strong>» نهائياً';
      if (itemsCount > 0) {
        message += '. الأصناف المرتبطة به (' + itemsCount + ') هتتحول تلقائياً لـ«بدون تصنيف» ومش هتتحذف.';
      }

      openConfirmModal({
        icon: 'trash-2',
        danger: true,
        title: 'حذف التصنيف؟',
        message: message,
        confirmLabel: 'حذف',
        cancelLabel: 'إلغاء',
        onConfirm: function () {
          if (!lock()) return;
          call('DELETE', '/item-categories/' + encodeURIComponent(id)).then(function (res) {
            unlock();
            if (!res.ok) { handleFailure(res, null, CATEGORY_NAME_MAX); return; }
            showToast('تم حذف التصنيف', { icon: 'trash-2', danger: true });
            loadAll();
          });
        }
      });
    }

    if (addBtn) addBtn.addEventListener('click', addCategory);
    if (newNameInput) {
      newNameInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); addCategory(); }
      });
    }

    document.addEventListener('click', function (e) {
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-menu-category-panel"]');
      if (openTrigger) { e.preventDefault(); open(); return; }

      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-menu-category-panel"]');
      if (closeTrigger) { close(); return; }

      var editTrigger = e.target.closest && e.target.closest('[data-action="edit-menu-category"]');
      if (editTrigger) {
        menuEditingCategoryId = editTrigger.getAttribute('data-id');
        renderMenuCategoryList();
        var input = document.getElementById('mcp-rename-' + menuEditingCategoryId);
        if (input) { input.focus(); input.select(); }
        return;
      }

      var cancelTrigger = e.target.closest && e.target.closest('[data-action="cancel-edit-menu-category"]');
      if (cancelTrigger) { menuEditingCategoryId = null; renderMenuCategoryList(); return; }

      var saveTrigger = e.target.closest && e.target.closest('[data-action="save-menu-category"]');
      if (saveTrigger) { saveCategory(saveTrigger.getAttribute('data-id')); return; }

      var deleteTrigger = e.target.closest && e.target.closest('[data-action="delete-menu-category"]');
      if (deleteTrigger) { deleteCategory(deleteTrigger.getAttribute('data-id')); return; }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });
  }

  function buildMenuStatusBadge(item) {
    var badge = item.available !== false
      ? '<span class="badge green">متاح</span>'
      : '<span class="badge gray">غير متاح</span>';
    return item.overLimit ? badge + ' <span class="badge gray">خارج الباقة</span>' : badge;
  }

  function renderMenuPage() {
    var tbody = document.getElementById('menu-table-body');
    var dataWrap = document.getElementById('menu-data-wrap');
    var emptyState = document.getElementById('menu-empty-state');
    if (!tbody) return;

    if (!state.loaded) {
      if (dataWrap) dataWrap.style.display = '';
      if (emptyState) emptyState.style.display = 'none';
      tbody.innerHTML = state.failed
        ? '<tr><td colspan="5" style="text-align:center;color:var(--db-text-tertiary);padding:24px;">تعذّر تحميل المنيو <button type="button" class="btn btn-primary" data-action="retry-menu-load" style="margin-inline-start:12px;">إعادة المحاولة</button></td></tr>'
        : '<tr><td colspan="5" style="text-align:center;color:var(--db-text-tertiary);padding:24px;">جاري تحميل المنيو...</td></tr>';
      return;
    }

    var items = state.items;
    var categories = state.categories;

    var totalEl = document.getElementById('menu-stat-total');
    var availableEl = document.getElementById('menu-stat-available');
    var categoriesEl = document.getElementById('menu-stat-categories');
    var unavailableEl = document.getElementById('menu-stat-unavailable');
    if (totalEl) totalEl.textContent = items.length;
    if (availableEl) availableEl.textContent = items.filter(function (it) { return it.available !== false; }).length;
    if (categoriesEl) categoriesEl.textContent = categories.length;
    var catBtnCount = document.getElementById('menu-cat-btn-count');
    if (catBtnCount) catBtnCount.textContent = categories.length;
    if (unavailableEl) unavailableEl.textContent = items.filter(function (it) { return it.available === false; }).length;

    var usageEl = document.getElementById('menu-usage-counter');
    if (usageEl) {
      if (state.itemLimit === null) {
        usageEl.style.display = 'none';
      } else {
        usageEl.textContent = items.length + ' من ' + state.itemLimit + ' ' + LIMIT_NOUNS.menuItems +
          (items.length >= state.itemLimit ? ' — وصلت للحد الأقصى' : '');
        usageEl.style.display = '';
      }
    }

    var term = menuSearchTerm.trim().toLowerCase();
    var visibleItems = term
      ? items.filter(function (it) {
          return (it.name || '').toLowerCase().indexOf(term) !== -1 ||
                 menuCategoryLabel(it.categoryId).toLowerCase().indexOf(term) !== -1;
        })
      : items;

    if (!visibleItems.length && term && items.length) {
      tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--db-text-tertiary);padding:24px;">لا توجد نتائج مطابقة لبحثك</td></tr>';
    } else {
      tbody.innerHTML = visibleItems.map(function (item) {
        var thumb = safeImageSrc(item.image)
          ? '<img src="' + escapeHtml(safeImageSrc(item.image)) + '" class="menu-item-thumb" alt="">'
          : '<span class="menu-item-thumb" style="display:inline-flex;align-items:center;justify-content:center;"><i data-lucide="utensils" class="icon"></i></span>';

        var priceHtml = item.price !== null
          ? '<span class="menu-price"><b>' + item.price.toFixed(2) + '</b><i>₪</i></span>'
          : '<span class="menu-price menu-price--none"><b>—</b></span>';

        return (
          '<tr' + (item.available === false ? ' class="is-unavailable"' : '') + '>' +
            '<td class="menu-td-name" data-label="الصنف"><div class="menu-item-name-cell">' + thumb + '<span>' + escapeHtml(item.name) + '</span></div></td>' +
            '<td class="menu-td-cat" data-label="التصنيف"><span class="menu-cat-chip">' + escapeHtml(menuCategoryLabel(item.categoryId)) + '</span></td>' +
            '<td class="menu-td-price" data-label="السعر">' + priceHtml + '</td>' +
            '<td class="menu-td-status" data-label="الحالة">' + buildMenuStatusBadge(item) + '</td>' +
            '<td class="menu-td-actions">' +
              '<button type="button" class="icon-btn" data-action="toggle-menu-item-availability" data-id="' + escapeHtml(item.id) + '" aria-label="' + (item.available !== false ? 'وضع كغير متاح' : 'وضع كمتاح') + '">' +
                '<i data-lucide="' + (item.available !== false ? 'eye' : 'eye-off') + '" class="icon"></i>' +
              '</button>' +
              '<button type="button" class="icon-btn" data-action="edit-menu-item" data-id="' + escapeHtml(item.id) + '" aria-label="تعديل"><i data-lucide="pencil" class="icon"></i></button>' +
              '<button type="button" class="icon-btn" data-action="delete-menu-item" data-id="' + escapeHtml(item.id) + '" aria-label="حذف"><i data-lucide="trash-2" class="icon"></i></button>' +
            '</td>' +
          '</tr>'
        );
      }).join('');
    }

    if (dataWrap && emptyState) {
      var hasItems = items.length > 0;
      dataWrap.style.display = hasItems ? '' : 'none';
      emptyState.style.display = hasItems ? 'none' : '';
    }

    bootIcons();
  }

  window.renderMenuPage = renderMenuPage;

  function initMenuSearch() {
    var input = document.getElementById('menu-search-input');
    if (!input) return;
    input.addEventListener('input', debounce(function () {
      menuSearchTerm = input.value || '';
      renderMenuPage();
    }, 150));
  }

  function initMenuItemEditPanel() {
    var panel = document.getElementById('mie-panel');
    var scrim = document.getElementById('mie-scrim');
    if (!panel) return;

    var titleEl = document.getElementById('mie-title');
    var nameInput = document.getElementById('mie-name');
    var categorySelect = document.getElementById('mie-category');
    var priceInput = document.getElementById('mie-price');
    var statusGroup = document.getElementById('mie-status-group');
    var imageInput = document.getElementById('mie-image-input');
    var uploadBtn = document.getElementById('mie-upload-btn');
    var removeImageBtn = document.getElementById('mie-remove-image-btn');
    var preview = document.getElementById('mie-image-preview');
    var saveBtn = document.getElementById('mie-save-btn');

    var editingId = null;
    var selectedStatus = 'available';
    var originalImage = '';
    var newImageData = null;
    var imageAction = 'keep';

    if (nameInput) nameInput.setAttribute('maxlength', String(ITEM_NAME_MAX));

    function setStatus(value) {
      selectedStatus = value;
      if (!statusGroup) return;
      statusGroup.querySelectorAll('.seg-btn').forEach(function (btn) {
        btn.classList.toggle('active', btn.getAttribute('data-value') === value);
      });
    }

    function setPreview(imageUrl) {
      if (!preview) return;
      if (imageUrl) {
        preview.style.backgroundImage = toCssUrl(imageUrl);
        preview.innerHTML = '';
        if (removeImageBtn) removeImageBtn.style.display = '';
      } else {
        preview.style.backgroundImage = '';
        preview.innerHTML = '<i data-lucide="utensils" class="icon"></i>';
        if (removeImageBtn) removeImageBtn.style.display = 'none';
        bootIcons();
      }
    }

    function resetForm() {
      if (nameInput) nameInput.value = '';
      if (priceInput) priceInput.value = '';
      if (categorySelect) categorySelect.value = '';
      if (imageInput) imageInput.value = '';
      originalImage = '';
      newImageData = null;
      imageAction = 'keep';
      setStatus('available');
      setPreview(null);
    }

    function fillFormFromItem(item) {
      if (nameInput) nameInput.value = item.name || '';
      if (priceInput) priceInput.value = item.price !== null ? item.price : '';
      if (categorySelect) categorySelect.value = item.categoryId || '';
      if (imageInput) imageInput.value = '';
      originalImage = item.image || '';
      newImageData = null;
      imageAction = 'keep';
      setStatus(item.available === false ? 'unavailable' : 'available');
      setPreview(originalImage || null);
    }

    function open(itemToEdit) {
      closeSidebarDrawerIfNeeded();
      closeMobileMoreSheet();
      renderMenuCategorySelectOptions();

      editingId = itemToEdit ? itemToEdit.id : null;

      if (itemToEdit) {
        fillFormFromItem(itemToEdit);
        if (titleEl) titleEl.textContent = 'تعديل صنف';
      } else {
        resetForm();
        if (titleEl) titleEl.textContent = 'صنف جديد';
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

    function syncImage(item) {
      if (imageAction === 'replace' && newImageData) {
        var blob = dataUrlToBlob(newImageData);
        var form = new FormData();
        form.append('image', blob, 'menu-item.' + imageExtension(blob.type));
        return call('POST', '/menu-items/' + encodeURIComponent(item.id) + '/image', form, UPLOAD_TIMEOUT_MS).then(function (res) {
          if (!res.ok) {
            showToast('انحفظ الصنف لكن تعذّر رفع الصورة، جرّب ترفعها من التعديل', { danger: true, icon: 'alert-triangle' });
            return item;
          }
          return normalizeItem(res.data) || item;
        });
      }

      if (imageAction === 'remove' && originalImage) {
        return call('DELETE', '/menu-items/' + encodeURIComponent(item.id) + '/image').then(function (res) {
          if (!res.ok) {
            showToast('انحفظ الصنف لكن تعذّر حذف الصورة', { danger: true, icon: 'alert-triangle' });
            return item;
          }
          return normalizeItem(res.data) || item;
        });
      }

      return Promise.resolve(item);
    }

    if (uploadBtn && imageInput) {
      uploadBtn.addEventListener('click', function () { imageInput.click(); });
    }
    if (imageInput) {
      imageInput.addEventListener('change', function () {
        var file = imageInput.files && imageInput.files[0];
        if (!file) return;
        compressImageFile(file, 720, 0.8, function (dataUrl) {
          newImageData = dataUrl;
          imageAction = 'replace';
          setPreview(dataUrl);
        });
      });
    }
    if (removeImageBtn) {
      removeImageBtn.addEventListener('click', function () {
        newImageData = null;
        imageAction = originalImage ? 'remove' : 'keep';
        setPreview(null);
        if (imageInput) imageInput.value = '';
      });
    }

    document.addEventListener('click', function (e) {
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-menu-item-add"]');
      if (openTrigger) {
        e.preventDefault();
        if (!state.loaded) {
          showToast('استنى لحد ما يخلص تحميل المنيو', { icon: 'info' });
          return;
        }
        if (state.itemLimit !== null && state.items.length >= state.itemLimit) {
          openUpgradeModal({ limitKey: 'menuItems', limit: state.itemLimit });
          return;
        }
        open(null);
        return;
      }

      var editTrigger = e.target.closest && e.target.closest('[data-action="edit-menu-item"]');
      if (editTrigger) {
        e.preventDefault();
        var itemToEdit = findMenuItemById(editTrigger.getAttribute('data-id'));
        if (itemToEdit) open(itemToEdit);
        return;
      }

      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-menu-item-add"]');
      if (closeTrigger) { close(); return; }

      var segBtn = e.target.closest && e.target.closest('#mie-status-group .seg-btn');
      if (segBtn) setStatus(segBtn.getAttribute('data-value'));
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });

    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var name = nameInput ? nameInput.value.trim() : '';
        if (!name) { if (nameInput) nameInput.focus(); return; }
        if (name.length > ITEM_NAME_MAX) {
          showToast('اسم الصنف لازم ما يزيد عن ' + ITEM_NAME_MAX + ' حرف', { danger: true, icon: 'alert-triangle' });
          return;
        }

        var priceRaw = priceInput ? String(priceInput.value).trim() : '';
        var price = null;
        if (priceRaw !== '') {
          var parsed = Number(priceRaw);
          if (!isFinite(parsed) || parsed < 0 || parsed > PRICE_MAX) {
            showToast('السعر غير صالح', { danger: true, icon: 'alert-triangle' });
            if (priceInput) priceInput.focus();
            return;
          }
          price = Math.round(parsed * 100) / 100;
        }

        if (!editingId && state.itemLimit !== null && state.items.length >= state.itemLimit) {
          openUpgradeModal({ limitKey: 'menuItems', limit: state.itemLimit });
          return;
        }

        if (!lock()) return;
        saveBtn.disabled = true;

        var wasEditing = !!editingId;
        var body = {
          name: name,
          price: price,
          is_available: selectedStatus === 'available',
          item_category_id: categorySelect && categorySelect.value ? Number(categorySelect.value) : null
        };

        var req = wasEditing
          ? call('PATCH', '/menu-items/' + encodeURIComponent(editingId), body)
          : call('POST', '/menu-items', body);

        req.then(function (res) {
          if (!res.ok) {
            unlock();
            saveBtn.disabled = false;
            handleFailure(res, 'menuItems', ITEM_NAME_MAX);
            return null;
          }

          var saved = normalizeItem(res.data);
          if (!saved) {
            unlock();
            saveBtn.disabled = false;
            showToast(failureMessage({ code: 'SERVER' }), { danger: true, icon: 'alert-triangle' });
            return null;
          }

          return syncImage(saved).then(function (finalItem) {
            upsertItem(finalItem);
            unlock();
            saveBtn.disabled = false;
            close();
            renderMenuCategoryList();
            renderMenuPage();
            showToast(wasEditing ? 'تم تعديل الصنف' : 'تمت إضافة الصنف', { icon: 'utensils' });
          });
        }).catch(function () {
          unlock();
          saveBtn.disabled = false;
          showToast(failureMessage({ code: 'SERVER' }), { danger: true, icon: 'alert-triangle' });
          loadAll();
        });
      });
    }
  }

  function initMenuItemActions() {
    document.addEventListener('click', function (e) {
      var retryBtn = e.target.closest && e.target.closest('[data-action="retry-menu-load"]');
      if (retryBtn) {
        e.preventDefault();
        state.failed = false;
        renderMenuPage();
        loadAll();
        return;
      }

      var deleteBtn = e.target.closest && e.target.closest('[data-action="delete-menu-item"]');
      if (deleteBtn) {
        var idToDelete = deleteBtn.getAttribute('data-id');
        var itemToDelete = findMenuItemById(idToDelete);
        var nameHtml = itemToDelete ? '<strong>' + escapeHtml(itemToDelete.name) + '</strong>' : 'هذا الصنف';

        openConfirmModal({
          icon: 'trash-2',
          danger: true,
          title: 'حذف الصنف؟',
          message: 'سيتم حذف «' + nameHtml + '» نهائياً من المنيو',
          confirmLabel: 'حذف',
          cancelLabel: 'إلغاء',
          onConfirm: function () {
            if (!lock()) return;
            call('DELETE', '/menu-items/' + encodeURIComponent(idToDelete)).then(function (res) {
              unlock();
              if (!res.ok) { handleFailure(res, null, ITEM_NAME_MAX); return; }
              state.items = state.items.filter(function (it) { return it.id !== idToDelete; });
              renderMenuCategoryList();
              renderMenuPage();
              showToast('تم حذف الصنف', { icon: 'trash-2', danger: true });
            });
          }
        });
        return;
      }

      var toggleBtn = e.target.closest && e.target.closest('[data-action="toggle-menu-item-availability"]');
      if (toggleBtn) {
        var idToToggle = toggleBtn.getAttribute('data-id');
        var current = findMenuItemById(idToToggle);
        if (!current) return;
        if (!lock()) return;

        call('PATCH', '/menu-items/' + encodeURIComponent(idToToggle), { is_available: current.available === false }).then(function (res) {
          unlock();
          if (!res.ok) { handleFailure(res, null, ITEM_NAME_MAX); return; }
          var updated = normalizeItem(res.data);
          if (updated) upsertItem(updated);
          renderMenuPage();
          var nowAvailable = updated ? updated.available : current.available === false;
          showToast(nowAvailable ? 'الصنف صار متاح' : 'الصنف صار غير متاح', {
            icon: nowAvailable ? 'eye' : 'eye-off',
            danger: !nowAvailable
          });
        });
        return;
      }
    });
  }

  GM.registerPage('menu', {
    partials: [
      ['#menu-category-slot', 'menu-category-panel.html'],
      ['#menu-item-edit-slot', 'menu-item-edit-panel.html']
    ],
    init: function () {
      renderMenuPage();
      initMenuCategoryPanel();
      initMenuItemEditPanel();
      initMenuItemActions();
      initMenuSearch();
      loadAll();
    }
  });

})();