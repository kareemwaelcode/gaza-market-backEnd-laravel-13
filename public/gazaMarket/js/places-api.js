'use strict';

(function () {
const DEFAULTS = {
API_BASE: '/api',
TIMEOUT_MS: 15000,
CREDENTIALS: 'same-origin',
RETRY: 1,
};

const CONFIG = Object.assign({}, DEFAULTS, window.GM_CONFIG || {});
const API_BASE = String(CONFIG.API_BASE).replace(/\/+$/, '');

const CACHE_KEY = 'gm_places_cache_v6';
const LEGACY_CACHE_KEYS = ['gm_shops_cache_v2', 'gm_shops_cache_v3', 'gm_shops_cache_v4', 'gm_shops_cache_v5', 'gm_places_cache_v5'];
const CACHE_MAX_KEYS = 12;
const CACHE_MAX_ITEMS = 24;
const FRESH_MS = 60 * 1000;
const STALE_MS = 15 * 60 * 1000;
const MEMORY_MAX = 60;
const DETAIL_TTL_MS = 60 * 1000;
const DETAIL_MAX = 80;
const DEFAULT_LIMIT = 12;
const MAX_LIMIT = 24;

const GAZA_TZ = 'Asia/Gaza';
const BOOK_MAX_DAYS = 30;
const BOOK_MAX_PEOPLE = 10;
const BOOK_COUNTRY_CODES = ['970', '972'];
const BOOK_NATIONAL_RE = /^5[0-9]{8}$/;
const SAFE_ID_RE = /^[A-Za-z0-9_-]{1,64}$/;
const SLUG_RE = /^[a-z0-9-]{1,80}$/i;
const SUB_MAX_DAYS = 60;
const SUB_DURATIONS = ['day', 'week', 'month'];
const TIME_RE = /^([01][0-9]|2[0-3]):[0-5][0-9]$/;
const SERVICE_ID_RE = /^[a-z][a-z_]{0,31}$/;

const PLACE_TYPES = ['restaurant', 'cafe', 'restaurant-cafe', 'workspace', 'store'];
const STORE_TYPE = 'store';
const FILTER_TYPES = PLACE_TYPES;

function normalizeRegion(raw) {
if (raw === null || raw === undefined || raw === '') return null;
return window.GMRegions ? window.GMRegions.normalize(raw) : null;
}

function GMPlacesError(code, message, status, errors, reason) {
const err = new Error(message || code);
err.name = 'GMPlacesError';
err.code = code;
err.status = status || 0;
err.errors = errors || null;
err.reason = typeof reason === 'string' ? reason : '';
return err;
}

const BOOK_ERROR_FIELDS = {
name: 'name',
countryCode: 'phone',
whatsapp: 'phone',
phone: 'phone',
datetime: 'date',
date: 'date',
startDate: 'date',
duration: 'duration',
time: 'time',
peopleCount: 'people',
people: 'people',
tableId: 'table',
table: 'table',
};

function normalizeServerErrors(raw) {
if (!raw || typeof raw !== 'object') return null;
const out = {};
Object.keys(raw).forEach((key) => {
    const field = BOOK_ERROR_FIELDS[key];
    let value = raw[key];
    if (Array.isArray(value)) value = value[0];
    if (!field || typeof value !== 'string' || !/^(book|ws)\.err[A-Za-z]+$/.test(value)) return;
    const target = key === 'datetime' && value === 'book.errTime' ? 'time' : field;
    if (!out[target]) out[target] = value;
});
return Object.keys(out).length ? out : null;
}

function codeFromStatus(status) {
if (status === 401 || status === 419) return 'unauthorized';
if (status === 403) return 'forbidden';
if (status === 404) return 'not_found';
if (status === 409) return 'conflict';
if (status === 422) return 'validation';
if (status === 429) return 'rate_limited';
return 'server';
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
    console.error('places storage failed:', err);
}
}

function delay(ms) {
return new Promise((resolve) => setTimeout(resolve, ms));
}

function safeImageUrl(value) {
if (typeof value !== 'string') return null;
const v = value.trim();
if (!v) return null;
if (/^https:\/\//i.test(v)) return v;
if (/^\/(?!\/)/.test(v)) return v;
if (/^assets\//.test(v)) return v;
if (/^data:image\/(png|jpe?g|webp);base64,/i.test(v)) return v;
return null;
}

function normalizePhone(value) {
if (value === null || value === undefined) return '';
const raw = String(value).trim();
if (!/^\+?[\d\s\-()]+$/.test(raw)) return '';
const digits = raw.replace(/\D/g, '');
return digits.length >= 10 && digits.length <= 15 ? digits : '';
}

function logoUrl(value) {
if (typeof value !== 'string') return null;
const v = value.trim();
if (/^https?:\/\//i.test(v)) {
    try {
    const path = new URL(v).pathname;
    if (/^\/storage\//.test(path)) return path;
    } catch (err) {
    return null;
    }
}
return safeImageUrl(v);
}

function normalizePlace(raw) {
if (!raw || raw.id === undefined || raw.id === null || raw.id === '') return null;

const baseName = typeof raw.name === 'string' ? raw.name.trim() : '';
const nameAr = (typeof raw.name_ar === 'string' ? raw.name_ar.trim() : '') || baseName;
const nameEn = (typeof raw.name_en === 'string' ? raw.name_en.trim() : '') || baseName;
if (!nameAr && !nameEn) return null;

const rawType = typeof raw.type === 'string' ? raw.type.trim().toLowerCase() : '';
if (!rawType) return null;
const type = PLACE_TYPES.indexOf(rawType) === -1 ? STORE_TYPE : rawType;

const text = (v) => (typeof v === 'string' ? v.trim() : '');
const address = text(raw.address) || text(raw.address_ar) || text(raw.address_en);
const addressAr = text(raw.address_ar);
const addressEn = text(raw.address_en);
const sub = raw.sub_category && typeof raw.sub_category === 'object' ? raw.sub_category : {};
const categoryAr = text(raw.category_ar) || text(sub.name_ar);
const categoryEn = text(raw.category_en) || text(sub.name_en);

const idText = String(raw.id);
const slugText = text(raw.slug);
const slug = SLUG_RE.test(slugText) ? slugText : null;
const ref = slug || (SLUG_RE.test(idText) ? idText : null);

return {
    id: idText,
    slug: slug,
    ref: ref,
    name_ar: nameAr,
    name_en: nameEn,
    type,
    region: normalizeRegion(raw.region) || '',
    address: address,
    address_ar: addressAr || address || addressEn,
    address_en: addressEn || address || addressAr,
    category_ar: categoryAr || categoryEn,
    category_en: categoryEn || categoryAr,
    image_url: raw.image_url ? safeImageUrl(raw.image_url) : logoUrl(raw.logo),
    image_thumb: safeImageUrl(raw.image_thumb_url || raw.image_thumb),
    is_open: raw.is_open === true || raw.is_open === 1 || raw.is_open === '1',
    whatsapp: normalizePhone(raw.whatsapp),
    phone: normalizePhone(raw.phone),
    lat: typeof raw.lat === 'number' && raw.lat >= -90 && raw.lat <= 90 ? raw.lat : null,
    lng: typeof raw.lng === 'number' && raw.lng >= -180 && raw.lng <= 180 ? raw.lng : null,
    has_menu: raw.has_menu === true || raw.has_menu === 1 || raw.has_menu === '1',
    booking_available: !(raw.booking_available === false || raw.booking_available === 0 || raw.booking_available === '0'),
};
}

function normalizePage(json) {
if (!json || !Array.isArray(json.data)) {
    throw GMPlacesError('invalid_response', 'Invalid places response');
}

const meta = json.meta && typeof json.meta === 'object' ? json.meta : {};
const pageNo = Number(meta.current_page);
const nextCursor = json.next_cursor || meta.next_cursor || (meta.has_more === true && pageNo >= 1 ? String(pageNo + 1) : null);
const hasMoreFlag = json.has_more !== undefined ? json.has_more : meta.has_more;
const rawTotal = json.total !== undefined ? json.total : meta.total;
const total = rawTotal === undefined || rawTotal === null || rawTotal === '' ? NaN : Number(rawTotal);

return {
    items: json.data.map(normalizePlace).filter(Boolean),
    nextCursor: nextCursor,
    hasMore: (hasMoreFlag === undefined ? true : !!hasMoreFlag) && !!nextCursor,
    total: isFinite(total) && total >= 0 ? Math.floor(total) : null,
};
}

function getXsrfToken() {
const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
return match ? decodeURIComponent(match[1]) : null;
}

function buildHeaders() {
const headers = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
};
const lang = document.documentElement.getAttribute('lang');
if (lang) headers['Accept-Language'] = lang;
const xsrf = getXsrfToken();
if (xsrf) headers['X-XSRF-TOKEN'] = xsrf;
return headers;
}

async function request(path, init) {
const opts = init || {};
const headers = buildHeaders();
let body;
if (opts.body !== undefined) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(opts.body);
}
const controller = typeof AbortController === 'function' ? new AbortController() : null;
let timedOut = false;
const timer = controller ? setTimeout(() => { timedOut = true; controller.abort(); }, CONFIG.TIMEOUT_MS) : null;

let res;
try {
    res = await fetch(API_BASE + path, {
    method: opts.method || 'GET',
    headers: headers,
    body: body,
    credentials: CONFIG.CREDENTIALS,
    signal: controller ? controller.signal : undefined,
    });
} catch (err) {
    if (timedOut) throw GMPlacesError('timeout', 'Request timed out');
    throw GMPlacesError('network', 'Network error');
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
    const errors = res.status === 422 ? normalizeServerErrors(json && json.errors) : null;
    throw GMPlacesError(codeFromStatus(res.status), message, res.status, errors, json && json.code);
}

if (json === null) throw GMPlacesError('invalid_response', 'Empty or invalid JSON response', res.status);
return json;
}

function isRetryable(err) {
return err.code === 'network' || err.code === 'timeout' || (err.code === 'server' && err.status >= 500);
}

async function requestWithRetry(path) {
let attempt = 0;
for (;;) {
    try {
    return await request(path);
    } catch (err) {
    if (attempt >= CONFIG.RETRY || !isRetryable(err)) throw err;
    attempt += 1;
    await delay(300 + Math.random() * 500 * attempt);
    }
}
}

function apiFetchPage(params) {
const query = new URLSearchParams();
if (params.type) query.set('type', params.type);
if (params.region) query.set('region', params.region);
if (params.open) query.set('open', '1');
if (params.cursor) query.set('page', params.cursor);
query.set('limit', String(params.limit));
return requestWithRetry('/places?' + query.toString());
}

const MENU_ATTR_KEYS = ['unit', 'brand', 'size', 'color', 'material', 'origin', 'condition', 'expiry', 'season', 'age_group', 'gender'];
const MENU_ATTR_MAX = 8;
const MENU_ATTR_VALUE_MAX = 40;
const MENU_DETAILS_MAX = 160;

function cleanMenuText(value, max) {
if (typeof value === 'number' && isFinite(value)) value = String(value);
if (typeof value !== 'string') return '';
const v = value.replace(/\s+/g, ' ').trim();
return v.length > max ? v.slice(0, max).trim() : v;
}

function normalizeItemAttributes(list) {
if (!Array.isArray(list)) return [];
const seen = new Set();
const out = [];
for (let i = 0; i < list.length && out.length < MENU_ATTR_MAX; i += 1) {
    const a = list[i];
    if (!a || typeof a !== 'object') continue;
    const key = typeof a.key === 'string' ? a.key.trim().toLowerCase() : '';
    if (MENU_ATTR_KEYS.indexOf(key) === -1 || seen.has(key)) continue;
    const value = cleanMenuText(a.value, MENU_ATTR_VALUE_MAX);
    if (!value) continue;
    seen.add(key);
    out.push({ key: key, value: value });
}
return out;
}

function normalizeMenu(json) {
const data = json && json.data;
if (!data || !Array.isArray(data.categories) || !Array.isArray(data.items)) {
    throw GMPlacesError('invalid_response', 'Invalid menu response');
}
const categories = data.categories
    .filter((c) => c && c.id !== undefined && c.id !== null && typeof c.name === 'string' && c.name.trim())
    .map((c) => ({ id: String(c.id), name: c.name.trim() }));
const items = data.items
    .filter((it) => it && it.id !== undefined && it.id !== null && typeof it.name === 'string' && it.name.trim() && it.hidden !== true)
    .map((it) => {
    const price = Number(it.price);
    return {
        id: String(it.id),
        categoryId: it.categoryId === undefined || it.categoryId === null || it.categoryId === '' ? null : String(it.categoryId),
        name: it.name.trim(),
        price: it.price === null || it.price === undefined || it.price === '' || !isFinite(price) || price < 0 ? null : price,
        image: logoUrl(it.image),
        available: it.available !== false,
        discount: it.discount === true || it.discount === 1 || it.discount === '1',
        details: cleanMenuText(it.details !== undefined ? it.details : it.description, MENU_DETAILS_MAX),
        duration: cleanMenuText(it.duration, MENU_ATTR_VALUE_MAX),
        priceFrom: it.priceFrom === true,
        attributes: normalizeItemAttributes(it.attributes),
    };
    });
return { categories, items };
}

const detailCache = new Map();
const detailInflight = new Map();

function memoDetail(key, loader) {
const hit = detailCache.get(key);
if (hit && Date.now() - hit.savedAt < DETAIL_TTL_MS) return Promise.resolve(hit.json);

let pending = detailInflight.get(key);
if (!pending) {
    pending = loader()
    .then((json) => {
        detailCache.set(key, { savedAt: Date.now(), json: json });
        while (detailCache.size > DETAIL_MAX) detailCache.delete(detailCache.keys().next().value);
        return json;
    })
    .finally(() => { detailInflight.delete(key); });
    detailInflight.set(key, pending);
}
return pending;
}

function safeSlug(slug) {
return typeof slug === 'string' && SLUG_RE.test(slug) ? slug : '';
}

async function getPlace(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('place:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean)));
const place = normalizePlace(json && json.data);
if (!place) throw GMPlacesError('invalid_response', 'Invalid place response');
return place;
}

async function getMenu(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('menu:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/menu'));
return normalizeMenu(json);
}

function normalizeTables(json) {
const data = json && json.data;
if (!Array.isArray(data)) throw GMPlacesError('invalid_response', 'Invalid tables response');
return data
    .filter((t) => t && t.id !== undefined && t.id !== null && SAFE_ID_RE.test(String(t.id)) && typeof t.name === 'string' && t.name.trim() && t.status !== 'occupied')
    .map((t) => {
    const seats = Math.floor(Number(t.seats));
    return { id: String(t.id), name: t.name.trim().slice(0, 40), seats: isFinite(seats) && seats > 0 ? seats : null };
    });
}

function gazaParts(ms) {
try {
    const parts = new Intl.DateTimeFormat('en-US', {
    timeZone: GAZA_TZ,
    hourCycle: 'h23',
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
    hour: 'numeric',
    minute: 'numeric',
    second: 'numeric',
    }).formatToParts(new Date(ms));
    const o = {};
    parts.forEach((p) => { if (p.type !== 'literal') o[p.type] = Number(p.value); });
    if (isFinite(o.year) && isFinite(o.hour)) return o;
} catch (err) {
}
const d = new Date(ms);
return { year: d.getFullYear(), month: d.getMonth() + 1, day: d.getDate(), hour: d.getHours(), minute: d.getMinutes(), second: d.getSeconds() };
}

function gazaOffsetMs(ms) {
const p = gazaParts(ms);
return Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute, p.second) - Math.floor(ms / 1000) * 1000;
}

function gazaInstant(dateStr, timeStr) {
const d = dateStr.split('-').map(Number);
const t = timeStr.split(':').map(Number);
const guess = Date.UTC(d[0], d[1] - 1, d[2], t[0], t[1]);
const first = guess - gazaOffsetMs(guess);
return guess - gazaOffsetMs(first);
}

function pad2(n) {
return n < 10 ? '0' + n : String(n);
}

function gazaDateString(ms) {
const p = gazaParts(ms);
return p.year + '-' + pad2(p.month) + '-' + pad2(p.day);
}

function isRealDate(value) {
const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
if (!m) return false;
const d = new Date(Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3])));
return d.getUTCFullYear() === Number(m[1]) && d.getUTCMonth() === Number(m[2]) - 1 && d.getUTCDate() === Number(m[3]);
}

