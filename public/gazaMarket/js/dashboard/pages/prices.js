(function () {
  'use strict';

  var GM = window.GMDash;
  if (!GM || !GM.registerPage) { console.error('GMDash is missing: load js/dashboard/core.js, shell.js, page-runner.js and common.js first.'); return; }

  var getStoreTypeConfig = GM.getStoreTypeConfig;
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
  var storeHasDiscounts = GM.storeHasDiscounts;
  var storeHasProductField = GM.storeHasProductField;
  var getExtraFieldDefs = GM.getExtraFieldDefs;
  var renderExtraFields = GM.renderExtraFields;
  var readExtraFields = GM.readExtraFields;
  var formatExtraFields = GM.formatExtraFields;
  var extraFieldsMatch = GM.extraFieldsMatch;

  var API_BASE = '/api/dashboard';
  var CSRF_REFRESH_URL = '/api/auth/me';
  var LOGIN_URL = '/places/login';
  var TIMEOUT_MS = 15000;
  var UPLOAD_TIMEOUT_MS = 60000;
  var ITEM_NAME_MAX = 100;
  var CATEGORY_NAME_MAX = 45;
  var DETAILS_MAX = 300;
  var BRAND_MAX = 40;
  var SIZE_MAX = 20;
  var COLOR_MAX = 40;
  var MATERIAL_MAX = 40;
  var PRICE_MAX = 999999.99;

  var state = {
    categories: [],
    items: [],
    categoryLimit: null,
    itemLimit: null,
    discountLimit: null,
    loaded: false,
    failed: false
  };

  var busy = false;
  var csrfPromise = null;
  var productEditingCategoryId = null;
  var productSearchTerm = '';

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

  function limitOf(meta, key) {
    var value = meta ? meta[key] : null;
    if (value === null || value === undefined || value === '') return null;
    var n = Number(value);
    return isFinite(n) && n >= 0 ? Math.floor(n) : null;
  }

  function normalizeCategory(raw) {
    if (!raw || raw.id === null || raw.id === undefined) return null;
    return { id: String(raw.id), name: String(raw.name || ''), overLimit: raw.overLimit === true };
  }

  function normalizeExtra(raw) {
    if (!raw || typeof raw !== 'object' || Array.isArray(raw)) return null;
    var out = {};
    var any = false;
    Object.keys(raw).forEach(function (key) {
      var value = raw[key];
      if (value === null || value === undefined || value === '') return;
      out[key] = String(value);
      any = true;
    });
    return any ? out : null;
  }

  function normalizeItem(raw) {
    if (!raw || raw.id === null || raw.id === undefined) return null;
    var price = raw.price === null || raw.price === undefined || raw.price === '' ? null : Number(raw.price);
    return {
      id: String(raw.id),
      name: String(raw.name || ''),
      price: price !== null && isFinite(price) ? price : null,
      available: raw.available !== false,
      discount: raw.discount === true,
      categoryId: raw.categoryId === null || raw.categoryId === undefined ? '' : String(raw.categoryId),
      details: raw.details ? String(raw.details) : '',
      brand: raw.brand ? String(raw.brand) : '',
      size: raw.size ? String(raw.size) : '',
      color: raw.color ? String(raw.color) : '',
      material: raw.material ? String(raw.material) : '',
      extra: normalizeExtra(raw.extra),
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
    if (errors.details || errors.brand || errors.size || errors.color || errors.material) return 'واحد من الحقول أطول من المسموح، اختصره وجرّب';
    return 'تأكد من البيانات المدخلة وجرّب مرة ثانية';
  }

  function failureMessage(res, nameMax) {
    switch (res.code) {
      case 'NETWORK': return 'تعذّر الاتصال بالسيرفر، تأكد من الإنترنت وجرّب مرة ثانية';
      case 'RATE_LIMITED': return 'طلبات كثيرة بوقت قصير، استنى شوي وجرّب';
      case 'CATEGORY_EXISTS': return 'هذا التصنيف موجود مسبقاً';
      case 'VALIDATION': return validationMessage(res, nameMax);
      case 'DISCOUNT_NOT_SUPPORTED': return 'نوع نشاطك ما بيدعم الخصومات';
      case 'STORE_PRODUCTS_NOT_SUPPORTED':
      case 'FORBIDDEN': return 'نوع نشاطك ما بيدعم المنتجات';
      case 'NOT_FOUND': return 'العنصر مش موجود، حدّث الصفحة وجرّب';
      default: return 'صار خطأ بالسيرفر، جرّب مرة ثانية';
    }
  }

  function handleFailure(res, limitKey, nameMax) {
    if (res.status === 401 || res.status === 419) {
      window.location.href = LOGIN_URL;
      return;
    }
    if (res.code === 'DISCOUNT_LIMIT_REACHED') {
      var discountLimit = res.payload && res.payload.limit !== undefined && res.payload.limit !== null ? res.payload.limit : state.discountLimit;
      if (discountLimit !== null && discountLimit !== undefined) {
        openUpgradeModal({ limitKey: 'discountedProducts', limit: discountLimit });
      } else {
        showToast('وصلت للحد الأقصى للخصومات في باقتك الحالية', { danger: true, icon: 'alert-triangle' });
      }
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
      call('GET', '/item-categories?kind=product'),
      call('GET', '/store-products')
    ]).then(function (results) {
      var cats = results[0];
      var items = results[1];

      if (!cats.ok || !items.ok) {
        var bad = !cats.ok ? cats : items;
        if (bad.status === 401 || bad.status === 419) { window.location.href = LOGIN_URL; return; }
        state.failed = true;
        state.loaded = false;
        renderProductsPage();
        showToast(failureMessage(bad), { danger: true, icon: 'alert-triangle' });
        return;
      }

      state.categories = normalizeList(cats.data, normalizeCategory);
      state.items = normalizeList(items.data, normalizeItem);
      state.categoryLimit = limitOf(cats.meta, 'limit');
      state.itemLimit = limitOf(items.meta, 'limit');
      state.discountLimit = limitOf(items.meta, 'discountLimit');
      state.loaded = true;
      state.failed = false;

      renderProductCategoryList();
      renderProductCategorySelectOptions();
      renderProductsPage();
    });
  }

  function findProductCategoryById(id) {
    for (var i = 0; i < state.categories.length; i++) {
      if (state.categories[i].id === id) return state.categories[i];
    }
    return null;
  }

  function findProductItemById(id) {
    for (var i = 0; i < state.items.length; i++) {
      if (state.items[i].id === id) return state.items[i];
    }
    return null;
  }

  function productCategoryLabel(categoryId) {
    var cat = categoryId ? findProductCategoryById(categoryId) : null;
    return cat ? cat.name : 'بدون تصنيف';
  }

  function countItemsInProductCategory(categoryId) {
    return state.items.filter(function (it) { return it.categoryId === categoryId; }).length;
  }

  function countDiscountedProducts(excludeId) {
    return state.items.filter(function (it) {
      return it.discount === true && it.id !== excludeId;
    }).length;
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

  function renderProductCategorySuggestions() {
    var wrap = document.getElementById('pcp-suggestions');
    var box = document.getElementById('pcp-suggestions-list');
    if (!wrap || !box) return;

    var config = getStoreTypeConfig();
    var suggested = (config && Array.isArray(config.suggestedCategories)) ? config.suggestedCategories : [];

    var nameInput = document.getElementById('pcp-new-name');
    if (nameInput && suggested.length) nameInput.placeholder = 'مثال: ' + suggested[0];

    var existing = state.categories.map(function (cat) {
      return String(cat.name || '').trim();
    });
    var remaining = suggested.filter(function (name) { return existing.indexOf(name) === -1; });

    if (!remaining.length) {
      wrap.style.display = 'none';
      box.innerHTML = '';
      return;
    }

    box.innerHTML = remaining.map(function (name) {
      return '<button type="button" class="btn btn-ghost btn-sm" data-action="add-product-category-suggestion" data-name="' + escapeHtml(name) + '">' +
        '<i data-lucide="plus" class="icon"></i> ' + escapeHtml(name) +
      '</button>';
    }).join('');
    wrap.style.display = '';
    bootIcons();
  }

  function renderProductCategoryList() {
    var list = document.getElementById('pcp-list');
    var empty = document.getElementById('pcp-empty');
    if (!list) return;

    renderProductCategorySuggestions();

    var categories = state.categories;

    if (!categories.length) {
      list.innerHTML = '';
      if (empty) empty.style.display = '';
      bootIcons();
      return;
    }
    if (empty) empty.style.display = 'none';

    list.innerHTML = categories.map(function (cat) {
      var itemsCount = countItemsInProductCategory(cat.id);

      if (cat.id === productEditingCategoryId) {
        return (
          '<div class="list-row" data-id="' + escapeHtml(cat.id) + '">' +
            '<input type="text" id="pcp-rename-' + escapeHtml(cat.id) + '" value="' + escapeHtml(cat.name) + '" maxlength="' + CATEGORY_NAME_MAX + '" style="flex:1;">' +
            '<div class="flex gap-8">' +
              '<button type="button" class="icon-btn" data-action="save-product-category" data-id="' + escapeHtml(cat.id) + '" aria-label="حفظ"><i data-lucide="check" class="icon"></i></button>' +
              '<button type="button" class="icon-btn" data-action="cancel-edit-product-category" aria-label="إلغاء"><i data-lucide="x" class="icon"></i></button>' +
            '</div>' +
          '</div>'
        );
      }

      return (
        '<div class="list-row" data-id="' + escapeHtml(cat.id) + '">' +
          '<div class="title">' + escapeHtml(cat.name) + '</div>' +
          '<div class="flex gap-8">' +
            '<span class="badge gray">' + itemsCount + ' منتج</span>' +
            '<button type="button" class="icon-btn" data-action="edit-product-category" data-id="' + escapeHtml(cat.id) + '" aria-label="تعديل"><i data-lucide="pencil" class="icon"></i></button>' +
            '<button type="button" class="icon-btn" data-action="delete-product-category" data-id="' + escapeHtml(cat.id) + '" aria-label="حذف"><i data-lucide="trash-2" class="icon"></i></button>' +
          '</div>' +
        '</div>'
      );
    }).join('');

    bootIcons();
  }

  function renderProductCategorySelectOptions() {
    var select = document.getElementById('pie-category');
    if (!select) return;
    var current = select.value;
    var categories = state.categories;

    select.innerHTML = '<option value="">بدون تصنيف</option>' + categories.map(function (cat) {
      return '<option value="' + escapeHtml(cat.id) + '">' + escapeHtml(cat.name) + '</option>';
    }).join('');

    if (categories.some(function (c) { return c.id === current; })) select.value = current;
  }

  function initProductCategoryPanel() {
    var panel = document.getElementById('pcp-panel');
    var scrim = document.getElementById('pcp-scrim');
    if (!panel) return;

    var newNameInput = document.getElementById('pcp-new-name');
    var addBtn = document.getElementById('pcp-add-btn');

    if (newNameInput) newNameInput.setAttribute('maxlength', String(CATEGORY_NAME_MAX));

    function open() {
      closeSidebarDrawerIfNeeded();
      closeMobileMoreSheet();
      productEditingCategoryId = null;
      renderProductCategoryList();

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
      productEditingCategoryId = null;
    }

    function createCategory(name, afterCreate) {
      if (!name) { if (newNameInput) newNameInput.focus(); return; }
      if (name.length > CATEGORY_NAME_MAX) {
        showToast('اسم التصنيف لازم ما يزيد عن ' + CATEGORY_NAME_MAX + ' حرف', { danger: true, icon: 'alert-triangle' });
        return;
      }
      if (!state.loaded) {
        showToast('استنى لحد ما يخلص تحميل المنتجات', { icon: 'info' });
        return;
      }
      if (state.categoryLimit !== null && state.categories.length >= state.categoryLimit) {
        openUpgradeModal({ limitKey: 'productCategories', limit: state.categoryLimit });
        return;
      }
      if (!lock()) return;
      if (addBtn) addBtn.disabled = true;

      call('POST', '/item-categories', { kind: 'product', name: name }).then(function (res) {
        unlock();
        if (addBtn) addBtn.disabled = false;
        if (!res.ok) { handleFailure(res, 'productCategories', CATEGORY_NAME_MAX); return; }

        var cat = normalizeCategory(res.data);
        if (cat) state.categories.push(cat);

        if (afterCreate) afterCreate();
        renderProductCategoryList();
        renderProductCategorySelectOptions();
        renderProductsPage();
        showToast('تمت إضافة التصنيف', { icon: 'folder-plus' });
      });
    }

    function addCategory() {
      var name = newNameInput ? newNameInput.value.trim() : '';
      createCategory(name, function () {
        if (newNameInput) newNameInput.value = '';
      });
    }

    function saveCategory(id) {
      var input = document.getElementById('pcp-rename-' + id);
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
        var current = findProductCategoryById(id);
        if (current && updated) current.name = updated.name;

        productEditingCategoryId = null;
        renderProductCategoryList();
        renderProductCategorySelectOptions();
        renderProductsPage();
        showToast('تم تعديل التصنيف', { icon: 'pencil' });
      });
    }

    function deleteCategory(id) {
      var cat = findProductCategoryById(id);
      var itemsCount = countItemsInProductCategory(id);
      var name = cat ? cat.name : 'هذا التصنيف';

      var message = 'سيتم حذف «<strong>' + escapeHtml(name) + '</strong>» نهائياً';
      if (itemsCount > 0) {
        message += '. المنتجات المرتبطة به (' + itemsCount + ') هتتحول تلقائياً لـ«بدون تصنيف» ومش هتتحذف.';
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
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-product-category-panel"]');
      if (openTrigger) { e.preventDefault(); open(); return; }

      var suggestionTrigger = e.target.closest && e.target.closest('[data-action="add-product-category-suggestion"]');
      if (suggestionTrigger) {
        e.preventDefault();
        createCategory((suggestionTrigger.getAttribute('data-name') || '').trim(), null);
        return;
      }

      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-product-category-panel"]');
      if (closeTrigger) { close(); return; }

      var editTrigger = e.target.closest && e.target.closest('[data-action="edit-product-category"]');
      if (editTrigger) {
        productEditingCategoryId = editTrigger.getAttribute('data-id');
        renderProductCategoryList();
        var input = document.getElementById('pcp-rename-' + productEditingCategoryId);
        if (input) { input.focus(); input.select(); }
        return;
      }

      var cancelTrigger = e.target.closest && e.target.closest('[data-action="cancel-edit-product-category"]');
      if (cancelTrigger) { productEditingCategoryId = null; renderProductCategoryList(); return; }

      var saveTrigger = e.target.closest && e.target.closest('[data-action="save-product-category"]');
      if (saveTrigger) { saveCategory(saveTrigger.getAttribute('data-id')); return; }

      var deleteTrigger = e.target.closest && e.target.closest('[data-action="delete-product-category"]');
      if (deleteTrigger) { deleteCategory(deleteTrigger.getAttribute('data-id')); return; }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });
  }

  function buildProductStatusBadge(item) {
    var badge = item.available !== false
      ? '<span class="badge green">متاح</span>'
      : '<span class="badge gray">غير متاح</span>';
    return item.overLimit ? badge + ' <span class="badge gray">خارج الباقة</span>' : badge;
  }

  function renderProductsPage() {
    var tbody = document.getElementById('product-table-body');
    var dataWrap = document.getElementById('product-data-wrap');
    var emptyState = document.getElementById('product-empty-state');
    if (!tbody) return;

    if (!state.loaded) {
      if (dataWrap) dataWrap.style.display = '';
      if (emptyState) emptyState.style.display = 'none';
      tbody.innerHTML = state.failed
        ? '<tr><td colspan="5" style="text-align:center;color:var(--db-text-tertiary);padding:24px;">تعذّر تحميل المنتجات <button type="button" class="btn btn-primary" data-action="retry-product-load" style="margin-inline-start:12px;">إعادة المحاولة</button></td></tr>'
        : '<tr><td colspan="5" style="text-align:center;color:var(--db-text-tertiary);padding:24px;">جاري تحميل المنتجات...</td></tr>';
      return;
    }

    var items = state.items;
    var categories = state.categories;

    var totalEl = document.getElementById('product-stat-total');
    var availableEl = document.getElementById('product-stat-available');
    var categoriesEl = document.getElementById('product-stat-categories');
    var unavailableEl = document.getElementById('product-stat-unavailable');
    if (totalEl) totalEl.textContent = items.length;
    if (availableEl) availableEl.textContent = items.filter(function (it) { return it.available !== false; }).length;
    if (categoriesEl) categoriesEl.textContent = categories.length;
    var catBtnCount = document.getElementById('product-cat-btn-count');
    if (catBtnCount) catBtnCount.textContent = categories.length;
    if (unavailableEl) unavailableEl.textContent = items.filter(function (it) { return it.available === false; }).length;

    var usageEl = document.getElementById('product-usage-counter');
    if (usageEl) {
      if (state.itemLimit === null) {
        usageEl.style.display = 'none';
      } else {
        usageEl.textContent = items.length + ' من ' + state.itemLimit + ' ' + LIMIT_NOUNS.products +
          (items.length >= state.itemLimit ? ' — وصلت للحد الأقصى' : '');
        usageEl.style.display = '';
      }
    }

    var term = productSearchTerm.trim().toLowerCase();
    var visibleItems = term
      ? items.filter(function (it) {
          return (it.name || '').toLowerCase().indexOf(term) !== -1 ||
                 productCategoryLabel(it.categoryId).toLowerCase().indexOf(term) !== -1 ||
                 (storeHasProductField('brand') && (it.brand || '').toLowerCase().indexOf(term) !== -1) ||
                 (storeHasProductField('color') && (it.color || '').toLowerCase().indexOf(term) !== -1) ||
                 (storeHasProductField('material') && (it.material || '').toLowerCase().indexOf(term) !== -1) ||
                 extraFieldsMatch(term, getExtraFieldDefs('product'), it.extra);
        })
      : items;

    if (!visibleItems.length && term && items.length) {
      tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--db-text-tertiary);padding:24px;">لا توجد نتائج مطابقة لبحثك</td></tr>';
    } else {
      tbody.innerHTML = visibleItems.map(function (item) {
        var thumb = safeImageSrc(item.image)
          ? '<img src="' + escapeHtml(safeImageSrc(item.image)) + '" class="menu-item-thumb" alt="">'
          : '<span class="menu-item-thumb" style="display:inline-flex;align-items:center;justify-content:center;"><i data-lucide="package" class="icon"></i></span>';

        var sizeChip = (storeHasProductField('size') && item.size)
          ? ' <span class="menu-cat-chip">مقاس ' + escapeHtml(item.size) + '</span>'
          : '';
        var detailsLine = (storeHasProductField('details') && item.details)
          ? '<div class="sub" style="font-size:12px;color:var(--db-text-tertiary);">' + escapeHtml(item.details) + '</div>'
          : '';
        var attrParts = [];
        if (storeHasProductField('brand') && item.brand) attrParts.push('الماركة: ' + escapeHtml(item.brand));
        if (storeHasProductField('material') && item.material) attrParts.push('الخامة: ' + escapeHtml(item.material));
        if (storeHasProductField('color') && item.color) attrParts.push('اللون: ' + escapeHtml(item.color));
        formatExtraFields(getExtraFieldDefs('product'), item.extra).forEach(function (part) { attrParts.push(part); });
        var attrsLine = attrParts.length
          ? '<div class="sub" style="font-size:12px;color:var(--db-text-tertiary);">' + attrParts.join(' · ') + '</div>'
          : '';
        var discountBadge = (storeHasDiscounts() && item.discount === true)
          ? ' <span class="badge red">خصم</span>'
          : '';
        var priceHtml = item.price !== null
          ? '<span class="menu-price"><b>' + item.price.toFixed(2) + '</b><i>₪</i></span>'
          : '<span class="menu-price menu-price--none"><b>—</b></span>';

        return (
          '<tr' + (item.available === false ? ' class="is-unavailable"' : '') + '>' +
            '<td class="menu-td-name" data-label="المنتج"><div class="menu-item-name-cell">' + thumb + '<span>' + escapeHtml(item.name) + detailsLine + attrsLine + '</span></div></td>' +
            '<td class="menu-td-cat" data-label="التصنيف"><span class="menu-cat-chip">' + escapeHtml(productCategoryLabel(item.categoryId)) + '</span>' + sizeChip + '</td>' +
            '<td class="menu-td-price" data-label="السعر">' + priceHtml + '</td>' +
            '<td class="menu-td-status" data-label="الحالة">' + buildProductStatusBadge(item) + discountBadge + '</td>' +
            '<td class="menu-td-actions">' +
              '<button type="button" class="icon-btn" data-action="toggle-product-item-availability" data-id="' + escapeHtml(item.id) + '" aria-label="' + (item.available !== false ? 'وضع كغير متاح' : 'وضع كمتاح') + '">' +
                '<i data-lucide="' + (item.available !== false ? 'eye' : 'eye-off') + '" class="icon"></i>' +
              '</button>' +
              '<button type="button" class="icon-btn" data-action="edit-product-item" data-id="' + escapeHtml(item.id) + '" aria-label="تعديل"><i data-lucide="pencil" class="icon"></i></button>' +
              '<button type="button" class="icon-btn" data-action="delete-product-item" data-id="' + escapeHtml(item.id) + '" aria-label="حذف"><i data-lucide="trash-2" class="icon"></i></button>' +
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

  window.renderProductsPage = renderProductsPage;

  function initProductSearch() {
    var input = document.getElementById('product-search-input');
    if (!input) return;
    input.addEventListener('input', debounce(function () {
      productSearchTerm = input.value || '';
      renderProductsPage();
    }, 150));
  }

  function initProductItemEditPanel() {
    var panel = document.getElementById('pie-panel');
    var scrim = document.getElementById('pie-scrim');
    if (!panel) return;

    var titleEl = document.getElementById('pie-title');
    var nameInput = document.getElementById('pie-name');
    var categorySelect = document.getElementById('pie-category');
    var priceInput = document.getElementById('pie-price');
    var statusGroup = document.getElementById('pie-status-group');
    var sizeField = document.getElementById('pie-size-field');
    var sizeInput = document.getElementById('pie-size');
    var detailsField = document.getElementById('pie-details-field');
    var detailsInput = document.getElementById('pie-details');
    var brandField = document.getElementById('pie-brand-field');
    var brandInput = document.getElementById('pie-brand');
    var colorField = document.getElementById('pie-color-field');
    var colorInput = document.getElementById('pie-color');
    var materialField = document.getElementById('pie-material-field');
    var materialInput = document.getElementById('pie-material');
    var extraContainer = document.getElementById('pie-extra-fields');
    var discountField = document.getElementById('pie-discount-field');
    var discountGroup = document.getElementById('pie-discount-group');
    var imageInput = document.getElementById('pie-image-input');
    var uploadBtn = document.getElementById('pie-upload-btn');
    var removeImageBtn = document.getElementById('pie-remove-image-btn');
    var preview = document.getElementById('pie-image-preview');
    var saveBtn = document.getElementById('pie-save-btn');

    var editingId = null;
    var selectedStatus = 'available';
    var selectedDiscount = false;
    var originalImage = '';
    var newImageData = null;
    var imageAction = 'keep';

    if (nameInput) nameInput.setAttribute('maxlength', String(ITEM_NAME_MAX));
    if (detailsInput) detailsInput.setAttribute('maxlength', String(DETAILS_MAX));
    if (brandInput) brandInput.setAttribute('maxlength', String(BRAND_MAX));
    if (sizeInput) sizeInput.setAttribute('maxlength', String(SIZE_MAX));
    if (colorInput) colorInput.setAttribute('maxlength', String(COLOR_MAX));
    if (materialInput) materialInput.setAttribute('maxlength', String(MATERIAL_MAX));

    function setStatus(value) {
      selectedStatus = value;
      if (!statusGroup) return;
      statusGroup.querySelectorAll('.seg-btn').forEach(function (btn) {
        btn.classList.toggle('active', btn.getAttribute('data-value') === value);
      });
    }

    function setDiscount(isOn) {
      selectedDiscount = !!isOn;
      if (!discountGroup) return;
      discountGroup.querySelectorAll('.seg-btn').forEach(function (btn) {
        btn.classList.toggle('active', (btn.getAttribute('data-value') === 'discount') === selectedDiscount);
      });
    }

    function canEnableDiscount() {
      if (state.discountLimit === null) return true;
      if (countDiscountedProducts(editingId) < state.discountLimit) return true;
      openUpgradeModal({ limitKey: 'discountedProducts', limit: state.discountLimit });
      return false;
    }

    function applyFieldVisibility() {
      if (sizeField) sizeField.style.display = storeHasProductField('size') ? '' : 'none';
      if (discountField) discountField.style.display = storeHasDiscounts() ? '' : 'none';
      if (detailsField) detailsField.style.display = storeHasProductField('details') ? '' : 'none';
      if (brandField) brandField.style.display = storeHasProductField('brand') ? '' : 'none';
      if (colorField) colorField.style.display = storeHasProductField('color') ? '' : 'none';
      if (materialField) materialField.style.display = storeHasProductField('material') ? '' : 'none';
      applyFieldHints();
    }

    function applyFieldHints() {
      var config = getStoreTypeConfig();
      var hints = (config && config.productHints) || {};
      var pairs = [
        [nameInput, 'name'],
        [detailsInput, 'details'],
        [sizeInput, 'size'],
        [brandInput, 'brand'],
        [colorInput, 'color'],
        [materialInput, 'material']
      ];
      pairs.forEach(function (pair) {
        if (pair[0] && hints[pair[1]]) pair[0].placeholder = hints[pair[1]];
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
        preview.innerHTML = '<i data-lucide="package" class="icon"></i>';
        if (removeImageBtn) removeImageBtn.style.display = 'none';
        bootIcons();
      }
    }

    function resetForm() {
      if (nameInput) nameInput.value = '';
      if (priceInput) priceInput.value = '';
      if (sizeInput) sizeInput.value = '';
      if (detailsInput) detailsInput.value = '';
      if (brandInput) brandInput.value = '';
      if (colorInput) colorInput.value = '';
      if (materialInput) materialInput.value = '';
      if (categorySelect) categorySelect.value = '';
      if (imageInput) imageInput.value = '';
      originalImage = '';
      newImageData = null;
      imageAction = 'keep';
      setStatus('available');
      setDiscount(false);
      setPreview(null);
    }

    function fillFormFromItem(item) {
      if (nameInput) nameInput.value = item.name || '';
      if (priceInput) priceInput.value = item.price !== null ? item.price : '';
      if (sizeInput) sizeInput.value = item.size || '';
      if (detailsInput) detailsInput.value = item.details || '';
      if (brandInput) brandInput.value = item.brand || '';
      if (colorInput) colorInput.value = item.color || '';
      if (materialInput) materialInput.value = item.material || '';
      if (categorySelect) categorySelect.value = item.categoryId || '';
      if (imageInput) imageInput.value = '';
      originalImage = item.image || '';
      newImageData = null;
      imageAction = 'keep';
      setStatus(item.available === false ? 'unavailable' : 'available');
      setDiscount(item.discount === true);
      setPreview(originalImage || null);
    }

    function open(itemToEdit) {
      closeSidebarDrawerIfNeeded();
      closeMobileMoreSheet();
      renderProductCategorySelectOptions();
      applyFieldVisibility();
      renderExtraFields(extraContainer, 'pie', getExtraFieldDefs('product'), itemToEdit ? itemToEdit.extra : null);

      editingId = itemToEdit ? itemToEdit.id : null;

      if (itemToEdit) {
        fillFormFromItem(itemToEdit);
        if (titleEl) titleEl.textContent = 'تعديل منتج';
      } else {
        resetForm();
        if (titleEl) titleEl.textContent = 'منتج جديد';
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
        form.append('image', blob, 'product.' + imageExtension(blob.type));
        return call('POST', '/store-products/' + encodeURIComponent(item.id) + '/image', form, UPLOAD_TIMEOUT_MS).then(function (res) {
          if (!res.ok) {
            showToast('انحفظ المنتج لكن تعذّر رفع الصورة، جرّب ترفعها من التعديل', { danger: true, icon: 'alert-triangle' });
            return item;
          }
          return normalizeItem(res.data) || item;
        });
      }

      if (imageAction === 'remove' && originalImage) {
        return call('DELETE', '/store-products/' + encodeURIComponent(item.id) + '/image').then(function (res) {
          if (!res.ok) {
            showToast('انحفظ المنتج لكن تعذّر حذف الصورة', { danger: true, icon: 'alert-triangle' });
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
      var openTrigger = e.target.closest && e.target.closest('[data-action="open-product-item-add"]');
      if (openTrigger) {
        e.preventDefault();
        if (!state.loaded) {
          showToast('استنى لحد ما يخلص تحميل المنتجات', { icon: 'info' });
          return;
        }
        if (state.itemLimit !== null && state.items.length >= state.itemLimit) {
          openUpgradeModal({ limitKey: 'products', limit: state.itemLimit });
          return;
        }
        open(null);
        return;
      }

      var editTrigger = e.target.closest && e.target.closest('[data-action="edit-product-item"]');
      if (editTrigger) {
        e.preventDefault();
        var itemToEdit = findProductItemById(editTrigger.getAttribute('data-id'));
        if (itemToEdit) open(itemToEdit);
        return;
      }

      var closeTrigger = e.target.closest && e.target.closest('[data-action="close-product-item-add"]');
      if (closeTrigger) { close(); return; }

      var segBtn = e.target.closest && e.target.closest('#pie-status-group .seg-btn');
      if (segBtn) setStatus(segBtn.getAttribute('data-value'));

      var discountBtn = e.target.closest && e.target.closest('#pie-discount-group .seg-btn');
      if (discountBtn) {
        var wantsDiscount = discountBtn.getAttribute('data-value') === 'discount';
        if (wantsDiscount && !selectedDiscount && !canEnableDiscount()) return;
        setDiscount(wantsDiscount);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panel.classList.contains('open')) close();
    });

    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var name = nameInput ? nameInput.value.trim() : '';
        if (!name) { if (nameInput) nameInput.focus(); return; }
        if (name.length > ITEM_NAME_MAX) {
          showToast('اسم المنتج لازم ما يزيد عن ' + ITEM_NAME_MAX + ' حرف', { danger: true, icon: 'alert-triangle' });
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

        var withDetailsField = storeHasProductField('details');
        var withDiscountFields = storeHasDiscounts();
        var withSizeField = storeHasProductField('size');
        var withBrandField = storeHasProductField('brand');
        var withColorField = storeHasProductField('color');
        var withMaterialField = storeHasProductField('material');
        var extraDefs = getExtraFieldDefs('product');

        if (!editingId && state.itemLimit !== null && state.items.length >= state.itemLimit) {
          openUpgradeModal({ limitKey: 'products', limit: state.itemLimit });
          return;
        }

        if (withDiscountFields && selectedDiscount) {
          var current = editingId ? findProductItemById(editingId) : null;
          var alreadyDiscounted = !!(current && current.discount === true);
          if (!alreadyDiscounted && !canEnableDiscount()) {
            setDiscount(false);
            return;
          }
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
        if (withDetailsField) body.details = detailsInput ? detailsInput.value.trim() : '';
        if (withSizeField) body.size = sizeInput ? sizeInput.value.trim() : '';
        if (withBrandField) body.brand = brandInput ? brandInput.value.trim() : '';
        if (withColorField) body.color = colorInput ? colorInput.value.trim() : '';
        if (withMaterialField) body.material = materialInput ? materialInput.value.trim() : '';
        if (extraDefs.length) body.extra = readExtraFields(extraContainer, extraDefs);
        if (withDiscountFields) body.has_discount = selectedDiscount;

        var req = wasEditing
          ? call('PATCH', '/store-products/' + encodeURIComponent(editingId), body)
          : call('POST', '/store-products', body);

        req.then(function (res) {
          if (!res.ok) {
            unlock();
            saveBtn.disabled = false;
            handleFailure(res, 'products', ITEM_NAME_MAX);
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
            renderProductCategoryList();
            renderProductsPage();
            showToast(wasEditing ? 'تم تعديل المنتج' : 'تمت إضافة المنتج', { icon: 'package' });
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

  function initProductItemActions() {
    document.addEventListener('click', function (e) {
      var retryBtn = e.target.closest && e.target.closest('[data-action="retry-product-load"]');
      if (retryBtn) {
        e.preventDefault();
        state.failed = false;
        renderProductsPage();
        loadAll();
        return;
      }

      var deleteBtn = e.target.closest && e.target.closest('[data-action="delete-product-item"]');
      if (deleteBtn) {
        var idToDelete = deleteBtn.getAttribute('data-id');
        var itemToDelete = findProductItemById(idToDelete);
        var nameHtml = itemToDelete ? '<strong>' + escapeHtml(itemToDelete.name) + '</strong>' : 'هذا المنتج';

        openConfirmModal({
          icon: 'trash-2',
          danger: true,
          title: 'حذف المنتج؟',
          message: 'سيتم حذف «' + nameHtml + '» نهائياً من قائمة منتجاتك',
          confirmLabel: 'حذف',
          cancelLabel: 'إلغاء',
          onConfirm: function () {
            if (!lock()) return;
            call('DELETE', '/store-products/' + encodeURIComponent(idToDelete)).then(function (res) {
              unlock();
              if (!res.ok) { handleFailure(res, null, ITEM_NAME_MAX); return; }
              state.items = state.items.filter(function (it) { return it.id !== idToDelete; });
              renderProductCategoryList();
              renderProductsPage();
              showToast('تم حذف المنتج', { icon: 'trash-2', danger: true });
            });
          }
        });
        return;
      }

      var toggleBtn = e.target.closest && e.target.closest('[data-action="toggle-product-item-availability"]');
      if (toggleBtn) {
        var idToToggle = toggleBtn.getAttribute('data-id');
        var currentItem = findProductItemById(idToToggle);
        if (!currentItem) return;
        if (!lock()) return;

        call('PATCH', '/store-products/' + encodeURIComponent(idToToggle), { is_available: currentItem.available === false }).then(function (res) {
          unlock();
          if (!res.ok) { handleFailure(res, null, ITEM_NAME_MAX); return; }
          var updated = normalizeItem(res.data);
          if (updated) upsertItem(updated);
          renderProductsPage();
          var nowAvailable = updated ? updated.available : currentItem.available === false;
          showToast(nowAvailable ? 'المنتج صار متاح' : 'المنتج صار غير متاح', {
            icon: nowAvailable ? 'eye' : 'eye-off',
            danger: !nowAvailable
          });
        });
        return;
      }
    });
  }

  GM.registerPage('prices', {
    partials: [
      ['#product-category-slot', 'product-category-panel.html'],
      ['#product-item-edit-slot', 'product-item-edit-panel.html']
    ],
    init: function () {
      renderProductsPage();
      initProductCategoryPanel();
      initProductItemEditPanel();
      initProductItemActions();
      initProductSearch();
      loadAll();
    }
  });

})();