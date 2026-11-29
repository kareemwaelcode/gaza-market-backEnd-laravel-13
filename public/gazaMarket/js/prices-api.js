'use strict';

(function () {
const DEFAULTS = {
API_BASE: '/api',
TIMEOUT_MS: 15000,
CREDENTIALS: 'same-origin',
CSRF_URL: '/api/auth/me',
};

const CONFIG = Object.assign({}, DEFAULTS, window.GM_CONFIG || {});
const API_BASE = String(CONFIG.API_BASE).replace(/\/+$/, '');

const CACHE_KEY = 'gm_prices_cache_v1';
const CACHE_MAX_KEYS = 12;
const CACHE_MAX_ITEMS = 30;
const MAX_REPORTS = 3;

const CATEGORY_ALIASES = {
'fuel': 'fuel-combustibles',
'oils-fats': 'oils-grease',
'carbonated-drinks': 'soft-drinks',
'baby-supplies': 'diapers-baby',
};

function GMPricesError(code, message, status, errors) {
const err = new Error(message || code);
err.name = 'GMPricesError';
err.code = code;
err.status = status || 0;
err.errors = errors || null;
return err;
}

function codeFromStatus(status) {
if (status === 401 || status === 419) return 'unauthorized';
if (status === 403) return 'forbidden';
if (status === 404) return 'not_found';
if (status === 422) return 'validation';
if (status === 429) return 'rate_limited';
return 'server';
}

function normalizeCategory(slug) {
if (slug === null || slug === undefined || slug === '') return null;
const key = String(slug).trim().toLowerCase();
return CATEGORY_ALIASES[key] || key;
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
    console.error('prices storage failed:', err);
}
}

function toCount(value) {
const num = Math.floor(Number(value));
return isFinite(num) && num > 0 ? num : 0;
}

function normalizeItem(raw) {
if (!raw || raw.price_id === undefined || raw.price_id === null || raw.price_id === '') return null;

const price = Number(raw.price);
if (!isFinite(price) || price < 0) return null;

const nameAr = typeof raw.product_name_ar === 'string' ? raw.product_name_ar.trim() : '';
const nameEn = typeof raw.product_name_en === 'string' ? raw.product_name_en.trim() : '';
if (!nameAr && !nameEn) return null;

const createdAt = raw.created_at ? new Date(raw.created_at) : null;
const quantity = Number(raw.quantity);
const vote = raw.my_vote === 'confirm' || raw.my_vote === 'report' ? raw.my_vote : null;

return {
    price_id: String(raw.price_id),
    product_id: raw.product_id === undefined ? null : raw.product_id,
    product_name_ar: nameAr,
    product_name_en: nameEn,
    quantity: isFinite(quantity) && quantity > 0 ? quantity : null,
    unit: typeof raw.unit === 'string' && raw.unit ? raw.unit : null,
    unit_name_ar: typeof raw.unit_name_ar === 'string' ? raw.unit_name_ar.trim() : '',
    unit_name_en: typeof raw.unit_name_en === 'string' ? raw.unit_name_en.trim() : '',
    store_name: typeof raw.store_name === 'string' ? raw.store_name.trim() : '',
    region: typeof raw.region === 'string' ? raw.region : '',
    region_name_ar: typeof raw.region_name_ar === 'string' ? raw.region_name_ar.trim() : '',
    region_name_en: typeof raw.region_name_en === 'string' ? raw.region_name_en.trim() : '',
    category: normalizeCategory(raw.category),
    price,
    created_at: createdAt && !isNaN(createdAt.getTime()) ? createdAt.toISOString() : null,
    confirm_count: toCount(raw.confirm_count),
    report_count: toCount(raw.report_count),
    my_vote: vote,
    is_mine: raw.is_mine === true,
};
}

function normalizePage(json) {
if (!json || !Array.isArray(json.data)) {
    throw GMPricesError('invalid_response', 'Invalid prices response');
}

const meta = json.meta && typeof json.meta === 'object' ? json.meta : {};
const nextCursor = json.next_cursor || meta.next_cursor || null;
const hasMoreFlag = json.has_more !== undefined ? json.has_more : meta.has_more;
const rawTotal = json.total !== undefined ? json.total : meta.total;
const total = rawTotal === undefined || rawTotal === null || rawTotal === '' ? NaN : Number(rawTotal);

return {
    items: json.data.map(normalizeItem).filter(Boolean),
    nextCursor: nextCursor,
    hasMore: (hasMoreFlag === undefined ? true : !!hasMoreFlag) && !!nextCursor,
    total: isFinite(total) && total >= 0 ? Math.floor(total) : null,
};
}

function normalizeVoteResult(json) {
if (json && json.data && typeof json.data === 'object' && !Array.isArray(json.data)) json = json.data;
if (!json || typeof json !== 'object') {
    throw GMPricesError('invalid_response', 'Invalid vote response');
}

const vote = json.my_vote === 'confirm' || json.my_vote === 'report' ? json.my_vote : null;
return {
    my_vote: vote,
    confirm_count: toCount(json.confirm_count),
    report_count: toCount(json.report_count),
    removed: !!json.removed,
    points_awarded: toCount(json.points_awarded),
};
}

function getXsrfToken() {
const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
return match ? decodeURIComponent(match[1]) : null;
}

function buildHeaders(hasBody) {
const headers = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
};

const lang = document.documentElement.getAttribute('lang');
if (lang) headers['Accept-Language'] = lang;
if (hasBody) headers['Content-Type'] = 'application/json';

const xsrf = getXsrfToken();
if (xsrf) headers['X-XSRF-TOKEN'] = xsrf;

return headers;
}