function reservationWindow() {
const now = Date.now();
return { min: gazaDateString(now), max: gazaDateString(now + BOOK_MAX_DAYS * 86400000) };
}

function validateReservation(raw) {
const src = raw || {};
const errors = {};

const name = String(src.name || '').replace(/\s+/g, ' ').trim();
if (name.length < 2 || name.length > 80) errors.name = 'book.errName';

const code = BOOK_COUNTRY_CODES.indexOf(String(src.countryCode)) !== -1 ? String(src.countryCode) : '970';
let digits = String(src.phone || '').replace(/\D/g, '');
if (digits.indexOf('00') === 0) digits = digits.slice(2);
if (digits.indexOf(code) === 0 && digits.length === code.length + 9) digits = digits.slice(code.length);
else if (digits.charAt(0) === '0') digits = digits.slice(1);
if (!BOOK_NATIONAL_RE.test(digits)) errors.phone = 'book.errWhatsapp';

const date = String(src.date || '');
const time = String(src.time || '');
const dateOk = isRealDate(date);
const timeOk = /^([01][0-9]|2[0-3]):[0-5][0-9]$/.test(time);
if (!dateOk) errors.date = 'book.errDate';
if (!timeOk) errors.time = 'book.errTime';

let instant = null;
if (dateOk && timeOk) {
    const win = reservationWindow();
    instant = gazaInstant(date, time);
    if (date < win.min) errors.date = 'book.errPast';
    else if (date > win.max) errors.date = 'book.errFar';
    else if (instant <= Date.now()) errors.time = 'book.errPast';
}

const peopleRaw = String(src.peopleCount === undefined || src.peopleCount === null ? '' : src.peopleCount)
    .replace(/[\u0660-\u0669]/g, (ch) => String(ch.charCodeAt(0) - 1632))
    .trim();
const peopleCount = /^[0-9]{1,2}$/.test(peopleRaw) ? Number(peopleRaw) : 0;
if (peopleCount < 1 || peopleCount > BOOK_MAX_PEOPLE) errors.people = 'book.errPeople';

const tableId = String(src.tableId || '');
if (!SAFE_ID_RE.test(tableId)) errors.table = 'book.errTable';

if (Object.keys(errors).length) return { errors: errors, payload: null };

return {
    errors: null,
    payload: {
    name: name,
    countryCode: code,
    whatsapp: digits,
    datetime: new Date(instant).toISOString(),
    peopleCount: peopleCount,
    tableId: tableId,
    note: String(src.note || '').trim().slice(0, 300),
    },
};
}

