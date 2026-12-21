'use strict';

const REGION_STORAGE_KEY = 'gmSelectedArea';

function getSavedRegion() {
  try {
    return localStorage.getItem(REGION_STORAGE_KEY);
  } catch (err) {
    return null;
  }
}

function cleanRegion(raw) {
  return typeof raw === 'string' && raw.trim() ? raw.trim() : null;
}

// المنطقة بتنخزن من الهيدر كما هي من جدول areas (area_name_en)، والباك بيطابقها مع area_slug أو area_name_en.
let userRegion = cleanRegion(window.GM_SELECTED_REGION) || cleanRegion(getSavedRegion());

let activeFilter = userRegion ? 'nearby' : 'all';
let activeCategory = 'all';

const GM_API = {
  hero: '/api/hero',
};

const PRICE_PAGE_SIZE_DESKTOP = 5;
const PRICE_PAGE_SIZE_MOBILE = 20;
const PRICE_MOBILE_QUERY = '(max-width: 767px)';
const PRICE_LOAD_TIMEOUT_MS = 15000;
const POINTS_LOAD_TIMEOUT_MS = 15000;
const HERO_LOAD_TIMEOUT_MS = 8000;
const MAX_ANIMATED_CARDS = 12;
const PRICE_TIME_REFRESH_MS = 60000;

const priceState = {
  items: [],
  nextCursor: null,
  hasMore: false,
  pageIndex: 0,
  total: null,
  totalPages: 1,
  loading: false,
  requestId: 0,
  fromCache: false,
  savedAt: null,
  view: 'loading',
  emptyKey: 'prices.empty',
  errorKey: 'prices.errorTitle',
};

const pendingVotes = new Set();
let voteEpoch = 0;

function tr(key, fallback) {
  if (typeof i18n !== 'undefined' && typeof i18n.t === 'function') {
    const value = i18n.t(key);
    if (value && value !== key) return value;
  }
  return fallback || key;
}

function withTimeout(promise, ms) {
  let timer = null;

  const timeout = new Promise((_, reject) => {
    timer = setTimeout(() => {
      const err = new Error('Request timed out');
      err.code = 'timeout';
      reject(err);
    }, ms);
  });

  return Promise.race([promise, timeout]).finally(() => clearTimeout(timer));
}

function priceEl(id) {
  return document.getElementById(id);
}

function priceLocale() {
  return getCurrentLang() === 'ar' ? 'ar-EG' : 'en-GB';
}

function announcePrice(message) {
  const sr = priceEl('priceSr');
  if (!sr) return;
  sr.textContent = '';
  setTimeout(() => { sr.textContent = message; }, 50);
}

function getPriceQuery() {
  const region = activeFilter === 'nearby' ? userRegion : null;
  const category = activeCategory === 'all' ? null : GMPrices.normalizeCategory(activeCategory);
  return { region, category };
}

function getPriceLimit() {
  const isMobile = typeof window.matchMedia === 'function' && window.matchMedia(PRICE_MOBILE_QUERY).matches;
  return isMobile ? PRICE_PAGE_SIZE_MOBILE : PRICE_PAGE_SIZE_DESKTOP;
}

function priceQueryKey(query) {
  return `${query.region || 'all'}|${query.category || 'all'}|${getPriceLimit()}`;
}

function formatRelativeTime(date) {
  const diffSec = Math.min(0, Math.round((date.getTime() - Date.now()) / 1000));
  const abs = Math.abs(diffSec);
  const rtf = new Intl.RelativeTimeFormat(priceLocale(), { numeric: 'auto' });

  if (abs < 45) return rtf.format(0, 'second');
  if (abs < 3600) return rtf.format(Math.round(diffSec / 60), 'minute');
  if (abs < 86400) return rtf.format(Math.round(diffSec / 3600), 'hour');
  if (abs < 2592000) return rtf.format(Math.round(diffSec / 86400), 'day');

  return date.toLocaleDateString(priceLocale(), { day: 'numeric', month: 'long', year: 'numeric' });
}

function formatPriceValue(value) {
  return String(+Number(value).toFixed(2));
}

function pickByLang(ar, en) {
  return getCurrentLang() === 'ar' ? (ar || en || '') : (en || ar || '');
}

function formatProductSize(item) {
  if (!item.quantity) return '';

  // اسم الوحدة من جدول units حسب لغة الصفحة؛ الاختصار المترجم بيُستخدم بس كاحتياط.
  const unitName = pickByLang(item.unit_name_ar, item.unit_name_en)
    || (item.unit ? tr(`prices.unitShort.${item.unit}`, '') : '');
  if (!unitName) return '';

  return `${+item.quantity.toFixed(2)} ${unitName}`;
}

function setVoteButtonLabel(button, key, fallback, count) {
  const label = tr(key, fallback);
  button.setAttribute('aria-label', count > 0 ? `${label} (${count})` : label);
  button.title = label;
}

function setVoteCount(el, count) {
  if (!el) return;
  el.textContent = String(count);
  el.hidden = !(count > 0);
}

function applyCardVote(card, item) {
  const confirmBtn = card.querySelector('[data-role="confirm-btn"]');
  const flagBtn = card.querySelector('[data-role="flag-btn"]');
  if (!confirmBtn || !flagBtn) return;

  confirmBtn.classList.toggle('is-confirmed', item.my_vote === 'confirm');
  flagBtn.classList.toggle('is-flagged', item.my_vote === 'report');
  confirmBtn.setAttribute('aria-pressed', String(item.my_vote === 'confirm'));
  flagBtn.setAttribute('aria-pressed', String(item.my_vote === 'report'));

  card.dataset.vote = item.my_vote || '';
  card.dataset.confirmCount = String(item.confirm_count);
  card.dataset.reportCount = String(item.report_count);

  setVoteButtonLabel(confirmBtn, 'prices.confirmLabel', 'Confirm price', item.confirm_count);
  setVoteButtonLabel(flagBtn, 'prices.reportLabel', 'Report price', item.report_count);
  setVoteCount(card.querySelector('[data-role="confirm-count"]'), item.confirm_count);
  setVoteCount(card.querySelector('[data-role="flag-count"]'), item.report_count);

  const mine = item.is_mine === true;
  card.dataset.mine = mine ? '1' : '';

  if (mine) {
    const ownLabel = tr('prices.ownPrice', 'You cannot vote on your own price.');
    [confirmBtn, flagBtn].forEach(button => {
      button.title = ownLabel;
      button.setAttribute('aria-label', ownLabel);
    });
  }
}

function fillPriceCard(card, item) {
  const lang = getCurrentLang();
  const name = lang === 'ar'
    ? (item.product_name_ar || item.product_name_en)
    : (item.product_name_en || item.product_name_ar);

  card.querySelector('[data-role="name-text"]').textContent = name;

  const sizeEl = card.querySelector('[data-role="size"]');
  const size = formatProductSize(item);
  sizeEl.textContent = size;
  sizeEl.hidden = !size;

  const regionName = pickByLang(item.region_name_ar, item.region_name_en);
  card.querySelector('[data-role="store"]').textContent = [regionName, item.store_name].filter(Boolean).join(' - ');

  const timeEl = card.querySelector('[data-role="time"]');
  if (item.created_at) {
    const date = new Date(item.created_at);
    timeEl.dateTime = date.toISOString();
    timeEl.title = date.toLocaleString(priceLocale());
    timeEl.textContent = formatRelativeTime(date);
  } else {
    timeEl.removeAttribute('datetime');
    timeEl.textContent = '';
  }

  card.querySelector('[data-role="price"]').textContent = formatPriceValue(item.price);
  applyCardVote(card, item);
}

function createPriceCard(item) {
  const template = priceEl('priceCardTemplate');
  if (!template) return null;

  const card = template.content.firstElementChild.cloneNode(true);
  card.id = `price-${item.price_id}`;
  card.dataset.priceId = item.price_id;
  if (item.product_id !== null && item.product_id !== undefined) card.dataset.productId = String(item.product_id);
  card.dataset.region = item.region || '';
  card.dataset.category = item.category || '';
  card.querySelector('[data-role="confirm-btn"]').dataset.id = item.price_id;
  card.querySelector('[data-role="flag-btn"]').dataset.id = item.price_id;

  fillPriceCard(card, item);
  return card;
}

function syncVoteButtons() {
  const offline = navigator.onLine === false;

  document.querySelectorAll('#priceList [data-role="card"]').forEach(card => {
    const pending = pendingVotes.has(card.dataset.priceId);
    card.setAttribute('aria-busy', String(pending));
    card.querySelectorAll('[data-role="confirm-btn"], [data-role="flag-btn"]').forEach(button => {
      button.disabled = offline || pending || card.dataset.mine === '1';
    });
  });
}