let csrfPromise = null;

function ensureCsrfCookie() {
if (getXsrfToken()) return Promise.resolve();
if (!csrfPromise) {
    csrfPromise = fetch(CONFIG.CSRF_URL, {
    method: 'GET',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    credentials: CONFIG.CREDENTIALS,
    }).then(() => undefined, () => undefined).then(() => { csrfPromise = null; });
}
return csrfPromise;
}

async function request(method, path, body) {
if (method !== 'GET') await ensureCsrfCookie();
const controller = typeof AbortController === 'function' ? new AbortController() : null;
const timer = controller ? setTimeout(() => controller.abort(), CONFIG.TIMEOUT_MS) : null;

let res;
try {
    res = await fetch(API_BASE + path, {
    method,
    headers: buildHeaders(body !== undefined),
    credentials: CONFIG.CREDENTIALS,
    body: body !== undefined ? JSON.stringify(body) : undefined,
    signal: controller ? controller.signal : undefined,
    });
} catch (err) {
    if (err && err.name === 'AbortError') throw GMPricesError('timeout', 'Request timed out');
    throw GMPricesError('network', 'Network error');
} finally {
    if (timer) clearTimeout(timer);
}

let json = null;
try {
    json = await res.json();
} catch (err) {
    json = null;
}

if (!res.ok) {
    const message = json && typeof json.message === 'string' ? json.message : 'HTTP ' + res.status;
    throw GMPricesError(codeFromStatus(res.status), message, res.status, json && json.errors);
}

if (json === null) throw GMPricesError('invalid_response', 'Empty or invalid JSON response', res.status);
return json;
}

function apiFetchPage(params) {
const query = new URLSearchParams();
if (params.region) query.set('region', params.region);
if (params.category) query.set('category', params.category);
if (params.page) query.set('page', String(params.page));
if (params.cursor) query.set('cursor', params.cursor);
query.set('limit', String(params.limit));

return request('GET', '/prices?' + query.toString());
}

function apiMyState(priceIds) {
const query = new URLSearchParams();
query.set('include', 'own');
priceIds.forEach((id) => query.append('price_ids[]', String(id)));

return request('GET', '/prices/my-votes?' + query.toString());
}

function apiVote(priceId, vote) {
return request('POST', '/prices/' + encodeURIComponent(priceId) + '/vote', { vote });
}

async function fetchPage(params) {
const json = await apiFetchPage(params);
return normalizePage(json);
}

async function fetchMyState(priceIds) {
const json = await apiMyState(priceIds);
const votes = {};

(Array.isArray(json.data) ? json.data : []).forEach((row) => {
    if (row && (row.my_vote === 'confirm' || row.my_vote === 'report')) votes[String(row.price_id)] = row.my_vote;
});

const own = Array.isArray(json.own_price_ids) ? json.own_price_ids.map(String) : [];

return { votes, own };
}

async function vote(priceId, value) {
const json = await apiVote(priceId, value);
return normalizeVoteResult(json);
}

function readCache(key) {
const cache = readJson(CACHE_KEY, {});
const entry = cache && cache[key];
if (!entry || !Array.isArray(entry.items)) return null;
return {
    items: entry.items.map(normalizeItem).filter(Boolean),
    savedAt: Number(entry.savedAt) || null,
};
}

function writeCache(key, items) {
const cache = readJson(CACHE_KEY, {});
cache[key] = {
    savedAt: Date.now(),
    items: items.slice(0, CACHE_MAX_ITEMS).map((item) => Object.assign({}, item, { my_vote: null, is_mine: false })),
};

const keys = Object.keys(cache);
if (keys.length > CACHE_MAX_KEYS) {
    keys
    .sort((a, b) => (cache[a].savedAt || 0) - (cache[b].savedAt || 0))
    .slice(0, keys.length - CACHE_MAX_KEYS)
    .forEach((oldKey) => { delete cache[oldKey]; });
}

writeJson(CACHE_KEY, cache);
}

window.GMPrices = {
maxReports: MAX_REPORTS,
normalizeCategory,
fetchPage,
fetchMyState,
vote,
readCache,
writeCache,
};
})();