async function getTables(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('tables:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/tables'));
return normalizeTables(json);
}

async function submitReservation(slug, raw) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const result = validateReservation(raw);
if (result.errors) throw GMPlacesError('validation', 'Invalid reservation', 422, result.errors);
try {
    const json = await request('/places/' + encodeURIComponent(clean) + '/reservations', { method: 'POST', body: result.payload });
    const data = json && json.data;
    return { id: data && data.id !== undefined && data.id !== null ? String(data.id) : '', status: 'pending' };
} catch (err) {
    if (err && err.reason === 'plan_limit_reached') detailCache.delete('place:' + clean);
    throw err;
} finally {
    detailCache.delete('tables:' + clean);
}
}

function optionalNumber(value) {
if (value === null || value === undefined || value === '') return null;
const n = Number(value);
return isFinite(n) && n >= 0 ? n : null;
}

function normalizeWorkspace(json) {
const data = json && json.data;
if (!data || typeof data !== 'object') throw GMPlacesError('invalid_response', 'Invalid workspace response');
const ph = data.pricesHours && typeof data.pricesHours === 'object' ? data.pricesHours : {};
const rawServices = data.services && typeof data.services === 'object' ? data.services : {};
const time = (v) => (typeof v === 'string' && TIME_RE.test(v) ? v : '');
const seatsTotal = optionalNumber(ph.seatsTotal);
const seatsAvailable = optionalNumber(ph.seatsAvailable);

const services = Object.keys(rawServices)
    .filter((id) => SERVICE_ID_RE.test(id) && rawServices[id] && rawServices[id].enabled === true)
    .map((id) => ({
    id: id,
    details: typeof rawServices[id].details === 'string' ? rawServices[id].details.trim().slice(0, 120) : '',
    }));

return {
    plan: data.plan === 'paid' ? 'paid' : 'free',
    prices: {
    hour: optionalNumber(ph.priceHour),
    halfDay: optionalNumber(ph.priceHalfDay),
    day: optionalNumber(ph.priceFullDay),
    week: optionalNumber(ph.priceWeek),
    month: optionalNumber(ph.priceMonth),
    },
    hours: { open: time(ph.openTime), close: time(ph.closeTime) },
    seats: { total: seatsTotal === null ? null : Math.floor(seatsTotal), available: seatsAvailable === null ? null : Math.floor(seatsAvailable) },
    services: services,
};
}