function formatSavedTime(timestamp) {
  return timestamp ? formatRelativeTime(new Date(timestamp)) : '';
}

function createPageItem({ pageIndex, label, ariaLabel, active = false, disabled = false }) {
  const item = document.createElement('li');
  item.className = 'page-item' + (active ? ' active' : '') + (disabled ? ' disabled' : '');

  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'page-link';
  button.dataset.pageIndex = String(pageIndex);
  button.setAttribute('aria-label', ariaLabel);
  button.disabled = disabled || priceState.loading;

  if (active) item.setAttribute('aria-current', 'page');

  button.textContent = label;

  item.appendChild(button);
  return item;
}

function getPricePageList(current, total) {
  if (total <= 7) return Array.from({ length: total }, (_, i) => i);

  const set = new Set([0, total - 1, current - 1, current, current + 1]);
  if (current <= 2) [1, 2, 3].forEach(i => set.add(i));
  if (current >= total - 3) [total - 2, total - 3, total - 4].forEach(i => set.add(i));

  const pages = [...set].filter(i => i >= 0 && i < total).sort((a, b) => a - b);
  const out = [];

  pages.forEach((page, i) => {
    if (i > 0) {
      const gap = page - pages[i - 1];
      if (gap === 2) out.push(page - 1);
      else if (gap > 2) out.push('gap');
    }
    out.push(page);
  });

  return out;
}

function createPageGap() {
  const item = document.createElement('li');
  item.className = 'page-item disabled';
  item.setAttribute('aria-hidden', 'true');

  const gap = document.createElement('span');
  gap.className = 'page-link';
  gap.textContent = '\u2026';

  item.appendChild(gap);
  return item;
}

function renderPricePagination() {
  const list = priceEl('pricePaginationList');
  const nav = priceEl('pricePagination');
  if (!list || !nav) return;

  const current = priceState.pageIndex;
  const pageLabel = n => tr('prices.pageLabel', 'Page {page}').replace('{page}', String(n));

  nav.setAttribute('aria-label', tr('prices.pagination', 'Prices pagination'));
  list.replaceChildren();

  list.appendChild(createPageItem({
    pageIndex: current - 1,
    label: tr('prices.prev', 'Previous'),
    ariaLabel: tr('prices.prevPage', 'Previous page'),
    disabled: current <= 0,
  }));

  getPricePageList(current, priceState.totalPages).forEach(entry => {
    if (entry === 'gap') {
      list.appendChild(createPageGap());
      return;
    }

    list.appendChild(createPageItem({
      pageIndex: entry,
      label: String(entry + 1),
      ariaLabel: pageLabel(entry + 1),
      active: entry === current,
    }));
  });

  list.appendChild(createPageItem({
    pageIndex: current + 1,
    label: tr('prices.next', 'Next'),
    ariaLabel: tr('prices.nextPage', 'Next page'),
    disabled: current + 1 >= priceState.totalPages,
  }));
}

function updatePriceControls() {
  const nav = priceEl('pricePagination');
  if (nav) {
    const canPaginate = priceState.view === 'list'
      && !priceState.fromCache
      && navigator.onLine !== false
      && priceState.totalPages > 1;

    nav.hidden = !canPaginate;
    nav.classList.toggle('is-loading', priceState.loading);
    if (canPaginate) renderPricePagination();
  }

  const priceListEl = priceEl('priceList');
  if (priceListEl) {
    priceListEl.classList.toggle('is-page-loading', priceState.loading && priceState.view === 'list');
  }

  const note = priceEl('priceOfflineNote');
  if (note) {
    const show = priceState.fromCache && priceState.view === 'list';
    note.hidden = !show;
    if (show) {
      note.textContent = tr('prices.offlineNote', 'You are offline. Showing the list saved {time}.')
        .replace('{time}', formatSavedTime(priceState.savedAt));
    }
  }

  syncVoteButtons();
}

function setPriceView(view) {
  priceState.view = view;

  const list = priceEl('priceList');
  const skeleton = priceEl('priceSkeleton');
  const error = priceEl('priceError');
  const empty = priceEl('priceEmptyState');

  if (skeleton) skeleton.hidden = view !== 'loading';
  if (list) {
    list.hidden = view !== 'list';
    list.setAttribute('aria-busy', String(view === 'loading'));
  }
  if (error) error.hidden = view !== 'error';
  if (empty) empty.hidden = view !== 'empty';

  updatePriceControls();
}

function emptyMessageKey(query) {
  if (activeFilter === 'nearby' && !userRegion) return 'prices.emptyNoRegion';
  if (query.region && query.category) return 'prices.emptyAreaCategory';
  if (query.category) return 'prices.emptyCategory';
  if (query.region) return 'prices.empty';
  return 'prices.emptyAll';
}

function showPriceEmpty(query) {
  priceState.emptyKey = emptyMessageKey(query);

  const empty = priceEl('priceEmptyState');
  if (empty) empty.textContent = tr(priceState.emptyKey, '');

  setPriceView('empty');
  announcePrice(tr(priceState.emptyKey, ''));
}

function showPriceError(key) {
  priceState.errorKey = key || 'prices.errorTitle';

  const text = priceEl('priceErrorText');
  if (text) text.textContent = tr(priceState.errorKey, '');

  setPriceView('error');
  announcePrice(tr(priceState.errorKey, ''));
}

function renderPriceItems(items, { append = false, animate = false } = {}) {
  const list = priceEl('priceList');
  if (!list) return;

  if (!append) list.replaceChildren();

  const fragment = document.createDocumentFragment();
  let animated = 0;

  items.forEach(item => {
    const card = createPriceCard(item);
    if (!card) return;

    if (animate && animated < MAX_ANIMATED_CARDS) {
      card.style.setProperty('--i', animated);
      card.classList.add('is-entering');
      card.addEventListener('animationend', () => card.classList.remove('is-entering'), { once: true });
      animated += 1;
    }

    fragment.appendChild(card);
  });

  list.appendChild(fragment);
  syncVoteButtons();
}

function persistPriceCache() {
  if (typeof GMPrices === 'undefined') return;
  if (priceState.pageIndex !== 0) return;
  GMPrices.writeCache(priceQueryKey(getPriceQuery()), priceState.items);
}

async function loadPrices() {
  const query = getPriceQuery();
  const requestId = ++priceState.requestId;

  priceState.items = [];
  priceState.nextCursor = null;
  priceState.hasMore = false;
  priceState.pageIndex = 0;
  priceState.total = null;
  priceState.totalPages = 1;
  priceState.fromCache = false;
  priceState.savedAt = null;
  priceState.loading = true;

  if (typeof GMPrices === 'undefined') {
    priceState.loading = false;
    showPriceError();
    return;
  }

  if (activeFilter === 'nearby' && !userRegion) {
    priceState.loading = false;
    showPriceEmpty(query);
    return;
  }

  setPriceView('loading');

  let page;

  try {
    page = await withTimeout(
      GMPrices.fetchPage({ region: query.region, category: query.category, page: 1, cursor: null, limit: getPriceLimit() }),
      PRICE_LOAD_TIMEOUT_MS
    );
  } catch (err) {
    if (requestId !== priceState.requestId) return;
    console.error('loadPrices failed:', err);
    priceState.loading = false;

    const cached = GMPrices.readCache(priceQueryKey(query));
    if (cached && cached.items.length) {
      priceState.items = cached.items;
      priceState.fromCache = true;
      priceState.savedAt = cached.savedAt;
      renderPriceItems(priceState.items, { animate: true });
      setPriceView('list');
      return;
    }

    showPriceError(navigator.onLine === false ? 'prices.offlineNoCache' : 'prices.errorTitle');
    return;
  }

  if (requestId !== priceState.requestId) return;

  priceState.loading = false;
  priceState.items = page.items;
  applyPriceMeta(page, 0);
  GMPrices.writeCache(priceQueryKey(query), page.items);

  if (!page.items.length) {
    showPriceEmpty(query);
    return;
  }

  renderPriceItems(page.items, { animate: true });
  setPriceView('list');
  hydrateMyVotes(page.items);
}

function scrollToPriceTop() {
  const anchor = document.querySelector('.filter-row');
  if (!anchor || typeof anchor.scrollIntoView !== 'function') return;

  const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  anchor.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
}

