'use strict';

(function () {
  var root = document.getElementById('placePage');
  if (!root) return;

  var api = window.GMPlaces;

  var headEl = document.getElementById('placeHead');
  var avatarEl = document.getElementById('placeAvatar');
  var nameEl = document.getElementById('placeName');
  var statusEl = document.getElementById('placeStatus');
  var statusTextEl = document.getElementById('placeStatusText');
  var whereEl = document.getElementById('placeWhere');
  var whereTextEl = document.getElementById('placeWhereText');
  var waBtn = document.getElementById('placeWa');
  var callBtn = document.getElementById('placeCall');
  var mapBtn = document.getElementById('placeMap');
  var skeletonEl = document.getElementById('placeSkeleton');
  var stateEl = document.getElementById('placeState');
  var stateTitleEl = document.getElementById('placeStateTitle');
  var stateSubEl = document.getElementById('placeStateSub');
  var retryBtn = document.getElementById('placeRetry');
  var menuSection = document.getElementById('menu');
  var toolbarEl = document.getElementById('placeToolbar');
  var searchEl = document.getElementById('placeSearch');
  var searchWrapEl = document.getElementById('placeSearchWrap');
  var gridEl = document.getElementById('placeMenuGrid');
  var emptyEl = document.getElementById('placeMenuEmpty');
  var emptyTitleEl = document.getElementById('placeMenuEmptyTitle');
  var emptySubEl = document.getElementById('placeMenuEmptySub');
  var servicesWrapEl = document.getElementById('placeServicesWrap');
  var servicesEl = document.getElementById('placeServices');
    var hoursWrapEl = document.getElementById('placeHoursWrap');
  var hoursEl = document.getElementById('placeHours');
  var adsSectionEl = document.getElementById('placeAdsSection');
  var adsEl = document.getElementById('placeAds');

  var FOOD_TYPES = ['restaurant', 'cafe', 'restaurant-cafe'];
  var BOOKING_TYPES = ['cafe', 'restaurant-cafe'];
  var WORKSPACE_TYPES = ['workspace'];
  var SLUG_RE = /^[a-z0-9-]{1,80}$/i;
  var SEARCH_DELAY_MS = 120;

  var ICONS = {
    utensils: '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
    store: '<path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/><path d="M17.774 10.31a1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.451 0 1.12 1.12 0 0 0-1.548 0 2.5 2.5 0 0 1-3.452 0 1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.77-3.248l2.889-4.184A2 2 0 0 1 7 2h10a2 2 0 0 1 1.653.873l2.895 4.192a2.5 2.5 0 0 1-3.774 3.244"/><path d="M4 10.95V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.05"/>',
    coffee: '<path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/>'
  };

  // أيقونات خدمات المطعم والكافيه (مفاتيحها = services في store-type-config.js لهذه الأنواع).
  var SERVICE_ICONS = {
    ac: '<path d="M18 17.5a2.5 2.5 0 1 1-4 2.03V12"/><path d="M6 12H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 8h12"/><path d="M6.6 15.572A2 2 0 1 0 10 17v-5"/>',
    family_section: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/>',
    outdoor_seating: '<path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3"/><path d="M3 16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v1.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V11a2 2 0 0 0-4 0z"/><path d="M5 18v2"/><path d="M19 18v2"/>',
    payment_methods: '<path d="M12 18H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5"/><path d="M18 12h.01"/><path d="M19 22v-6"/><path d="m22 19-3-3-3 3"/><path d="M6 12h.01"/><circle cx="12" cy="12" r="2"/>',
    'payment_methods-tow': '<path d="M12.5 19H4a2 2 0 01-2-2V7a2 2 0 012-2h16a2 2 0 012 2v4"/><path d="M2 10h20"/><path d="M6 14h2"/><path d="m16 17 2 2 4-4"/>',
    consultation: '<path d="M11 2v2"/><path d="M5 2v2"/><path d="M5 3H4a2 2 0 0 0-2 2v4a6 6 0 0 0 12 0V5a2 2 0 0 0-2-2h-1"/><path d="M8 15a6 6 0 0 0 12 0v-3"/><circle cx="20" cy="10" r="2"/>',
    lab_tests: '<path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2"/><path d="M8.5 2h7"/><path d="M7 16h10"/>',
    xray: '<path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="8" width="10" height="8" rx="1"/>',
    vaccinations: '<path d="m18 2 4 4"/><path d="m17 7 3-3"/><path d="M19 9 8.7 19.3c-1 1-2.5 1-3.4 0l-.6-.6c-1-1-1-2.5 0-3.4L15 5"/><path d="m9 11 4 4"/><path d="m5 19-3 3"/><path d="m14 4 6 6"/>',
    cash_payment: '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
    card_payment: '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>',
    parking: '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>'
  };

  var state = { place: null, menu: null, workspace: null, services: null, hours: null, ads: null, term: '', searchTimer: 0 };  var reduceMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  function t(key) {
    return typeof i18n !== 'undefined' && i18n.t ? i18n.t(key) : key;
  }

  function currentLang() {
    return document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'ar';
  }

  // أيقونة عامة لمفاتيح المتاجر التي ليس لها أيقونة مخصصة (علامة صح).
  var DEFAULT_SERVICE_ICON = '<path d="M20 6 9 17l-5-5"/>';

  function serviceIcon(id) {
    var svg = icon('utensils', 18);
    svg.innerHTML = SERVICE_ICONS[id] || DEFAULT_SERVICE_ICON;
    return svg;
  }

  function renderServices() {
    var list = state.services || [];
    servicesEl.textContent = '';
    servicesWrapEl.hidden = list.length === 0;

    list.forEach(function (svc) {
      var card = el('div', 'ws-svc');
      var iconBox = el('span', 'ws-svc__icon');
      iconBox.appendChild(serviceIcon(svc.id));
      card.appendChild(iconBox);

      var text = el('div', 'ws-svc__text');
      text.appendChild(el('span', 'ws-svc__name', t('place.svc.' + svc.id)));
      if (svc.details) text.appendChild(el('span', 'ws-svc__details', svc.details));
      card.appendChild(text);
      servicesEl.appendChild(card);
    });
  }

  function loadServices(slug) {
    state.services = null;
    servicesWrapEl.hidden = true;
    // المطاعم والكافيهات: /services. المتاجر: /store-amenities (عيادة فقط، وغيرها 404 فيبقى القسم مخفياً).
    var loader = null;
    if (isFood(state.place) && typeof api.getServices === 'function') loader = api.getServices;
    else if (isStore(state.place) && typeof api.getStoreAmenities === 'function') loader = api.getStoreAmenities;
    if (!loader) return;
    // الخدمات قسم إضافي: فشل تحميله لا يمنع عرض المنيو.
    loader(slug).then(function (list) {
      if (!state.place || state.place.slug !== slug) return;
      state.services = list;
      renderServices();
    }).catch(function () {});
  }

    // دوام العيادة: 404 = المحل ليس عيادة فيبقى القسم مخفياً. قسم إضافي: فشله لا يمنع عرض الصفحة.
  function renderHours() {
    var hours = state.hours;
    hoursEl.textContent = '';
    hoursWrapEl.hidden = !hours;
    if (!hours) return;

    hours.days.forEach(function (day) {
      var row = el('div', 'place-hours__row' + (day.open ? '' : ' is-closed'));
      row.appendChild(el('span', 'place-hours__day', t('place.day.' + day.key)));
      if (day.open) row.appendChild(el('bdi', 'place-hours__time', day.from + ' – ' + day.to));
      else row.appendChild(el('span', 'place-hours__time', t('place.hours.closed')));
      hoursEl.appendChild(row);
    });

    if (hours.slot) {
      hoursEl.appendChild(el('p', 'place-hours__slot', t('place.hours.slot').replace('{n}', String(hours.slot))));
    }
  }

  function loadHours(slug) {
    state.hours = null;
    hoursWrapEl.hidden = true;
    if (!isStore(state.place) || typeof api.getClinicHours !== 'function') return;
    api.getClinicHours(slug).then(function (hours) {
      if (!state.place || state.place.slug !== slug) return;
      state.hours = hours;
      renderHours();
    }).catch(function () {});
  }

  // إعلانات المحل (فعالية/ورشة/وظيفة/عرض): تظهر لكل الأنواع، و404 = النوع لا يدعمها فيبقى القسم مخفياً.
  function renderAds() {
    var list = state.ads || [];
    adsEl.textContent = '';
    show(adsSectionEl, list.length > 0);

    list.forEach(function (ad) {
      var card = el('article', 'place-ad');
      card.appendChild(el('span', 'place-ad__badge', t('place.ad.type.' + ad.type)));
      card.appendChild(el('h3', 'place-ad__title', ad.title));
      if (ad.details) card.appendChild(el('p', 'place-ad__details', ad.details));

      if (ad.type === 'offer' && ad.priceAfter !== null) {
        var prices = el('div', 'place-ad__prices');
        if (ad.priceBefore !== null) prices.appendChild(el('span', 'place-ad__price-old', formatPrice(ad.priceBefore) + ' ₪'));
        prices.appendChild(el('span', 'place-ad__price-new', formatPrice(ad.priceAfter) + ' ₪'));
        card.appendChild(prices);
      }

      if (ad.date) {
        var meta = el('div', 'place-ad__meta', t(ad.type === 'offer' ? 'place.ad.until' : 'place.ad.date') + ': ');
        var when = el('bdi', null, ad.date);
        meta.appendChild(when);
        card.appendChild(meta);
      }

      if (ad.link) {
        var link = el('a', 'place-ad__link', t(ad.type === 'job' ? 'place.ad.apply' : 'place.ad.link'));
        link.href = ad.link;
        link.target = '_blank';
        link.rel = 'noopener noreferrer nofollow';
        card.appendChild(link);
      }

      adsEl.appendChild(card);
    });
  }

  function loadAds(slug) {
    state.ads = null;
    show(adsSectionEl, false);
    if (typeof api.getAds !== 'function') return;
    // الإعلانات قسم إضافي: فشل تحميله لا يمنع عرض باقي الصفحة.
    api.getAds(slug).then(function (list) {
      if (!state.place || state.place.slug !== slug) return;
      state.ads = list;
      renderAds();
    }).catch(function () {});
  }

  function icon(name, size) {
    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'places-icon');
    svg.setAttribute('width', String(size || 18));
    svg.setAttribute('height', String(size || 18));
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    svg.innerHTML = ICONS[name] || ICONS.utensils;
    return svg;
  }

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  function isFood(place) {
    return !!place && FOOD_TYPES.indexOf(place.type) !== -1;
  }

  function isWorkspace(place) {
    return !!place && WORKSPACE_TYPES.indexOf(place.type) !== -1;
  }

  // Any place that is not a restaurant, cafe, restaurant + cafe or workspace is a store.
  function isStore(place) {
    return !!place && !isFood(place) && !isWorkspace(place);
  }

  function hasBooking(place) {
    return !!place && BOOKING_TYPES.indexOf(place.type) !== -1;
  }

  function itemIconName() {
    if (isStore(state.place)) return 'store';
    return state.place && state.place.type === 'cafe' ? 'coffee' : 'utensils';
  }

  function placeName(place) {
    var ar = place.name_ar;
    var en = place.name_en;
    return currentLang() === 'ar' ? ar || en : en || ar;
  }

  function formatPrice(value) {
    return Number(value).toFixed(2);
  }

  function normalizeText(value) {
    return String(value || '').toLowerCase().replace(/[ً-ٰٟ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').trim();
  }

  function slugFromUrl() {
    try {
      var id = new URLSearchParams(window.location.search).get('id');
      return id && SLUG_RE.test(id) ? id : '';
    } catch (err) {
      return '';
    }
  }

  function show(node, on) {
    if (node) node.hidden = !on;
  }

  function setLoading(on) {
    if (on) root.setAttribute('aria-busy', 'true');
    else root.removeAttribute('aria-busy');
    show(skeletonEl, on);
  }

  function showState(titleKey, subKey, canRetry) {
    stateTitleEl.textContent = t(titleKey);
    stateSubEl.textContent = t(subKey);
    show(retryBtn, !!canRetry);
    show(stateEl, true);
    stateEl.dataset.titleKey = titleKey;
    stateEl.dataset.subKey = subKey;
  }

  function hideAll() {
    show(headEl, false);
    show(stateEl, false);
    show(menuSection, false);
    show(adsSectionEl, false);
      show(hoursWrapEl, false);
    state.ads = null;
        state.hours = null;
    if (window.GMWorkspace) window.GMWorkspace.hide();
  }

  function renderHead() {
    var place = state.place;
    if (!place) return;
    var name = placeName(place);
    nameEl.textContent = name;
    document.title = name + ' | ' + t('place.siteName');

    avatarEl.textContent = '';
    if (place.image_url) {
      var img = document.createElement('img');
      img.src = place.image_url;
      img.alt = '';
      img.width = 96;
      img.height = 96;
      img.decoding = 'async';
      img.addEventListener('error', function () {
        avatarEl.textContent = '';
        avatarEl.appendChild(icon(itemIconName(), 40));
      });
      avatarEl.appendChild(img);
    } else {
      avatarEl.appendChild(icon(itemIconName(), 40));
    }

    statusEl.classList.toggle('is-open', place.is_open);
    statusEl.classList.toggle('is-closed', !place.is_open);
    statusTextEl.textContent = t(place.is_open ? 'place.openNow' : 'stores.closed');

    var parts = [];
    if (place.region) parts.push(t(place.region));
    var address = currentLang() === 'ar' ? place.address_ar : place.address_en;
    if (address) parts.push(address);
    whereTextEl.textContent = parts.join(' · ');
    show(whereEl, parts.length > 0);

    if (place.whatsapp) {
      waBtn.href = 'https://wa.me/' + place.whatsapp;
      show(waBtn, true);
    } else {
      show(waBtn, false);
    }
    if (place.phone) {
      callBtn.href = 'tel:+' + place.phone;
      show(callBtn, true);
    } else {
      show(callBtn, false);
    }
    if (mapBtn && place.lat !== null && place.lng !== null) {
      mapBtn.href = 'https://www.google.com/maps?q=' + place.lat + ',' + place.lng;
      show(mapBtn, true);
    } else if (mapBtn) {
      show(mapBtn, false);
    }
    show(headEl, true);
    if (window.GMBooking) window.GMBooking.setPlace(slugFromUrl(), hasBooking(place), place.booking_available !== false);
  }

  function groupMenu() {
    var menu = state.menu;
    var tokens = normalizeText(state.term).split(/\s+/).filter(Boolean);
    var groups = menu.categories.map(function (cat) {
      return { id: cat.id, name: cat.name, items: [] };
    });
    var byId = {};
    groups.forEach(function (g) { byId[g.id] = g; });
    var other = { id: '_other', name: t('place.otherItems'), items: [] };

    menu.items.forEach(function (item) {
      var group = item.categoryId && byId[item.categoryId] ? byId[item.categoryId] : other;
      if (tokens.length) {
        var haystack = normalizeText(item.name + ' ' + group.name);
        for (var i = 0; i < tokens.length; i++) {
          if (haystack.indexOf(tokens[i]) === -1) return;
        }
      }
      group.items.push(item);
    });
    groups.push(other);
    return groups.filter(function (g) { return g.items.length > 0; });
  }

  function itemImageSources(item) {
    // صورة الوجبة فقط. لا نرجع لصورة المكان حتى لا تظهر صورة غير صورة الوجبة.
    return item.image ? [item.image] : [];
  }

  function fillThumb(thumb, sources) {
    var src = sources.shift();
    thumb.textContent = '';
    if (!src) {
      if (thumb.parentNode) thumb.parentNode.removeChild(thumb);
      return;
    }
    var img = document.createElement('img');
    img.alt = '';
    img.width = 64;
    img.height = 64;
    img.loading = 'lazy';
    img.decoding = 'async';
    img.addEventListener('error', function () { fillThumb(thumb, sources); });
    img.src = src;
    thumb.appendChild(img);
  }

  function itemMetaText(item) {
    var parts = [];
    if (item.details) parts.push(item.details);
    (item.attributes || []).forEach(function (attr) {
      parts.push(t('place.attr.' + attr.key) + ': ' + attr.value);
    });
    if (item.priceFrom) parts.push(t('place.priceFrom'));
    if (item.duration) parts.push(t('place.duration') + ': ' + item.duration);
    return parts.join(' · ');
  }

  function buildItem(item) {
    var row = el('li', 'place-item' + (item.available ? '' : ' is-unavailable'));
    var imageSources = itemImageSources(item);
    if (imageSources.length) {
      var thumb = el('span', 'place-item__thumb');
      row.appendChild(thumb);
      fillThumb(thumb, imageSources);
    }

    var info = el('span', 'place-item__info');
    info.appendChild(el('span', 'place-item__name', item.name));
    if (!item.available) info.appendChild(el('span', 'place-item__badge', t('place.unavailable')));
    var meta = itemMetaText(item);
    if (meta) info.appendChild(el('span', 'place-item__meta', meta));
    row.appendChild(info);

    if (item.discount) row.appendChild(el('span', 'place-item__discount', t('place.hasDiscount')));

    if (item.price !== null) {
      var price = el('span', 'place-item__price');
      price.setAttribute('dir', 'ltr');
      price.appendChild(document.createTextNode(formatPrice(item.price) + ' '));
      price.appendChild(el('span', 'place-item__cur', '₪'));
      row.appendChild(price);
    }
    return row;
  }

  function applyMenuLabels() {
    var store = isStore(state.place);
    var searchKey = store ? 'place.searchProducts' : 'place.searchMenu';
    var titleEl = document.getElementById('placeMenuTitle');
    searchEl.setAttribute('data-i18n-placeholder', searchKey);
    searchEl.placeholder = t(searchKey);
    searchEl.setAttribute('aria-label', t(searchKey));
    gridEl.classList.toggle('place-menu__grid--store', store);
    if (titleEl) {
      var titleKey = store ? ((state.menu && state.menu.titleKey) || 'places.products') : 'places.menu';
      titleEl.setAttribute('data-i18n', titleKey);
      titleEl.textContent = t(titleKey);
    }
  }

  function renderMenu() {
    if (!state.menu) return;
    applyMenuLabels();
    var hasAny = state.menu.items.length > 0;
    var groups = hasAny ? groupMenu() : [];

    gridEl.textContent = '';
    show(toolbarEl, hasAny || isFood(state.place));
    show(searchWrapEl, hasAny);

    if (!hasAny) {
      emptyTitleEl.textContent = t(isStore(state.place) ? 'place.noProducts' : 'place.noMenu');
      emptySubEl.textContent = t(isStore(state.place) ? 'place.noProductsSub' : 'place.noMenuSub');
      show(emptyEl, true);
      show(gridEl, false);
      return;
    }

    if (!groups.length) {
      emptyTitleEl.textContent = t('place.noResults');
      emptySubEl.textContent = t('place.noResultsSub');
      show(emptyEl, true);
      show(gridEl, false);
      return;
    }

    show(emptyEl, false);
    show(gridEl, true);

    groups.forEach(function (group) {
      var section = el('section', 'place-cat');
      section.id = 'place-cat-' + group.id;
      section.dataset.cat = group.id;
      section.appendChild(el('h2', 'place-cat__title', group.name));
      var list = el('ul', 'place-cat__list');
      group.items.forEach(function (item) { list.appendChild(buildItem(item)); });
      section.appendChild(list);
      gridEl.appendChild(section);
    });
  }

  function renderPlaceholderForType() {
    state.menu = { categories: [], items: [] };
    show(menuSection, true);
    show(toolbarEl, false);
    show(gridEl, false);
    emptyTitleEl.textContent = t('place.soonTitle');
    emptySubEl.textContent = t('place.soonSub');
    show(emptyEl, true);
  }

  // منتجات المتجر وخدماته معاً: كل قسم اختياري (404 = نوع المتجر لا يدعمه)، وأي خطأ آخر يظهر كخطأ تحميل.
  function loadStoreCatalog(slug) {
    function optional(promise) {
      return promise.catch(function (err) {
        if (err && err.code === 'not_found') return null;
        throw err;
      });
    }
    if (typeof api.getProducts !== 'function' || typeof api.getStoreServices !== 'function') {
      return Promise.reject({ code: 'invalid_response' });
    }
    return Promise.all([optional(api.getProducts(slug)), optional(api.getStoreServices(slug))]).then(function (parts) {
      var menu = { categories: [], items: [], titleKey: 'places.products' };
      parts.forEach(function (part) {
        if (!part) return;
        menu.categories = menu.categories.concat(part.categories);
        menu.items = menu.items.concat(part.items);
      });
      if (parts[0] && parts[1]) menu.titleKey = 'places.productsAndServices';
      else if (parts[1]) menu.titleKey = 'places.servicesTitle';
      return menu;
    });
  }

  function load() {
    var slug = slugFromUrl();
    hideAll();
    if (!slug) {
      setLoading(false);
      showState('place.notFound', 'place.notFoundSub', false);
      return;
    }
    if (!api || typeof api.getPlace !== 'function') {
      setLoading(false);
      showState('place.loadError', 'place.loadErrorSub', true);
      return;
    }

    setLoading(true);
    state.workspace = null;
    api.getPlace(slug).then(function (place) {
      state.place = place;
      if (isWorkspace(place) && window.GMWorkspace && typeof api.getWorkspace === 'function') {
        return api.getWorkspace(slug).then(function (ws) { return { kind: 'workspace', data: ws }; });
      }
      if (isFood(place) && !place.has_menu) return { kind: 'menu', data: { categories: [], items: [] } };
      // المتجر والعيادة لهم منتجات/خدمات وليس منيو: /menu للمطاعم والكافيهات فقط ويرجع 404 لغيرها.
      if (isStore(place)) return loadStoreCatalog(slug).then(function (menu) { return { kind: 'menu', data: menu }; });
      return api.getMenu(slug).then(function (menu) { return { kind: 'menu', data: menu }; });
    }).then(function (result) {
      setLoading(false);
      renderHead();
      loadAds(slug);
      if (result && result.kind === 'workspace') {
        state.workspace = result.data;
        window.GMWorkspace.show(slug, result.data);
      } else if (result) {
        state.menu = result.data;
        show(menuSection, true);
        renderMenu();
        loadServices(slug);
                loadHours(slug);
      } else {
        renderPlaceholderForType();
      }
    }).catch(function (err) {
      setLoading(false);
      hideAll();
      if (err && err.code === 'not_found') showState('place.notFound', 'place.notFoundSub', false);
      else showState('place.loadError', 'place.loadErrorSub', true);
    });
  }

  searchEl.addEventListener('input', function () {
    window.clearTimeout(state.searchTimer);
    state.searchTimer = window.setTimeout(function () {
      state.term = searchEl.value || '';
      renderMenu();
    }, SEARCH_DELAY_MS);
  });

  retryBtn.addEventListener('click', load);

  var lastLang = currentLang();
  new MutationObserver(function () {
    var lang = currentLang();
    if (lang === lastLang) return;
    lastLang = lang;
    if (state.place) renderHead();
    if (state.menu && (isFood(state.place) || isStore(state.place))) renderMenu();
    if (state.services) renderServices();
        if (state.hours) renderHours();
    if (state.ads) renderAds();
    if (state.workspace && window.GMWorkspace) window.GMWorkspace.refresh();
    if (!stateEl.hidden && stateEl.dataset.titleKey) {
      stateTitleEl.textContent = t(stateEl.dataset.titleKey);
      stateSubEl.textContent = t(stateEl.dataset.subKey);
    }
  }).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });

  if (document.readyState === 'complete') load();
  else document.addEventListener('DOMContentLoaded', load);
})();