async function getWorkspace(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('workspace:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/workspace'));
return normalizeWorkspace(json);
}

const FOOD_SERVICE_ID_RE = /^[a-z][a-z0-9_-]{0,31}$/;

function normalizeServices(json) {
const data = json && json.data;
if (!data || typeof data !== 'object') throw GMPlacesError('invalid_response', 'Invalid services response');
const raw = data.services && typeof data.services === 'object' ? data.services : {};
return Object.keys(raw)
    .filter((id) => FOOD_SERVICE_ID_RE.test(id) && raw[id] && raw[id].enabled === true)
    .map((id) => ({
    id: id,
    details: typeof raw[id].details === 'string' ? raw[id].details.trim().slice(0, 120) : '',
    }));
}

async function getProducts(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('products:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/products'));
return normalizeMenu(json);
}

async function getStoreServices(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('store-services:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/store-services'));
return normalizeMenu(json);
}

async function getServices(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('services:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/services'));
return normalizeServices(json);
}

async function getStoreAmenities(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('store-amenities:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/store-amenities'));
return normalizeServices(json);
}
const CLINIC_DAYS = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];
const CLINIC_TIME_RE = /^([01]\d|2[0-3]):[0-5]\d$/;

function normalizeClinicHours(json) {
const data = json && json.data;
if (!data || typeof data !== 'object' || !Array.isArray(data.days)) throw GMPlacesError('invalid_response', 'Invalid clinic hours response');
const byKey = {};
data.days.forEach((raw) => {
    if (!raw || typeof raw !== 'object' || CLINIC_DAYS.indexOf(raw.key) === -1) return;
    const open = raw.open === true && CLINIC_TIME_RE.test(raw.from) && CLINIC_TIME_RE.test(raw.to);
    byKey[raw.key] = { key: raw.key, open: open, from: open ? raw.from : '', to: open ? raw.to : '' };
});
const slot = Number.isInteger(data.slot) && data.slot > 0 && data.slot <= 240 ? data.slot : 0;
return {
    slot: slot,
    days: CLINIC_DAYS.map((key) => byKey[key] || { key: key, open: false, from: '', to: '' }),
};
}