function applyPriceMeta(page, index) {
  priceState.pageIndex = index;
  priceState.nextCursor = page.nextCursor;

  if (Number.isFinite(page.total)) {
    priceState.total = page.total;
    priceState.totalPages = Math.max(1, Math.ceil(page.total / getPriceLimit()));
  } else {
    priceState.total = null;
    priceState.totalPages = page.hasMore ? Math.max(priceState.totalPages, index + 2) : index + 1;
  }

  priceState.hasMore = index + 1 < priceState.totalPages;
}

async function goToPricePage(index) {
  if (priceState.loading || priceState.fromCache) return;
  if (!Number.isInteger(index) || index < 0 || index >= priceState.totalPages) return;
  if (index === priceState.pageIndex) return;

  const query = getPriceQuery();
  const requestId = priceState.requestId;

  priceState.loading = true;
  updatePriceControls();

  try {
    const page = await withTimeout(
      GMPrices.fetchPage({
        region: query.region,
        category: query.category,
        page: index + 1,
        cursor: null,
        limit: getPriceLimit(),
      }),
      PRICE_LOAD_TIMEOUT_MS
    );

    if (requestId !== priceState.requestId) return;

    if (!page.items.length) {
      priceState.totalPages = Math.max(1, index);
      priceState.hasMore = priceState.pageIndex + 1 < priceState.totalPages;
      announcePrice(tr('prices.loadMoreFailed', 'Could not load more prices. Please try again.'));
      return;
    }

    priceState.items = page.items;
    applyPriceMeta(page, index);

    renderPriceItems(page.items, { animate: true });
    announcePrice(tr('prices.pageAnnounce', 'Showing page {page}').replace('{page}', String(index + 1)));
    scrollToPriceTop();
    hydrateMyVotes(page.items);
  } catch (err) {
    if (requestId === priceState.requestId) {
      console.error('goToPricePage failed:', err);
      announcePrice(tr('prices.loadMoreFailed', 'Could not load more prices. Please try again.'));
    }
  } finally {
    if (requestId === priceState.requestId) {
      priceState.loading = false;
      updatePriceControls();
    }
  }
}

function findPriceItem(priceId) {
  return priceState.items.find(item => item.price_id === String(priceId)) || null;
}

function refreshCardVote(item) {
  const card = priceEl(`price-${item.price_id}`);
  if (card) applyCardVote(card, item);
  syncVoteButtons();
}

async function hydrateMyVotes(items) {
  if (typeof GMPrices === 'undefined' || typeof gmIsLoggedIn !== 'function' || !gmIsLoggedIn()) return;

  const ids = items.map(item => item.price_id);
  if (!ids.length) return;

  const requestId = priceState.requestId;
  const pageIndex = priceState.pageIndex;
  const epoch = voteEpoch;
  let state;

  try {
    state = await GMPrices.fetchMyState(ids);
  } catch (err) {
    console.error('hydrateMyVotes failed:', err);
    return;
  }

  if (requestId !== priceState.requestId || pageIndex !== priceState.pageIndex) return;
  if (!gmIsLoggedIn()) return;

  const own = new Set(state.own);

  priceState.items.forEach(item => {
    if (!ids.includes(item.price_id) || pendingVotes.has(item.price_id)) return;
    item.is_mine = own.has(item.price_id);
    if (epoch === voteEpoch) item.my_vote = state.votes[item.price_id] || null;
    refreshCardVote(item);
  });
}

function clearMyVotes() {
  priceState.items.forEach(item => {
    item.my_vote = null;
    item.is_mine = false;
    refreshCardVote(item);
  });
}

function applyVoteLocally(item, next) {
  if (item.my_vote === 'confirm') item.confirm_count = Math.max(0, item.confirm_count - 1);
  if (item.my_vote === 'report') item.report_count = Math.max(0, item.report_count - 1);
  if (next === 'confirm') item.confirm_count += 1;
  if (next === 'report') item.report_count += 1;
  item.my_vote = next;
}

function removePriceItem(priceId) {
  priceState.items = priceState.items.filter(item => item.price_id !== String(priceId));

  const card = priceEl(`price-${priceId}`);
  if (card) card.remove();

  if (priceState.total !== null) {
    priceState.total = Math.max(0, priceState.total - 1);
    priceState.totalPages = Math.max(1, Math.ceil(priceState.total / getPriceLimit()));
    priceState.hasMore = priceState.pageIndex + 1 < priceState.totalPages;
  }

  if (!priceState.items.length) {
    if (priceState.pageIndex > 0) goToPricePage(priceState.pageIndex - 1);
    else if (priceState.hasMore) loadPrices();
    else showPriceEmpty(getPriceQuery());
    return;
  }

  updatePriceControls();
  persistPriceCache();
}

async function submitPriceVote(priceId, kind) {
  const item = findPriceItem(priceId);
  if (!item || pendingVotes.has(item.price_id)) return;

  const previous = {
    my_vote: item.my_vote,
    confirm_count: item.confirm_count,
    report_count: item.report_count,
  };
  const next = item.my_vote === kind ? null : kind;

  voteEpoch += 1;
  applyVoteLocally(item, next);
  pendingVotes.add(item.price_id);
  refreshCardVote(item);

  let result;

  try {
    result = await GMPrices.vote(item.price_id, next);
  } catch (err) {
    console.error('vote failed:', err);
    Object.assign(item, previous);
    pendingVotes.delete(item.price_id);

    if (err && err.status === 403) {
      item.is_mine = true;
      refreshCardVote(item);
      syncVoteButtons();
      announcePrice(tr('prices.ownPrice', 'You cannot vote on your own price.'));
      return;
    }

    refreshCardVote(item);
    announcePrice(tr('prices.voteFailed', 'Could not save your vote. Please try again.'));
    return;
  }

  pendingVotes.delete(item.price_id);
  if (result.points_awarded > 0) document.dispatchEvent(new CustomEvent('gmPointsChanged'));

  if (result.removed) {
    removePriceItem(item.price_id);
    announcePrice(tr('prices.removed', 'This price was removed after being reported.'));
    return;
  }

  item.my_vote = result.my_vote;
  item.confirm_count = result.confirm_count;
  item.report_count = result.report_count;
  refreshCardVote(item);
  persistPriceCache();
}

function requirePriceAuth(action) {
  if (typeof gmIsLoggedIn === 'function' && gmIsLoggedIn()) {
    action();
    return;
  }

  if (typeof gmRequireAuthThenRun === 'function' && document.getElementById('authOverlay')) {
    gmRequireAuthThenRun(action);
  }
}

function handlePriceVote(priceId, kind) {
  const target = findPriceItem(priceId);

  if (target && target.is_mine) {
    announcePrice(tr('prices.ownPrice', 'You cannot vote on your own price.'));
    return;
  }

  if (navigator.onLine === false) {
    announcePrice(tr('prices.offlineVote', 'Voting needs an internet connection.'));
    return;
  }

  requirePriceAuth(() => submitPriceVote(priceId, kind));
}

function rerenderPriceList() {
  if (priceState.view === 'list') {
    renderPriceItems(priceState.items);
  } else if (priceState.view === 'empty') {
    const empty = priceEl('priceEmptyState');
    if (empty) empty.textContent = tr(priceState.emptyKey, '');
  } else if (priceState.view === 'error') {
    const text = priceEl('priceErrorText');
    if (text) text.textContent = tr(priceState.errorKey, '');
  }

  updatePriceControls();
}

function refreshPriceTimes() {
  document.querySelectorAll('#priceList time[data-role="time"][datetime]').forEach(el => {
    const date = new Date(el.getAttribute('datetime'));
    if (!isNaN(date.getTime())) el.textContent = formatRelativeTime(date);
  });
}

function setCategory(next) {
  if (next === activeCategory) return;
  activeCategory = next;
  loadPrices();
}

function initPriceListEvents() {
  const list = priceEl('priceList');
  if (!list) return;

  if (typeof window.matchMedia === 'function') {
    const mobileQuery = window.matchMedia(PRICE_MOBILE_QUERY);
    const onBreakpointChange = () => loadPrices();
    if (typeof mobileQuery.addEventListener === 'function') mobileQuery.addEventListener('change', onBreakpointChange);
    else if (typeof mobileQuery.addListener === 'function') mobileQuery.addListener(onBreakpointChange);
  }

  list.addEventListener('click', e => {
    const confirmBtn = e.target.closest('[data-role="confirm-btn"]');
    const flagBtn = e.target.closest('[data-role="flag-btn"]');
    const button = confirmBtn || flagBtn;
    if (!button || button.disabled) return;

    const priceId = button.dataset.id;
    if (!priceId) return;

    handlePriceVote(priceId, confirmBtn ? 'confirm' : 'report');
  });

  const pagination = priceEl('pricePaginationList');
  if (pagination) {
    pagination.addEventListener('click', e => {
      const button = e.target.closest('.page-link');
      if (!button || button.disabled) return;
      goToPricePage(Number(button.dataset.pageIndex));
    });
  }

  const retryBtn = priceEl('priceRetryBtn');
  if (retryBtn) retryBtn.addEventListener('click', loadPrices);

  document.addEventListener('gmUserLoggedIn', () => hydrateMyVotes(priceState.items));
  document.addEventListener('gmUserLoggedOut', clearMyVotes);

  const track = priceEl('catTrack');
  if (track) {
    track.addEventListener('click', e => {
      const pill = e.target.closest('.cat-pill');
      if (pill) setCategory(pill.dataset.category || 'all');
    });
  }

  window.addEventListener('offline', updatePriceControls);
  window.addEventListener('online', () => {
    updatePriceControls();
    if (priceState.fromCache || priceState.view === 'error') loadPrices();
  });

  let lastLang = getCurrentLang();
  new MutationObserver(() => {
    const lang = getCurrentLang();
    if (lang === lastLang) return;
    lastLang = lang;
    rerenderPriceList();
  }).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });

  document.addEventListener('gmRegionChanged', () => {
    const saved = cleanRegion(getSavedRegion());
    if (!saved || saved === userRegion) return;

    userRegion = saved;
    updateRegionFilterLabel();
    if (activeFilter === 'nearby') loadPrices();
  });

  setInterval(refreshPriceTimes, PRICE_TIME_REFRESH_MS);
}

function setFilter(next, force = false) {
  const changed = next !== activeFilter;
  activeFilter = next;
  syncFilterButtons();
  moveFilterPill();
  if (changed || force) loadPrices();
}

function syncFilterButtons() {
  document.querySelectorAll('.filter-btn').forEach(b => {
    const on = (b.dataset.filter || 'all') === activeFilter;
    b.classList.toggle('is-active', on);
    if (on) b.setAttribute('aria-current', 'true');
    else b.removeAttribute('aria-current');
  });
}

function moveFilterPill() {
  const active = document.querySelector('.filter-btn.is-active');
  if (!active) return;

  const group = active.parentElement;
  group.classList.add('gm-pill-group');
  group.style.setProperty('--pill-x', `${active.offsetLeft}px`);
  group.style.setProperty('--pill-y', `${active.offsetTop}px`);
  group.style.setProperty('--pill-w', `${active.offsetWidth}px`);
  group.style.setProperty('--pill-h', `${active.offsetHeight}px`);

  if (!group.classList.contains('has-pill')) {
    group.classList.add('has-pill');

    requestAnimationFrame(() => requestAnimationFrame(() => group.classList.add('is-ready')));
  }
}

function initFilterButtons() {
  document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', () => setFilter(btn.dataset.filter || 'all'));
  });

  syncFilterButtons();
  moveFilterPill();

  window.addEventListener('load', moveFilterPill, { passive: true });
  window.addEventListener('resize', moveFilterPill, { passive: true });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(moveFilterPill);

  new MutationObserver(() => requestAnimationFrame(moveFilterPill))
    .observe(document.documentElement, { attributes: true, attributeFilter: ['lang', 'dir'] });
}

function findAreaItem(areaKey) {
  if (!areaKey) return null;
  return Array.from(document.querySelectorAll('.dropdown-menu .dropdown-item[data-area]'))
    .find(item => item.dataset.area === areaKey) || null;
}

// زر الفلتر بيعرض اسم المنطقة المختارة (من جدول areas) بدل "منطقتي"، وبيتبدل مع لغة الصفحة.
function updateRegionFilterLabel() {
  const label = document.getElementById('myAreaLabel');
  if (!label) return;

  const item = findAreaItem(userRegion);
  const lang = getCurrentLang();
  const name = item
    ? (item.getAttribute(`data-name-${lang}`) || item.getAttribute('data-name-ar') || item.textContent.trim())
    : '';

  if (name) {
    label.removeAttribute('data-i18n');
    label.textContent = name;
  } else {
    label.setAttribute('data-i18n', 'prices.filterMyArea');
    label.textContent = tr('prices.filterMyArea', 'My Area');
  }

  moveFilterPill();
}

function initRegionFilterLabel() {
  updateRegionFilterLabel();
  document.addEventListener('languageChanged', updateRegionFilterLabel);

  new MutationObserver(updateRegionFilterLabel)
    .observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
}

function initCategoryCarousel() {
  const track = document.getElementById('catTrack');
  const btnPrev = document.getElementById('catPrev');
  const btnNext = document.getElementById('catNext');
  if (!track || !btnPrev || !btnNext) return;

  const viewport = track.closest('.cat-nav__viewport');
  if (!viewport) return;

  const STEP = 200;
  let offset = 0;
  let rafId = null;

  const isRTL = () => document.documentElement.dir === 'rtl';
  const getMaxOffset = () => Math.max(0, track.scrollWidth - viewport.clientWidth);

  function applyOffset(raw) {
    offset = Math.max(0, Math.min(raw, getMaxOffset()));

    if (rafId) cancelAnimationFrame(rafId);
    rafId = requestAnimationFrame(() => {
      track.style.transform = isRTL() ? `translateX(${offset}px)` : `translateX(${-offset}px)`;
      btnPrev.disabled = offset <= 0;
      btnNext.disabled = offset >= getMaxOffset();
    });
  }

  btnPrev.addEventListener('click', () => applyOffset(offset - STEP));
  btnNext.addEventListener('click', () => applyOffset(offset + STEP));

  track.addEventListener('keydown', e => {
    if (e.key === 'ArrowRight') applyOffset(offset - STEP);
    if (e.key === 'ArrowLeft') applyOffset(offset + STEP);
  });

  let touchStartX = 0;
  viewport.addEventListener('touchstart', e => { touchStartX = e.touches[0].clientX; }, { passive: true });
  viewport.addEventListener('touchend', e => {
    const delta = touchStartX - e.changedTouches[0].clientX;
    if (Math.abs(delta) > 40) applyOffset(offset + (isRTL() ? -delta : delta));
  }, { passive: true });

  track.addEventListener('click', e => {
    const pill = e.target.closest('.cat-pill');
    if (!pill) return;
    e.preventDefault();

    track.querySelectorAll('.cat-pill').forEach(p => {
      p.classList.remove('is-active');
      p.removeAttribute('aria-current');
    });

    pill.classList.add('is-active');
    pill.setAttribute('aria-current', 'page');
  });

  window.addEventListener('resize', () => applyOffset(offset), { passive: true });
  window.addEventListener('load', () => applyOffset(offset), { passive: true });
  applyOffset(0);
}

function updateHeroDatetime() {
  const lang = document.documentElement.lang || 'ar';
  const locale = lang === 'ar' ? 'ar-EG' : 'en-GB';
  const now = new Date();

  const dayEl = document.getElementById('heroDay');
  const timeEl = document.getElementById('heroTime');

  if (dayEl) {
    dayEl.textContent = now.toLocaleDateString(locale, {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    });
  }

  if (timeEl) {
    timeEl.textContent = now.toLocaleTimeString(locale, {
      hour: 'numeric',
      minute: '2-digit',
      second: '2-digit',
      hour12: true,
    });
  }
}

let heroData = null;

const HERO_TEXT_COLUMNS = [
  'hero_section_eyebrow',
  'hero_section_title',
  'hero_section_subtitle',
  'hero_section_location',
  'hero_section_products_label',
  'hero_section_prices_label',
  'hero_section_listings_label',
  'hero_section_places_label',
  'hero_section_ticker_label',
];

const HERO_STAT_KEYS = ['products', 'prices', 'listings', 'places'];

function getCurrentLang() {
  return document.documentElement.lang === 'en' ? 'en' : 'ar';
}

function formatTickerPrice(value) {
  const num = Number(value);
  if (!isFinite(num)) return '';
  return `₪${+num.toFixed(2)}`;
}