async function getClinicHours(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('clinic-hours:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/clinic-hours'));
return normalizeClinicHours(json);
}
const AD_TYPES = ['activity', 'workshop', 'job', 'offer'];

function safeHttpUrl(value) {
if (typeof value !== 'string' || value.length > 500) return null;
try {
    const url = new URL(value.trim());
    return url.protocol === 'https:' || url.protocol === 'http:' ? url.href : null;
} catch (err) {
    return null;
}
}

function normalizeAds(json) {
const data = json && json.data;
if (!Array.isArray(data)) throw GMPlacesError('invalid_response', 'Invalid ads response');
return data.map((raw) => {
    if (!raw || typeof raw !== 'object') return null;
    const id = String(raw.id === null || raw.id === undefined ? '' : raw.id);
    const title = typeof raw.title === 'string' ? raw.title.trim().slice(0, 120) : '';
    if (!SAFE_ID_RE.test(id) || AD_TYPES.indexOf(raw.type) === -1 || !title) return null;
    return {
    id: id,
    type: raw.type,
    title: title,
    details: typeof raw.details === 'string' ? raw.details.trim().slice(0, 500) : '',
    date: typeof raw.date === 'string' && isRealDate(raw.date) ? raw.date : null,
    link: safeHttpUrl(raw.link),
    priceBefore: optionalNumber(raw.priceBefore),
    priceAfter: optionalNumber(raw.priceAfter),
    };
}).filter(Boolean);
}