function renderHeroTexts(section) {
  if (!section) return;
  const lang = getCurrentLang();

  HERO_TEXT_COLUMNS.forEach(column => {
    const el = document.querySelector(`[data-hero="${column}"]`);
    if (!el) return;

    const value = section[`${column}_${lang}`];
    if (typeof value !== 'string' || !value.trim()) return;

    el.textContent = value;
  });

  const stats = document.getElementById('heroStats');
  if (stats) stats.style.display = '';

  const ticker = document.getElementById('heroTicker');
  const tickerLabel = section[`hero_section_ticker_label_${lang}`];
  if (ticker && tickerLabel) ticker.setAttribute('aria-label', tickerLabel);
}

function renderHeroStats(stats) {
  if (!stats) return;
  const boxes = document.querySelectorAll('.hero__stats .stat-box__num');

  HERO_STAT_KEYS.forEach((key, index) => {
    const el = boxes[index];
    const value = Number(stats[key]);
    if (el && isFinite(value)) el.textContent = value;
  });
}

const HERO_TICKER_SPEED_PX_S = 32;
const HERO_TICKER_MIN_DURATION_S = 12;

let heroTickerSource = [];
let heroTickerBuiltWidth = 0;
let heroTickerObserverBound = false;
let heroTickerPauseBound = false;

function buildHeroTicker(track) {
  const viewport = track.parentElement;
  if (!viewport || !heroTickerSource.length) return false;

  const viewWidth = viewport.clientWidth;
  if (!viewWidth) return false;

  track.replaceChildren(...heroTickerSource.map(item => item.cloneNode(true)));

  const setWidth = track.scrollWidth;
  if (!setWidth) return false;

  const repeats = Math.max(1, Math.ceil(viewWidth / setWidth));
  const fragment = document.createDocumentFragment();

  for (let half = 0; half < 2; half += 1) {
    for (let copy = 0; copy < repeats; copy += 1) {
      heroTickerSource.forEach(item => {
        const clone = item.cloneNode(true);
        if (half === 1 || copy > 0) clone.setAttribute('aria-hidden', 'true');
        fragment.appendChild(clone);
      });
    }
  }

  track.replaceChildren(fragment);

  const halfWidth = track.scrollWidth / 2;
  if (!halfWidth) return false;

  const duration = Math.max(halfWidth / HERO_TICKER_SPEED_PX_S, HERO_TICKER_MIN_DURATION_S);
  track.style.setProperty('--ticker-duration', `${duration}s`);
  track.style.transition = 'opacity .3s ease';
  track.style.opacity = '1';

  heroTickerBuiltWidth = viewWidth;
  return true;
}

function rebuildHeroTicker(force = false) {
  const track = document.getElementById('heroTickerTrack');
  if (!track || !heroTickerSource.length) return;

  const viewport = track.parentElement;
  const width = viewport ? viewport.clientWidth : 0;

  if (!force && width && width === heroTickerBuiltWidth) return;

  if (!buildHeroTicker(track)) heroTickerBuiltWidth = 0;
}

function bindHeroTickerObservers(track) {
  if (!heroTickerObserverBound) {
    heroTickerObserverBound = true;

    let frame = null;
    const schedule = () => {
      if (frame) cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => { frame = null; rebuildHeroTicker(); });
    };

    if (typeof ResizeObserver === 'function' && track.parentElement) {
      new ResizeObserver(schedule).observe(track.parentElement);
    }

    window.addEventListener('resize', schedule, { passive: true });
    window.addEventListener('orientationchange', schedule, { passive: true });
    window.addEventListener('load', schedule, { passive: true });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(schedule);
  }

  if (!heroTickerPauseBound && track.parentElement) {
    heroTickerPauseBound = true;
    const viewport = track.parentElement;
    const pause = () => track.classList.add('is-paused');
    const resume = () => track.classList.remove('is-paused');

    viewport.addEventListener('pointerdown', pause, { passive: true });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(type => viewport.addEventListener(type, resume, { passive: true }));
  }
}

function initHeroTicker() {
  const track = document.getElementById('heroTickerTrack');
  if (!track) return;

  const items = Array.from(track.querySelectorAll('[data-ticker-item]:not([aria-hidden="true"])'));
  if (!items.length) return;

  heroTickerSource = items.map(item => item.cloneNode(true));
  heroTickerBuiltWidth = 0;

  bindHeroTickerObservers(track);

  requestAnimationFrame(() => requestAnimationFrame(() => rebuildHeroTicker(true)));
}

function renderHeroTicker(items) {
  const track = document.getElementById('heroTickerTrack');
  const ticker = document.getElementById('heroTicker');
  if (!track || !Array.isArray(items)) return;

  if (!items.length) {
    if (ticker) ticker.style.display = 'none';
    return;
  }
  if (ticker) ticker.style.display = '';

  const lang = getCurrentLang();
  const fragment = document.createDocumentFragment();

  items.forEach(entry => {
    const priceText = formatTickerPrice(entry.price);
    const nameText = entry[`name_${lang}`] || entry.name_ar || entry.name_en || '';
    if (!nameText || !priceText) return;

    const item = document.createElement('span');
    item.className = 'hero-ticker__item';
    item.setAttribute('data-ticker-item', '');

    const name = document.createElement('span');
    name.className = 'hero-ticker__item-name';
    name.textContent = nameText;

    const badge = document.createElement('span');
    badge.className = 'hero-ticker__badge';
    badge.textContent = priceText;

    item.append(name, badge);
    fragment.appendChild(item);
  });

  track.replaceChildren(fragment);
  initHeroTicker();
}

function renderHero() {
  if (!heroData) return;
  renderHeroTexts(heroData.section);
  renderHeroStats(heroData.stats);
  renderHeroTicker(heroData.ticker);
}

function finishHeroLoading() {
  ['heroStats', 'heroTicker'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.classList.remove('is-loading');
  });
}

async function loadHero() {
  if (window.GM_HERO_SECTION || window.GM_HERO_TICKER) {
    heroData = { section: window.GM_HERO_SECTION || null, stats: window.GM_HERO_STATS || null, ticker: window.GM_HERO_TICKER || null };
    renderHero();
    if (window.GM_HERO_TICKER) {
      const embeddedTicker = document.getElementById('heroTicker');
      if (embeddedTicker) embeddedTicker.classList.remove('is-loading');
    }
  }

  const controller = typeof AbortController === 'function' ? new AbortController() : null;
  const timer = controller ? setTimeout(() => controller.abort(), HERO_LOAD_TIMEOUT_MS) : null;

  try {
    const res = await fetch(GM_API.hero, {
      headers: { Accept: 'application/json' },
      signal: controller ? controller.signal : undefined,
    });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    heroData = await res.json();
  } catch (err) {
    console.error('loadHero failed:', err);

    finishHeroLoading();
    const failedTicker = document.getElementById('heroTicker');
    if (failedTicker && !failedTicker.querySelector('[data-ticker-item]')) failedTicker.style.display = 'none';
    initHeroTicker();
    return;
  } finally {
    if (timer) clearTimeout(timer);
  }

  finishHeroLoading();
  renderHero();
}

function renderNavNames() {
  const lang = getCurrentLang();

  document.querySelectorAll('.sidebar-nav [data-name-ar], .bottom-nav [data-name-ar]').forEach(el => {
    el.textContent = el.getAttribute(`data-name-${lang}`) || el.getAttribute('data-name-ar');
  });
}

function initNavNames() {
  renderNavNames();
  new MutationObserver(renderNavNames)
    .observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
}

const NEARBY_PLACES_LIMIT = 3;
const PLACE_TYPE_NAMES = {
  restaurant: { ar: 'مطعم', en: 'Restaurant' },
  cafe: { ar: 'كافيه', en: 'Café' },
  'restaurant-cafe': { ar: 'مطعم وكافيه', en: 'Restaurant & Café' },
  workspace: { ar: 'مساحة عمل', en: 'Workspace' },
  store: { ar: 'متجر', en: 'Store' },
};

let nearbyPlaces = null;

function buildPlaceRow(place, lang) {
  const row = document.createElement('a');
  row.className = 'store-row';
  row.href = `menu?id=${encodeURIComponent(place.slug)}`;

  const info = document.createElement('div');
  const name = document.createElement('div');
  name.className = 'store-row__name';
  name.textContent = place.name;

  const tags = document.createElement('div');
  tags.className = 'store-row__tags';
  const type = (place.sub_category && place.sub_category[`name_${lang}`])
    || (PLACE_TYPE_NAMES[place.type] && PLACE_TYPE_NAMES[place.type][lang]);
  const area = place.area && place.area[`name_${lang}`];

  [type, area].filter(Boolean).forEach(text => {
    const tag = document.createElement('span');
    tag.className = 'store-tag';
    tag.textContent = text;
    tags.appendChild(tag);
  });

  const badge = document.createElement('span');
  badge.className = `badge ${place.is_open ? 'badge--open' : 'badge--close'}`;
  if (lang === 'en') badge.textContent = place.is_open ? 'Open' : 'Closed';
  else badge.textContent = place.is_open ? 'مفتوح' : 'مغلق';

  info.append(name, tags);
  row.append(info, badge);
  return row;
}