async function getAds(slug) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const json = await memoDetail('ads:' + clean, () => requestWithRetry('/places/' + encodeURIComponent(clean) + '/ads'));
const today = gazaDateString(Date.now());
return normalizeAds(json).filter((ad) => !(ad.type === 'offer' && ad.date && ad.date < today));
}

async function recordVisit(id) {
const clean = id === null || id === undefined ? '' : String(id).trim();
if (!/^[0-9]{1,18}$/.test(clean)) return false;
try {
    const json = await request('/places/' + clean + '/visit', { method: 'POST' });
    return !!(json && json.data && json.data.counted === true);
} catch (err) {
    return false;
}
}

function validateAppointment(raw) {
const src = raw || {};
const errors = {};

const name = String(src.name || '').replace(/\s+/g, ' ').trim();
if (name.length < 2 || name.length > 80) errors.name = 'book.errName';

const code = BOOK_COUNTRY_CODES.indexOf(String(src.countryCode)) !== -1 ? String(src.countryCode) : '970';
let digits = String(src.phone || '').replace(/\D/g, '');
if (digits.indexOf('00') === 0) digits = digits.slice(2);
if (digits.indexOf(code) === 0 && digits.length === code.length + 9) digits = digits.slice(code.length);
else if (digits.charAt(0) === '0') digits = digits.slice(1);
if (!BOOK_NATIONAL_RE.test(digits)) errors.phone = 'book.errWhatsapp';

const date = String(src.date || '');
const time = String(src.time || '');
const dateOk = isRealDate(date);
const timeOk = TIME_RE.test(time);
if (!dateOk) errors.date = 'book.errDate';
if (!timeOk) errors.time = 'book.errTime';

let instant = null;
if (dateOk && timeOk) {
    const win = reservationWindow();
    instant = gazaInstant(date, time);
    if (date < win.min) errors.date = 'book.errPast';
    else if (date > win.max) errors.date = 'book.errFar';
    else if (instant <= Date.now()) errors.time = 'book.errPast';
}

const reason = String(src.reason || '').replace(/\s+/g, ' ').trim();
if (reason.length > 100) errors.reason = 'book.errServer';

if (Object.keys(errors).length) return { errors: errors, payload: null };

const payload = {
    name: name,
    countryCode: code,
    whatsapp: digits,
    datetime: new Date(instant).toISOString(),
    note: String(src.note || '').trim().slice(0, 300),
};
if (reason) payload.reason = reason;

return { errors: null, payload: payload };
}

async function createAppointment(slug, raw) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const result = validateAppointment(raw);
if (result.errors) throw GMPlacesError('validation', 'Invalid appointment', 422, result.errors);
try {
    const json = await request('/places/' + encodeURIComponent(clean) + '/appointments', { method: 'POST', body: result.payload });
    const data = json && json.data;
    return { id: data && data.id !== undefined && data.id !== null ? String(data.id) : '', status: 'pending' };
} catch (err) {
    if (err && err.reason === 'plan_limit_reached') detailCache.delete('place:' + clean);
    throw err;
}
}

function subscriptionWindow() {
const now = Date.now();
return { min: gazaDateString(now), max: gazaDateString(now + SUB_MAX_DAYS * 86400000) };
}

function validateSubscriptionRequest(raw) {
const src = raw || {};
const errors = {};

const name = String(src.name || '').replace(/\s+/g, ' ').trim();
if (name.length < 2 || name.length > 80) errors.name = 'ws.errName';

const code = BOOK_COUNTRY_CODES.indexOf(String(src.countryCode)) !== -1 ? String(src.countryCode) : '970';
let digits = String(src.phone || '').replace(/\D/g, '');
if (digits.indexOf('00') === 0) digits = digits.slice(2);
if (digits.indexOf(code) === 0 && digits.length === code.length + 9) digits = digits.slice(code.length);
else if (digits.charAt(0) === '0') digits = digits.slice(1);
if (!BOOK_NATIONAL_RE.test(digits)) errors.phone = 'ws.errWhatsapp';

const duration = String(src.duration || '');
if (SUB_DURATIONS.indexOf(duration) === -1) errors.duration = 'ws.errDuration';

const date = String(src.date || '');
if (!isRealDate(date)) {
    errors.date = 'ws.errDate';
} else {
    const win = subscriptionWindow();
    if (date < win.min) errors.date = 'ws.errPast';
    else if (date > win.max) errors.date = 'ws.errFar';
}

if (Object.keys(errors).length) return { errors: errors, payload: null };

return {
    errors: null,
    payload: {
    name: name,
    countryCode: code,
    whatsapp: digits,
    duration: duration,
    startDate: date,
    note: String(src.note || '').trim().slice(0, 300),
    },
};
}

async function submitSubscriptionRequest(slug, raw) {
const clean = safeSlug(slug);
if (!clean) throw GMPlacesError('not_found', 'Place not found', 404);
const result = validateSubscriptionRequest(raw);
if (result.errors) throw GMPlacesError('validation', 'Invalid subscription request', 422, result.errors);
const json = await request('/places/' + encodeURIComponent(clean) + '/subscription-requests', { method: 'POST', body: result.payload });
const data = json && json.data;
return { id: data && data.id !== undefined && data.id !== null ? String(data.id) : '', status: 'pending' };
}

const memory = new Map();
const inflight = new Map();