function renderNearbyPlaces() {
  const box = document.getElementById('nearbyPlaces');
  if (!box || !nearbyPlaces) return;
  const lang = getCurrentLang();

  if (!nearbyPlaces.length) {
    const empty = document.createElement('p');
    empty.className = 'text-muted';
    empty.textContent = lang === 'en' ? 'No places yet.' : 'ما في أماكن لسا.';
    box.replaceChildren(empty);
    return;
  }

  box.replaceChildren(...nearbyPlaces.map(place => buildPlaceRow(place, lang)));
}

async function loadNearbyPlaces() {
  if (!document.getElementById('nearbyPlaces')) return;

  const query = new URLSearchParams({ limit: String(NEARBY_PLACES_LIMIT) });
  const area = typeof gmGetSelectedArea === 'function' ? gmGetSelectedArea() : '';
  if (area) query.set('region', area);

  try {
    const res = await fetch(`/api/places?${query}`, { headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    nearbyPlaces = (await res.json()).data || [];
  } catch (err) {
    console.error('loadNearbyPlaces failed:', err);
    return;
  }

  renderNearbyPlaces();
}

function initNearbyPlaces() {
  new MutationObserver(renderNearbyPlaces)
    .observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
  loadNearbyPlaces();
}

function initHeroLangWatcher() {
  let lastLang = getCurrentLang();

  new MutationObserver(() => {
    const lang = getCurrentLang();
    if (lang === lastLang) return;
    lastLang = lang;
    renderHero();
  }).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
}

function getHeroTickerLogoSrc() {
  const logo = document.querySelector('img[src*="logo.gazamarket"]');
  return (logo && logo.src) || '/gazaMarket/assets/img/logo.gazamarket.png';
}

function buildHeroTickerPrintArea() {
  const track = document.getElementById('heroTickerTrack');
  const labelEl = document.querySelector('#heroTicker .hero-ticker__label span');
  const lang = document.documentElement.lang || 'ar';
  const isAr = lang === 'ar';

  const root = document.createElement('div');
  root.id = 'heroTickerPrintArea';
  root.setAttribute('dir', isAr ? 'rtl' : 'ltr');
  root.setAttribute('lang', lang);

  // ---------- الترويسة: اسم المنصة + الشعار ----------
  const header = document.createElement('header');
  header.className = 'hero-ticker-print__header';

  const brand = document.createElement('div');
  brand.className = 'hero-ticker-print__brand';

  const logoWrap = document.createElement('span');
  logoWrap.className = 'hero-ticker-print__logo';
  const logo = document.createElement('img');
  logo.alt = '';
  logo.src = getHeroTickerLogoSrc();
  logoWrap.appendChild(logo);

  const names = document.createElement('div');
  names.className = 'hero-ticker-print__names';

  const nameAr = document.createElement('div');
  nameAr.className = 'hero-ticker-print__name';
  nameAr.textContent = 'غزة ماركت';

  const nameEn = document.createElement('div');
  nameEn.className = 'hero-ticker-print__name-en';
  nameEn.textContent = 'Gaza Market';

  names.append(nameAr, nameEn);
  brand.append(logoWrap, names);
  header.appendChild(brand);

  // ---------- العنوان والتاريخ ----------
  const titleRow = document.createElement('div');
  titleRow.className = 'hero-ticker-print__title-row';

  const heading = document.createElement('h1');
  heading.textContent = labelEl ? labelEl.textContent.trim() : '';

  const dateLine = document.createElement('p');
  dateLine.className = 'hero-ticker-print__date';
  const locale = isAr ? 'ar-EG' : 'en-GB';
  dateLine.textContent = new Date().toLocaleDateString(locale, {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });

  titleRow.append(heading, dateLine);

  // ---------- قائمة الأسعار ----------
  const list = document.createElement('ul');
  list.className = 'hero-ticker-print__list';

  const items = track
    ? Array.from(track.querySelectorAll('[data-ticker-item]:not([aria-hidden="true"])'))
    : [];

  items.forEach(item => {
    const nameEl = item.querySelector('.hero-ticker__item-name');
    const badgeEl = item.querySelector('.hero-ticker__badge');

    const li = document.createElement('li');

    const name = document.createElement('span');
    name.className = 'hero-ticker-print__item-name';
    name.textContent = nameEl ? nameEl.textContent.trim() : '';

    const count = document.createElement('b');
    count.textContent = badgeEl ? badgeEl.textContent.trim() : '';

    li.append(name, count);
    list.appendChild(li);
  });

  // ---------- التذييل ----------
  const footer = document.createElement('footer');
  footer.className = 'hero-ticker-print__footer';

  const tagline = document.createElement('span');
  tagline.textContent = isAr
    ? 'أسعار الناس، للناس — غزة ماركت'
    : 'Prices by the people, for the people — Gaza Market';

  const site = document.createElement('span');
  site.className = 'hero-ticker-print__site';
  site.textContent = window.location.host;

  footer.append(tagline, site);

  root.append(header, titleRow, list, footer);
  return { root, logo };
}

function waitForImage(img, ms) {
  return new Promise(resolve => {
    if (img.complete && img.naturalWidth > 0) return resolve();
    const done = () => resolve();
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
    setTimeout(done, ms);
  });
}

async function exportHeroTickerPdf() {
  const existing = document.getElementById('heroTickerPrintArea');
  if (existing) existing.remove();

  const { root, logo } = buildHeroTickerPrintArea();
  document.body.appendChild(root);
  document.body.classList.add('is-printing-ticker');

  // نستنى الشعار يتحمّل قبل الطباعة حتى ما يطلع الملف بدونه
  await waitForImage(logo, 1500);
  window.print();
}

window.addEventListener('afterprint', () => {
  document.body.classList.remove('is-printing-ticker');
  const printRoot = document.getElementById('heroTickerPrintArea');
  if (printRoot) printRoot.remove();
});

function initHeroTickerPdfButton() {
  const btn = document.getElementById('heroTickerPdfBtn');
  if (!btn) return;
  btn.addEventListener('click', () => exportHeroTickerPdf());
}

if (!window._heroDatetimeStarted) {
  window._heroDatetimeStarted = true;
  updateHeroDatetime();
  setInterval(updateHeroDatetime, 1000);
}

(function () {
const DEFAULTS = {
API_BASE: '/api',
TIMEOUT_MS: 15000,
CREDENTIALS: 'same-origin',
};

const CONFIG = Object.assign({}, DEFAULTS, window.GM_CONFIG || {});
const API_BASE = String(CONFIG.API_BASE).replace(/\/+$/, '');

const CACHE_KEY = 'gm_points_cache_v2';
const USER_STORAGE_KEY = window.GM_STORAGE_KEYS.user;

function GMPointsError(code, message, status) {
const err = new Error(message || code);
err.name = 'GMPointsError';
err.code = code;
err.status = status || 0;
return err;
}

function readJson(key, fallback) {
try {
    const raw = localStorage.getItem(key);
    return raw ? JSON.parse(raw) : fallback;
} catch (err) {
    return fallback;
}
}

function writeJson(key, value) {
try {
    localStorage.setItem(key, JSON.stringify(value));
} catch (err) {
    console.error('points storage failed:', err);
}
}

function toPoints(value) {
const num = Math.floor(Number(value));
return isFinite(num) && num > 0 ? num : 0;
}

function toText(value) {
return typeof value === 'string' ? value.trim() : '';
}

function safeAvatarUrl(value) {
if (typeof value !== 'string') return null;
const url = value.trim();
if (!url) return null;
if (/^data:image\/(png|jpe?g|gif|webp);base64,[a-z0-9+/=]+$/i.test(url)) return url;
if (/^https?:\/\//i.test(url) || /^\/(?!\/)/.test(url)) return url;
return null;
}

function isLoggedIn() {
return typeof gmIsLoggedIn === 'function' && gmIsLoggedIn();
}

function getCurrentOwner() {
const user = readJson(USER_STORAGE_KEY, null);
return user && user.phone ? String(user.phone) : 'guest';
}

function normalizeEntry(raw) {
if (!raw || raw.id === undefined || raw.id === null || raw.id === '') return null;

const name = toText(raw.name);
if (!name) return null;

return {
    id: String(raw.id),
    name,
    points: toPoints(raw.points),
    avatarUrl: safeAvatarUrl(raw.avatar_url),
};
}

function normalizeLevels(raw) {
if (!Array.isArray(raw)) return [];

return raw
    .filter((level) => level && toText(level.key) && isFinite(Number(level.min_points)))
    .map((level) => ({
    key: toText(level.key),
    nameAr: toText(level.name_ar),
    nameEn: toText(level.name_en),
    min: Math.max(0, Math.floor(Number(level.min_points))),
    }))
    .sort((a, b) => a.min - b.min);
}

function normalizeRules(raw) {
if (!Array.isArray(raw)) return [];

return raw
    .filter((rule) => rule && toText(rule.key) && isFinite(Number(rule.points)) && Math.floor(Number(rule.points)) !== 0)
    .map((rule) => ({
    key: toText(rule.key),
    nameAr: toText(rule.name_ar),
    nameEn: toText(rule.name_en),
    points: Math.floor(Number(rule.points)),
    }));
}

function normalizeMe(raw) {
if (!raw || !raw.data || !isFinite(Number(raw.data.total))) return null;
return { points: toPoints(raw.data.total) };
}

function normalizeSummary(raw) {
if (!raw || !raw.pub || !raw.pub.data || typeof raw.pub.data !== 'object') {
    throw GMPointsError('invalid_response', 'Bad points payload');
}

const data = raw.pub.data;

return {
    levels: normalizeLevels(data.levels),
    rules: normalizeRules(data.rules),
    leaderboard: (Array.isArray(data.leaderboard) ? data.leaderboard : []).map(normalizeEntry).filter(Boolean),
    me: normalizeMe(raw.me),
};
}

function writeCache(raw) {
writeJson(CACHE_KEY, { owner: getCurrentOwner(), savedAt: Date.now(), data: raw });
}

function readCache() {
const cached = readJson(CACHE_KEY, null);
if (!cached || !cached.data || cached.owner !== getCurrentOwner()) return null;

try {
    return { data: normalizeSummary(cached.data), savedAt: cached.savedAt || null };
} catch (err) {
    return null;
}
}

function getXsrfToken() {
const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
return match ? decodeURIComponent(match[1]) : null;
}

function buildHeaders() {
const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
const xsrf = getXsrfToken();
if (xsrf) headers['X-XSRF-TOKEN'] = xsrf;
return headers;
}

async function requestJson(path) {
const controller = typeof AbortController === 'function' ? new AbortController() : null;
const timer = controller ? setTimeout(() => controller.abort(), CONFIG.TIMEOUT_MS) : null;

let res;
try {
    res = await fetch(`${API_BASE}${path}`, {
    method: 'GET',
    headers: buildHeaders(),
    credentials: CONFIG.CREDENTIALS,
    signal: controller ? controller.signal : undefined,
    });
} catch (err) {
    throw GMPointsError(err && err.name === 'AbortError' ? 'timeout' : 'network', 'Points request failed', 0);
} finally {
    if (timer) clearTimeout(timer);
}

if (!res.ok) {
    throw GMPointsError(res.status === 401 || res.status === 419 ? 'unauthorized' : 'server', `HTTP ${res.status}`, res.status);
}

try {
    return await res.json();
} catch (err) {
    throw GMPointsError('invalid_response', 'Points response is not JSON', res.status);
}
}

async function fetchSummary() {
const [pub, me] = await Promise.all([
    requestJson('/points'),
    isLoggedIn()
    ? requestJson('/me/points?limit=1').catch((err) => {
        // الجلسة انتهت: بنعرض الصفحة كزائر بدل خطأ
        if (err && err.code === 'unauthorized') return null;
        throw err;
        })
    : Promise.resolve(null),
]);

const raw = { pub, me };
const summary = normalizeSummary(raw);
writeCache(raw);
return summary;
}

window.GMPoints = {
fetchSummary,
readCache,
};
})();

const GM_POINTS_LEADERBOARD_LIMIT = 5;

// USER_STORAGE_KEY معرّف جوّا الـ IIFE فوق (مش متاح برّا)، فبنقرأ المفتاح مباشرة
const GM_POINTS_USER_KEY = window.GM_STORAGE_KEYS.user;

// ألوان الشارة حسب ترتيب المستوى (الأول برونزي ... الأخير legend)، مش حسب المفتاح
const GM_TIER_CLASSES = ['points-tier--bronze', 'points-tier--silver', 'points-tier--gold', 'points-tier--legend'];

let pointsGuestIcon = null;

const pointsState = {
  data: null,
  fromCache: false,
  requestId: 0,
  view: 'loading',
};

function gmLocalizedName(item) {
  const preferAr = getCurrentLang() === 'ar';
  const first = preferAr ? item.nameAr : item.nameEn;
  const second = preferAr ? item.nameEn : item.nameAr;
  return first || second || item.key;
}

// levels مرتبة تصاعدياً بـ min؛ المستوى الحالي = آخر مستوى min فيه <= النقاط، والتالي اللي بعده
function gmResolveLevel(levels, points) {
  let index = -1;
  levels.forEach((level, i) => {
    if (points >= level.min) index = i;
  });

  return { index, level: index >= 0 ? levels[index] : null, next: levels[index + 1] || null };
}

function gmFormatPoints(value) {
  return Number(value).toLocaleString('en-US');
}

function gmInitials(name) {
  return Array.from((name || '').trim())[0]?.toUpperCase() || '?';
}

function gmLocalUser() {
  if (typeof gmIsLoggedIn !== 'function' || !gmIsLoggedIn()) return null;

  try {
    const stored = JSON.parse(localStorage.getItem(GM_POINTS_USER_KEY) || 'null');
    if (!stored || !stored.name) return null;
    return {
      id: stored.id !== undefined && stored.id !== null ? String(stored.id) : '',
      name: stored.name,
      points: null,
      avatarUrl: stored.avatar || null,
    };
  } catch (err) {
    return null;
  }
}

function gmSetTierIcon(level, index) {
  const iconContainer = document.getElementById('userLevelIcon');
  const iconsTemplate = document.getElementById('pointsTierIconsTemplate');
  if (!iconContainer || !iconsTemplate) return;

  iconContainer.replaceChildren();
  if (!level) return;

  const icons = Array.from(iconsTemplate.content.querySelectorAll('svg[data-tier]'));
  // أيقونة بنفس المفتاح، وإلا أيقونة حسب ترتيب المستوى (مستوى جديد من الـ CMS ما بيطلع بدون أيقونة)
  const iconSvg = icons.find(svg => svg.dataset.tier === level.key) || icons[Math.min(index, icons.length - 1)];
  if (iconSvg) iconContainer.appendChild(iconSvg.cloneNode(true));
}

function gmFillAvatar(container, name, avatarUrl, guestIcon) {
  container.replaceChildren();
  container.setAttribute('aria-hidden', 'true');

  if (!name && guestIcon) {
    container.append(...guestIcon.map(node => node.cloneNode(true)));
  } else if (avatarUrl) {
    const img = document.createElement('img');
    img.src = avatarUrl;
    img.alt = '';
    img.addEventListener('error', () => {
      container.replaceChildren(document.createTextNode(gmInitials(name)));
    }, { once: true });
    container.appendChild(img);
  } else {
    container.textContent = gmInitials(name);
  }
}

function setPointsView(view) {
  pointsState.view = view;

  const skeleton = document.getElementById('pointsLeaderboardSkeleton');
  const list = document.getElementById('pointsLeaderboardList');
  const error = document.getElementById('pointsError');

  if (skeleton) skeleton.hidden = view !== 'loading';
  if (list) {
    list.hidden = view !== 'ready';
    list.setAttribute('aria-busy', String(view === 'loading'));
  }
  if (error) error.hidden = view !== 'error';

  const summary = document.getElementById('pointsSummary');
  if (summary) summary.classList.toggle('is-loading', view === 'loading');

  const note = document.getElementById('pointsNote');
  if (note) {
    const show = view === 'ready' && pointsState.fromCache;
    note.hidden = !show;
    if (show) note.textContent = tr('points.offlineNote', 'Showing the last saved points.');
  }
}

function gmRenderUserCard(user, { statusHint = '', levels = pointsState.data ? pointsState.data.levels : [] } = {}) {
  const nameEl = document.getElementById('pointsUserName');
  const valueEl = document.getElementById('userPointsValue');
  const avatarEl = document.getElementById('pointsAvatar');
  const badgeEl = document.getElementById('userLevelBadge');
  const textEl = document.getElementById('userLevelText');
  const barEl = document.getElementById('pointsProgressBar');
  const trackEl = document.getElementById('pointsProgressTrack');
  const hintEl = document.getElementById('pointsNextLevelHint');

  if (!nameEl || !valueEl || !avatarEl || !badgeEl || !textEl || !barEl || !trackEl || !hintEl) return;

  [nameEl, textEl, hintEl].forEach(el => el.removeAttribute('data-i18n'));

  if (!pointsGuestIcon) pointsGuestIcon = Array.from(avatarEl.childNodes);

  const hasPoints = !!user && Number.isFinite(user.points);
  const points = hasPoints ? user.points : 0;
  const { index, level, next } = gmResolveLevel(levels, points);

  nameEl.textContent = user ? user.name : tr('points.guest', 'Guest');
  nameEl.title = nameEl.textContent;
  valueEl.textContent = hasPoints || !user ? gmFormatPoints(points) : '—';

  gmFillAvatar(avatarEl, user && user.name, user && user.avatarUrl, pointsGuestIcon);

  // بدون مستويات (لسا ما انحمّلت أو الجدول فاضي): ما في شارة
  badgeEl.hidden = !level || (!!user && !hasPoints);
  badgeEl.className = `points-tier ${GM_TIER_CLASSES[Math.min(Math.max(index, 0), GM_TIER_CLASSES.length - 1)]}`;
  textEl.textContent = level ? gmLocalizedName(level) : '';
  gmSetTierIcon(level, index);

  let pct = 0;
  if (hasPoints && level) {
    if (!next) {
      pct = 100;
    } else {
      pct = Math.min(100, Math.max(0, Math.round(((points - level.min) / (next.min - level.min)) * 100)));
    }
  }

  let hint;
  if (!user) hint = tr('points.hintLogin', 'Log in to start earning points');
  else if (!hasPoints) hint = statusHint;
  else if (level && !next) hint = tr('points.hintMax', 'You have reached the highest level');
  else if (next) hint = tr('points.hintRemaining', 'You need {count} more points to reach the next level')
    .replace('{count}', gmFormatPoints(next.min - points));
  else hint = '';

  barEl.style.width = `${pct}%`;
  trackEl.setAttribute('aria-label', tr('points.progressLabel', 'Progress to next level'));
  trackEl.setAttribute('aria-valuenow', pct);
  trackEl.setAttribute('aria-valuetext', hint ? `${pct}% - ${hint}` : `${pct}%`);
  hintEl.textContent = hint;
}

function gmRenderPointRules(rules) {
  const listEl = document.getElementById('pointsRulesList');
  if (!listEl) return;

  listEl.replaceChildren();

  rules.forEach(rule => {
    const item = document.createElement('li');

    const name = document.createElement('span');
    name.textContent = gmLocalizedName(rule);

    const value = document.createElement('strong');
    value.textContent = rule.points > 0 ? `+${rule.points}` : String(rule.points);

    item.append(name, value);
    listEl.appendChild(item);
  });

  // ما في قواعد فعّالة: ما منعرض قسم "كيف تكسب نقاط" فاضي
  const howto = listEl.closest('.points-howto');
  if (howto) howto.hidden = rules.length === 0;
}

function gmBuildLeaderboardRow(template, entry, rank, isMe) {
  const row = template.content.firstElementChild.cloneNode(true);

  if (isMe) row.classList.add('points-leaderboard__row--me');

  const rankEl = row.querySelector('[data-role="rank"]');
  rankEl.textContent = rank;
  if (rank <= 3) rankEl.classList.add(`points-rank--${rank}`);

  gmFillAvatar(row.querySelector('[data-role="avatar"]'), entry.name, entry.avatarUrl);

  const nameEl = row.querySelector('[data-role="name"]');
  nameEl.dir = 'auto';
  nameEl.textContent = entry.name;
  nameEl.title = entry.name;

  if (isMe) {
    const you = document.createElement('span');
    you.className = 'points-you';
    you.textContent = tr('points.you', 'You');
    nameEl.append(' ', you);
  }

  row.querySelector('[data-role="count"]').prepend(document.createTextNode(`${gmFormatPoints(entry.points)} `));
  return row;
}

function gmRenderLeaderboard(entries, currentUserId) {
  const listEl = document.getElementById('pointsLeaderboardList');
  const rowTemplate = document.getElementById('leaderboardRowTemplate');
  if (!listEl || !rowTemplate) return;

  const top = entries.slice().sort((a, b) => b.points - a.points).slice(0, GM_POINTS_LEADERBOARD_LIMIT);

  listEl.replaceChildren();

  if (!top.length) {
    const empty = document.createElement('p');
    empty.className = 'points-leaderboard__empty';
    empty.textContent = tr('points.leaderboardEmpty', 'No top contributors yet');
    listEl.appendChild(empty);
    return;
  }

  const fragment = document.createDocumentFragment();

  top.forEach((entry, index) => {
    fragment.appendChild(gmBuildLeaderboardRow(rowTemplate, entry, index + 1, !!currentUserId && entry.id === currentUserId));
  });

  listEl.appendChild(fragment);
}

function renderPoints() {
  const data = pointsState.data;
  if (!data) return;

  const local = gmLocalUser();
  const user = local ? Object.assign({}, local, { points: data.me ? data.me.points : null }) : null;

  gmRenderUserCard(user, { levels: data.levels });
  gmRenderPointRules(data.rules);
  gmRenderLeaderboard(data.leaderboard, user ? user.id : null);
  setPointsView('ready');
}

function refreshPointsTexts() {
  if (pointsState.data) {
    renderPoints();
    return;
  }

  gmRenderUserCard(gmLocalUser(), {
    statusHint: pointsState.view === 'error' ? tr('points.errorTitle', 'Could not load points') : '',
  });
}

async function initPointsCard() {
  const requestId = ++pointsState.requestId;

  if (!pointsState.data) {
    gmRenderUserCard(gmLocalUser());
    setPointsView('loading');
  }

  let data;
  let fromCache = false;

  try {
    if (typeof GMPoints === 'undefined') throw new Error('GMPoints is not loaded');
    data = await withTimeout(GMPoints.fetchSummary(), POINTS_LOAD_TIMEOUT_MS);
  } catch (err) {
    if (requestId !== pointsState.requestId) return;
    console.error('initPointsCard failed:', err);

    const cached = typeof GMPoints !== 'undefined' ? GMPoints.readCache() : null;

    if (!cached) {
      pointsState.data = null;
      gmRenderUserCard(gmLocalUser(), { statusHint: tr('points.errorTitle', 'Could not load points') });
      setPointsView('error');
      return;
    }

    data = cached.data;
    fromCache = true;
  }

  if (requestId !== pointsState.requestId) return;

  pointsState.data = data;
  pointsState.fromCache = fromCache;
  renderPoints();
}

function resetPointsCard() {
  pointsState.data = null;
  pointsState.fromCache = false;
  initPointsCard();
}

function initPointsEvents() {
  const retryBtn = document.getElementById('pointsRetryBtn');
  if (retryBtn) retryBtn.addEventListener('click', initPointsCard);

  document.addEventListener('gmUserLoggedIn', resetPointsCard);
  document.addEventListener('gmUserLoggedOut', resetPointsCard);
  document.addEventListener('gmPointsChanged', initPointsCard);

  window.addEventListener('storage', e => {
    if (e.key === GM_POINTS_USER_KEY) resetPointsCard();
  });

  window.addEventListener('online', () => {
    if (pointsState.fromCache || pointsState.view === 'error') initPointsCard();
  });

  let lastLang = getCurrentLang();
  new MutationObserver(() => {
    const lang = getCurrentLang();
    if (lang === lastLang) return;
    lastLang = lang;
    refreshPointsTexts();
  }).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
}

window.initPointsCard = initPointsCard;

function safeInit(step) {
  try {
    const result = step();
    if (result && typeof result.catch === 'function') {
      result.catch(err => console.error(`${step.name} failed:`, err));
    }
  } catch (err) {
    console.error(`${step.name} failed:`, err);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  [
    initPriceListEvents,
    initFilterButtons,
    initRegionFilterLabel,
    loadPrices,
    initCategoryCarousel,
    initNavNames,
    initNearbyPlaces,
    initHeroLangWatcher,
    loadHero,
    initHeroTickerPdfButton,
    initPointsCard,
    initPointsEvents,
  ].forEach(safeInit);
});