function cleanParams(params) {
const p = params || {};
return {
    type: FILTER_TYPES.indexOf(p.type) !== -1 ? p.type : null,
    region: p.region ? normalizeRegion(p.region) : null,
    open: !!p.open,
    cursor: p.cursor ? String(p.cursor) : null,
    limit: Math.max(1, Math.min(Number(p.limit) || DEFAULT_LIMIT, MAX_LIMIT)),
};
}

function pageKey(c) {
return [c.type || '', c.region || '', c.open ? 1 : 0, c.cursor || '', c.limit].join('|');
}

function readPersisted(key) {
const cache = readJson(CACHE_KEY, {});
const entry = cache && cache[key];
if (!entry || !Array.isArray(entry.items)) return null;
return {
    savedAt: Number(entry.savedAt) || 0,
    page: {
    items: entry.items.map(normalizePlace).filter(Boolean),
    nextCursor: entry.nextCursor || null,
    hasMore: !!entry.hasMore && !!entry.nextCursor,
    total: typeof entry.total === 'number' ? entry.total : null,
    },
};
}

function writePersisted(key, page) {
const cache = readJson(CACHE_KEY, {});
cache[key] = {
    savedAt: Date.now(),
    items: page.items.slice(0, CACHE_MAX_ITEMS),
    nextCursor: page.nextCursor,
    hasMore: page.hasMore,
    total: page.total,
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

function lookup(key, firstPage) {
const hit = memory.get(key);
if (hit) {
    memory.delete(key);
    memory.set(key, hit);
    return hit;
}
if (!firstPage) return null;
const stored = readPersisted(key);
if (stored) memory.set(key, stored);
return stored;
}

function remember(key, page, firstPage) {
memory.set(key, { savedAt: Date.now(), page: page });
while (memory.size > MEMORY_MAX) memory.delete(memory.keys().next().value);
if (firstPage) writePersisted(key, page);
}

function peekPage(params) {
const clean = cleanParams(params);
const hit = lookup(pageKey(clean), !clean.cursor);
if (!hit || Date.now() - hit.savedAt > STALE_MS) return null;
return { page: hit.page, fresh: Date.now() - hit.savedAt < FRESH_MS };
}

function withSignal(promise, signal) {
if (!signal) return promise;
return new Promise((resolve, reject) => {
    if (signal.aborted) {
    reject(GMPlacesError('aborted', 'Request aborted'));
    return;
    }
    const onAbort = () => reject(GMPlacesError('aborted', 'Request aborted'));
    signal.addEventListener('abort', onAbort, { once: true });
    promise.then(
    (value) => { signal.removeEventListener('abort', onAbort); resolve(value); },
    (err) => { signal.removeEventListener('abort', onAbort); reject(err); }
    );
});
}

async function fetchPage(params, options) {
const opts = options || {};
const clean = cleanParams(params);
const key = pageKey(clean);
const firstPage = !clean.cursor;

if (!opts.refresh) {
    const hit = lookup(key, firstPage);
    if (hit && Date.now() - hit.savedAt < FRESH_MS) return hit.page;
}

let pending = inflight.get(key);
if (!pending) {
    pending = apiFetchPage(clean).then((json) => {
    const page = normalizePage(json);
    remember(key, page, firstPage);
    return page;
    });
    inflight.set(key, pending);
    const done = () => { inflight.delete(key); };
    pending.then(done, done);
}

try {
    return await withSignal(pending, opts.signal);
} catch (err) {
    if (err && err.code !== 'aborted') {
    const stale = lookup(key, firstPage);
    if (stale && Date.now() - stale.savedAt <= STALE_MS) return Object.assign({}, stale.page, { stale: true });
    }
    throw err;
}
}

function clearCache() {
memory.clear();
detailCache.clear();
try {
    localStorage.removeItem(CACHE_KEY);
} catch (err) {
    console.error('places cache clear failed:', err);
}
}

LEGACY_CACHE_KEYS.forEach((key) => {
try {
    localStorage.removeItem(key);
} catch (err) {
}
});

window.GMPlaces = {
defaultLimit: DEFAULT_LIMIT,
filterTypes: FILTER_TYPES,
normalizeRegion,
fetchPage,
peekPage,
clearCache,
getPlace,
getMenu,
getTables,
submitReservation,
validateReservation,
reservationWindow,
getWorkspace,
getServices,
getProducts,
getStoreServices,
getStoreAmenities,
getClinicHours,
getAds,
recordVisit,
createAppointment,
validateAppointment,
submitSubscriptionRequest,
validateSubscriptionRequest,
subscriptionWindow,
};
})(); 