"use strict";
(function () {
const DEFAULTS = {
API_BASE: "/api",
TIMEOUT_MS: 15000,
UPLOAD_TIMEOUT_MS: 60000,
CREDENTIALS: "same-origin",
CSRF_URL: "/api/auth/me",
};

const CONFIG = Object.assign({}, DEFAULTS, window.GM_CONFIG || {});
const API_BASE = String(CONFIG.API_BASE).replace(/\/+$/, "");
const USER_KEY = (window.GM_STORAGE_KEYS && window.GM_STORAGE_KEYS.user) || "user";

const CATEGORIES = [];

const PHONE_RE = /^05[69]\d{7}$/;
const WHATSAPP_RE = /^\+\d{3}[1-9]\d{6,10}$/;

const options = { ready: false, categories: [], areas: [], categoriesState: "idle" };
let catsPromise = null;
let areasPromise = null;
const CONDITIONS = Object.freeze(["new", "used", "urgent"]);
const STATUSES = Object.freeze(["pending", "approved"]);

const MAX_IMAGES = 3;
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
const IMAGE_TYPES = Object.freeze(["image/jpeg", "image/png", "image/webp"]);

const PAGE_DEFAULT = 12;
const PAGE_MAX = 48;
const SIMILAR_DEFAULT = 8;
const SIMILAR_MAX = 24;

const LIMITS = Object.freeze({
title: 100,
description: 1000,
priceMax: 100000000,
phoneMin: 9,
phoneMax: 15,
query: 60,
});

const ID_RE = /^[A-Za-z0-9_-]{1,64}$/;
const CODE_RE = /^[A-Za-z][A-Za-z0-9]{1,39}$/;
const SAFE_URL_RE = /^(https?:\/\/|\/(?!\/)|data:image\/(jpeg|png|webp);base64,)/i;

function GMMarketError(code, message, status, errors) {
const err = new Error(message || code);
err.name = "GMMarketError";
err.code = code;
err.status = status || 0;
err.errors = errors || null;
return err;
}

function codeFromStatus(status) {
if (status === 401 || status === 419) return "unauthorized";
if (status === 403) return "forbidden";
if (status === 404) return "not_found";
if (status === 400 || status === 422) return "validation";
if (status === 409) return "conflict";
if (status === 429) return "rate_limited";
return "server";
}

function clamp(value, min, max) {
return Math.min(max, Math.max(min, value));
}

function safeUrl(value) {
return typeof value === "string" && value.length <= 2000000 && SAFE_URL_RE.test(value) ? value : null;
}

function toIso(value) {
const date = value ? new Date(value) : null;
return date && !isNaN(date.getTime()) ? date.toISOString() : null;
}

function cleanTitle(value) {
return typeof value === "string" ? value.replace(/\s+/g, " ").trim() : "";
}

function cleanDescription(value) {
return typeof value === "string" ? value.replace(/\r\n?/g, "\n").trim() : "";
}

function cleanPhone(value) {
if (typeof value !== "string") return "";
const text = value.trim();
return (text.charAt(0) === "+" ? "+" : "") + text.replace(/\D/g, "");
}

// رقم الواتساب: بنضيف + تلقائيًا (972592194533 أو 970... أو 00972...)
// الرقم المحلي اللي بيبدأ بصفر بنتركه كما هو ليرفضه الفحص
function cleanWhatsapp(value) {
const digits = cleanPhone(value).replace(/^\+/, "").replace(/^00/, "");
if (!digits) return "";
return digits.charAt(0) === "0" ? digits : "+" + digits;
}

function phoneValid(value) {
return PHONE_RE.test(value);
}

function whatsappValid(value) {
return WHATSAPP_RE.test(value);
}

function cleanPrice(value) {
if (value === null || value === undefined || value === "") return { value: null, valid: true };
const num = Number(value);
if (!isFinite(num) || num < 0 || num > LIMITS.priceMax) return { value: null, valid: false };
return { value: Math.round(num * 100) / 100, valid: true };
}

function resolveRegion(raw) {
if (raw === null || raw === undefined || raw === "") return null;
if (typeof raw === "string" && options.areas.some((a) => a.code === raw)) return raw;
if (window.GMRegions && typeof window.GMRegions.normalize === "function") return window.GMRegions.normalize(raw);
return typeof raw === "string" && CODE_RE.test(raw) ? raw : null;
}

function isFile(value) {
return typeof File === "function" && value instanceof File;
}

function cleanId(id) {
const text = String(id === undefined || id === null ? "" : id).trim();
if (!ID_RE.test(text)) throw GMMarketError("not_found", "Listing not found", 404);
return text;
}

function currentUser() {
try {
    const raw = localStorage.getItem(USER_KEY);
    if (!raw) return null;
    const user = JSON.parse(raw);
    if (!user || !user.phone) return null;
    return {
    name: typeof user.name === "string" ? user.name.trim() : "",
    phone: String(user.phone),
    avatar: safeUrl(user.avatar),
    };
} catch (err) {
    return null;
}
}

function validate(payload) {
const src = payload && typeof payload === "object" ? payload : {};
const errors = {};

const title = cleanTitle(src.title);
if (!title) errors.title = "required";
else if (title.length > LIMITS.title) errors.title = "too_long";

const category = typeof src.category === "string" ? src.category : "";
if (!category) errors.category = "required";
else if (CATEGORIES.indexOf(category) === -1) errors.category = "invalid";

const condition = src.condition === undefined || src.condition === null || src.condition === "" ? "new" : src.condition;
if (CONDITIONS.indexOf(condition) === -1) errors.condition = "invalid";

const description = cleanDescription(src.description);
if (!description) errors.description = "required";
else if (description.length > LIMITS.description) errors.description = "too_long";

const price = cleanPrice(src.price);
if (!price.valid) errors.price = "invalid";
else if (price.value === null) errors.price = "required";
else if (price.value < 1) errors.price = "invalid";

const region = resolveRegion(src.region);
if (!region) errors.region = src.region ? "invalid" : "required";

const phone = cleanPhone(src.phone);
if (!phone) errors.phone = "required";
else if (!phoneValid(phone)) errors.phone = "invalid";

const whatsapp = cleanWhatsapp(src.whatsapp);
if (whatsapp && !whatsappValid(whatsapp)) errors.whatsapp = "invalid";

const images = Array.isArray(src.images) ? src.images : [];
if (images.length > MAX_IMAGES) {
    errors.images = "too_many";
} else {
    for (let i = 0; i < images.length; i++) {
    const item = images[i];
    if (typeof item === "string") {
        if (!safeUrl(item)) { errors.images = "invalid"; break; }
    } else if (isFile(item)) {
        if (IMAGE_TYPES.indexOf(item.type) === -1) { errors.images = "invalid_type"; break; }
        if (item.size > MAX_IMAGE_BYTES) { errors.images = "too_large"; break; }
    } else {
        errors.images = "invalid";
        break;
    }
    }
}

return {
    valid: Object.keys(errors).length === 0,
    errors: errors,
    value: {
    title: title,
    category: category,
    condition: condition,
    description: description,
    price: price.value,
    negotiable: !!src.negotiable,
    region: region || "",
    phone: phone,
    whatsapp: whatsapp,
    images: images.filter((item) => typeof item === "string").concat(images.filter(isFile)),
    },
};
}

function categorySlugOf(raw) {
if (raw && typeof raw === "object") return typeof raw.slug === "string" ? raw.slug : "";
return typeof raw === "string" ? raw : "";
}

function regionCodeOf(slug, area) {
const hit = options.areas.find((a) => a.slug === slug);
if (hit && hit.code) return hit.code;
const norm = window.GMRegions && typeof window.GMRegions.normalize === "function" ? window.GMRegions.normalize : null;
if (norm) {
    const code = norm(slug) || (area && (norm(area.name_en) || norm(area.name_ar)));
    if (code) return code;
}
return typeof slug === "string" ? slug : "";
}

function normalizeItem(raw) {
if (!raw) return null;
const rawId = raw.listing_id !== undefined && raw.listing_id !== null && raw.listing_id !== "" ? raw.listing_id : raw.id;
if (rawId === undefined || rawId === null || rawId === "") return null;

const title = cleanTitle(raw.title);
if (!title) return null;

const rawStatus = raw.status === undefined || raw.status === null ? "approved" : raw.status;
const status = STATUSES.indexOf(rawStatus) === -1 ? null : rawStatus;
if (!status) return null;

const price = Number(raw.price);
const seller = raw.seller && typeof raw.seller === "object" ? raw.seller : {};
const sellerName = typeof seller.name === "string" ? seller.name : (typeof raw.seller_name === "string" ? raw.seller_name : "");
const category = categorySlugOf(raw.category);
const images = Array.isArray(raw.images) ? raw.images : (raw.cover ? [raw.cover] : []);
const negotiable = raw.negotiable !== undefined ? raw.negotiable : raw.is_negotiable;
const approvedAt = raw.approved_at !== undefined ? raw.approved_at : raw.published_at;
const rawRegion = typeof raw.region === "string" ? raw.region : "";

return {
    listing_id: String(rawId),
    title: title,
    category: category || "other",
    condition: CONDITIONS.indexOf(raw.condition) === -1 ? "new" : raw.condition,
    description: cleanDescription(raw.description),
    price: raw.price === null || raw.price === undefined || raw.price === "" || !isFinite(price) || price < 0 ? null : price,
    negotiable: !!negotiable,
    region: rawRegion ? regionCodeOf(rawRegion, raw.area) : "",
    phone: typeof raw.phone === "string" ? raw.phone : "",
    whatsapp: typeof raw.whatsapp === "string" ? raw.whatsapp : "",
    images: images.map(safeUrl).filter(Boolean).slice(0, MAX_IMAGES),
    status: status,
    created_at: toIso(raw.created_at),
    approved_at: toIso(approvedAt),
    seller: {
    name: sellerName.trim(),
    avatar: safeUrl(seller.avatar),
    member_since: toIso(seller.member_since),
    },
    is_owner: !!raw.is_owner,
    is_saved: !!raw.is_saved,
};
}

function normalizeSingle(json) {
const body = json && json.data && typeof json.data === "object" && !Array.isArray(json.data) ? json.data : json;
const item = normalizeItem(body);
if (!item) throw GMMarketError("invalid_response", "Invalid listing response");
return item;
}

function normalizeWritten(json, value) {
const body = json && json.data && typeof json.data === "object" && !Array.isArray(json.data) ? json.data : null;
if (!body) throw GMMarketError("invalid_response", "Invalid listing response");
const user = currentUser();
const base = {
    title: value.title,
    category: value.category,
    condition: value.condition,
    description: value.description,
    price: value.price,
    is_negotiable: value.negotiable,
    region: areaSlugOfCode(value.region),
    phone: value.phone,
    whatsapp: value.whatsapp,
    seller_name: user ? user.name : "",
    is_owner: true,
};
const item = normalizeItem(Object.assign(base, body));
if (!item) throw GMMarketError("invalid_response", "Invalid listing response");
return item;
}

function normalizeList(json) {
if (!json || !Array.isArray(json.data)) throw GMMarketError("invalid_response", "Invalid listings response");
return json.data.map(normalizeItem).filter(Boolean);
}

function normalizePage(json) {
const items = normalizeList(json);
const meta = json.meta && typeof json.meta === "object" ? json.meta : {};
const hasMoreFlag = json.has_more !== undefined ? json.has_more : meta.has_more;
const pageNo = Number(meta.current_page);
const nextCursor = json.next_cursor || meta.next_cursor || (hasMoreFlag && isFinite(pageNo) && pageNo >= 1 ? String(pageNo + 1) : null);
const rawTotal = json.total !== undefined ? json.total : meta.total;
const total = rawTotal === undefined || rawTotal === null || rawTotal === "" ? NaN : Number(rawTotal);

return {
    items: items,
    nextCursor: nextCursor,
    hasMore: (hasMoreFlag === undefined ? true : !!hasMoreFlag) && !!nextCursor,
    total: isFinite(total) && total >= 0 ? Math.floor(total) : null,
};
}

function normalizeSaved(json) {
const body = json && json.data && typeof json.data === "object" && !Array.isArray(json.data) ? json.data : json;
if (!body || typeof body !== "object") throw GMMarketError("invalid_response", "Invalid save response");
return { saved: !!body.saved };
}

function cleanParams(params) {
const p = params && typeof params === "object" ? params : {};
const limit = Math.floor(Number(p.limit));
return {
    region: p.region ? resolveRegion(p.region) : null,
    category: CATEGORIES.indexOf(p.category) === -1 ? null : p.category,
    condition: CONDITIONS.indexOf(p.condition) === -1 ? null : p.condition,
    q: typeof p.q === "string" ? p.q.replace(/\s+/g, " ").trim().slice(0, LIMITS.query) : "",
    saved: !!p.saved,
    cursor: typeof p.cursor === "string" && p.cursor.length <= 200 ? p.cursor : null,
    limit: clamp(isFinite(limit) && limit > 0 ? limit : PAGE_DEFAULT, 1, PAGE_MAX),
};
}

function getXsrfToken() {
const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
return match ? decodeURIComponent(match[1]) : null;
}

function buildHeaders(hasJsonBody) {
const headers = {
    Accept: "application/json",
    "X-Requested-With": "XMLHttpRequest",
};
const lang = document.documentElement.getAttribute("lang");
if (lang) headers["Accept-Language"] = lang;
if (hasJsonBody) headers["Content-Type"] = "application/json";
const xsrf = getXsrfToken();
if (xsrf) headers["X-XSRF-TOKEN"] = xsrf;
return headers;
}

let csrfPromise = null;

function ensureCsrfCookie() {
if (getXsrfToken()) return Promise.resolve();
if (!csrfPromise) {
    csrfPromise = fetch(CONFIG.CSRF_URL, {
    method: "GET",
    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
    credentials: CONFIG.CREDENTIALS,
    }).then(() => undefined, () => undefined).then(() => { csrfPromise = null; });
}
return csrfPromise;
}

async function request(method, path, body) {
if (method !== "GET") await ensureCsrfCookie();

const isForm = typeof FormData === "function" && body instanceof FormData;
const timeout = isForm ? CONFIG.UPLOAD_TIMEOUT_MS : CONFIG.TIMEOUT_MS;
const controller = typeof AbortController === "function" ? new AbortController() : null;
const timer = controller ? setTimeout(() => controller.abort(), timeout) : null;

let res;
try {
    res = await fetch(API_BASE + path, {
    method: method,
    headers: buildHeaders(body !== undefined && !isForm),
    credentials: CONFIG.CREDENTIALS,
    body: body === undefined ? undefined : (isForm ? body : JSON.stringify(body)),
    signal: controller ? controller.signal : undefined,
    });
} catch (err) {
    if (err && err.name === "AbortError") throw GMMarketError("timeout", "Request timed out");
    throw GMMarketError("network", "Network error");
} finally {
    if (timer) clearTimeout(timer);
}

if (res.status === 204) return {};

let json = null;
try {
    json = await res.json();
} catch (err) {
    json = null;
}

if (!res.ok) {
    const message = json && typeof json.message === "string" ? json.message : (json && typeof json.title === "string" ? json.title : "HTTP " + res.status);
    throw GMMarketError(codeFromStatus(res.status), message, res.status, json && json.errors);
}

if (json === null) throw GMMarketError("invalid_response", "Empty or invalid JSON response", res.status);
return json;
}

function buildFormData(value, method, ids) {
const form = new FormData();
if (method) form.append("_method", method);
form.append("listing_title", value.title);
form.append("listing_category_id", String(ids.categoryId));
form.append("listing_condition", value.condition);
form.append("listing_description", value.description);
if (value.price !== null) form.append("listing_price", String(value.price));
form.append("listing_is_negotiable", value.negotiable ? "1" : "0");
form.append("area_id", String(ids.areaId));
form.append("listing_phone", value.phone);
if (value.whatsapp) form.append("listing_whatsapp", value.whatsapp);
value.images.forEach((item) => {
    if (typeof item === "string") {
    if (method) form.append("keep_images[]", item);
    } else {
    form.append("images[]", item, item.name);
    }
});
return form;
}

function resolveIds(value) {
const category = options.categories.find((c) => c.slug === value.category);
const area = options.areas.find((a) => a.code === value.region);
const errors = {};
if (!category) errors.category = "invalid";
if (!area) errors.region = "invalid";
if (Object.keys(errors).length) throw GMMarketError("validation", "Unknown category or area", 422, errors);
return { categoryId: category.id, areaId: area.id };
}

function areaSlugOfCode(code) {
const hit = options.areas.find((a) => a.code === code);
return hit ? hit.slug : code;
}

// تاب المحفوظات بيروح على /market/saved، والباقي على الـ feed العام
function apiFetchPage(p) {
const query = new URLSearchParams();
if (p.cursor) query.set("page", p.cursor);
query.set("limit", String(p.limit));
if (p.saved) return request("GET", "/market/saved?" + query.toString());
if (p.region) query.set("region", areaSlugOfCode(p.region));
if (p.category) query.set("category", p.category);
if (p.condition) query.set("condition", p.condition);
if (p.q) query.set("q", p.q);
return request("GET", "/market?" + query.toString());
}

function apiFetchMine() {
return request("GET", "/market/mine");
}

// الطلب العام وطلب "إعلاناتي" بيشتغلوا بنفس الوقت بدل ما يستنى واحد التاني
async function apiFetchOne(id) {
const path = encodeURIComponent(id);
const settle = (p) => p.then((v) => ({ ok: true, v: v }), (e) => ({ ok: false, e: e }));
const pubP = settle(request("GET", "/market/" + path));
const ownP = currentUser() ? settle(request("GET", "/market/mine/" + path)) : Promise.resolve(null);

const pub = await pubP;
if (pub.ok) return pub.v;
if (!pub.e || pub.e.code !== "not_found") throw pub.e;

const own = await ownP;
const body = own && own.ok && own.v && own.v.data && typeof own.v.data === "object" ? own.v.data : null;
if (!body) throw pub.e;
return { data: Object.assign({}, body, { is_owner: true }) };
}

function apiFetchSimilar(id, limit) {
return request("GET", "/market/" + encodeURIComponent(id) + "/similar?limit=" + limit);
}

function apiCreate(value) {
return request("POST", "/market", buildFormData(value, null, resolveIds(value)));
}

function apiUpdate(id, value) {
return request("POST", "/market/" + encodeURIComponent(id), buildFormData(value, "PATCH", resolveIds(value)));
}

function apiRemove(id) {
return request("DELETE", "/market/" + encodeURIComponent(id));
}

function apiMarkSold(id) {
return request("POST", "/market/" + encodeURIComponent(id) + "/sold", {});
}

function apiSetSaved(id, saved) {
return request(saved ? "POST" : "DELETE", "/market/" + encodeURIComponent(id) + "/save");
}

function codeOfArea(area) {
const norm = window.GMRegions && typeof window.GMRegions.normalize === "function" ? window.GMRegions.normalize : null;
const matched = norm ? (norm(area.slug) || norm(area.name_en) || norm(area.name_ar)) : null;
return matched || area.slug;
}

function sanitizeOptions(categories, areas) {
const cats = (Array.isArray(categories) ? categories : [])
    .filter((c) => c && Number.isInteger(c.id) && typeof c.slug === "string" && c.slug)
    .map((c) => ({ id: c.id, slug: c.slug, name_en: String(c.name_en || ""), name_ar: String(c.name_ar || "") }));
const seen = new Set();
const rows = [];
(Array.isArray(areas) ? areas : []).forEach((a) => {
    if (!a || !Number.isInteger(a.id) || typeof a.slug !== "string" || !a.slug) return;
    const row = { id: a.id, slug: a.slug, name_en: String(a.name_en || ""), name_ar: String(a.name_ar || ""), code: "" };
    row.code = codeOfArea(row);
    if (seen.has(row.code)) return;
    seen.add(row.code);
    rows.push(row);
});
return { cats: cats, rows: rows };
}

function setCategories(list) {
options.categories = list;
CATEGORIES.splice(0, CATEGORIES.length, ...list.map((c) => c.slug));
options.ready = list.length > 0;
}

async function fetchCategoryRows() {
const res = await request("GET", "/listing-categories/options");
const body = res && res.data && typeof res.data === "object" ? res.data : null;
if (!body || !Array.isArray(body.categories)) throw GMMarketError("invalid_response", "Invalid categories response");
return body.categories;
}

function notifyOptions() {
document.dispatchEvent(new CustomEvent("gmMarketOptionsReady"));
}

function loadCategories() {
if (options.ready) return Promise.resolve(true);
if (catsPromise) return catsPromise;
options.categoriesState = "loading";
catsPromise = fetchCategoryRows()
    .then((list) => {
    const clean = sanitizeOptions(list, null);
    if (!clean.cats.length) {
        setCategories([]);
        options.categoriesState = "empty";
    } else {
        setCategories(clean.cats);
        options.categoriesState = "ok";
    }
    })
    .catch(() => {
    options.categoriesState = "error";
    })
    .then(() => {
    catsPromise = null;
    notifyOptions();
    return options.ready;
    });
return catsPromise;
}

function loadAreas() {
if (options.areas.length) return Promise.resolve(true);
if (areasPromise) return areasPromise;
areasPromise = request("GET", "/product-options")
    .then((res) => {
    const clean = sanitizeOptions(null, res && res.data ? res.data.areas : null);
    if (clean.rows.length) options.areas = clean.rows;
    })
    .catch(() => {})
    .then(() => {
    areasPromise = null;
    notifyOptions();
    return options.areas.length > 0;
    });
return areasPromise;
}

function loadOptions() {
if (options.ready && options.areas.length) return Promise.resolve(true);
return Promise.all([loadCategories(), loadAreas()]).then(() => options.ready);
}

function getOptions() {
return {
    ready: options.ready,
    categoriesState: options.categoriesState,
    categories: options.categories.map((c) => Object.assign({}, c)),
    areas: options.areas.map((a) => Object.assign({}, a)),
};
}

function categoryName(slug, lang) {
const hit = options.categories.find((c) => c.slug === slug);
if (!hit) return null;
return (lang === "en" ? hit.name_en : hit.name_ar) || hit.name_en || hit.name_ar || null;
}

function isKnownRegion(code) {
return typeof code === "string" && options.areas.some((a) => a.code === code);
}

function throwIfInvalid(check) {
if (!check.valid) throw GMMarketError("validation", "Invalid listing", 422, check.errors);
}

// الإعلانات المحفوظة للمستخدم الحالي: بنجيبها مرة وحدة وبنعلّم فيها الـ feed والتفاصيل
const savedIds = new Set();
let savedIdsPromise = null;
let savedIdsOwner = null;

function loadSavedIds() {
const user = currentUser();
if (!user) {
    savedIds.clear();
    savedIdsPromise = null;
    savedIdsOwner = null;
    return Promise.resolve(savedIds);
}
if (savedIdsOwner !== user.phone) {
    savedIds.clear();
    savedIdsPromise = null;
    savedIdsOwner = user.phone;
}
if (!savedIdsPromise) {
    savedIdsPromise = request("GET", "/market/saved/ids")
    .then((json) => {
        savedIds.clear();
        (json && Array.isArray(json.data) ? json.data : []).forEach((id) => savedIds.add(String(id)));
        return savedIds;
    })
    .catch(() => {
        savedIdsPromise = null;
        return savedIds;
    });
}
return savedIdsPromise;
}

async function fetchPage(params) {
await loadOptions();
const p = cleanParams(params);
const json = await apiFetchPage(p);
const page = normalizePage(json);
if (p.saved) {
    page.items.forEach((i) => { i.is_saved = true; });
} else {
    await loadSavedIds();
    page.items.forEach((i) => { i.is_saved = savedIds.has(i.listing_id); });
}
return page;
}

async function fetchMine() {
await loadOptions();
const json = await apiFetchMine();
return normalizeList(json);
}

async function fetchOne(id) {
const cleaned = cleanId(id);
const results = await Promise.all([loadOptions(), apiFetchOne(cleaned)]);
const item = normalizeSingle(results[1]);
await loadSavedIds();
item.is_saved = savedIds.has(item.listing_id);
return item;
}

async function fetchSimilar(id, limit) {
const cleaned = cleanId(id);
const size = clamp(Math.floor(Number(limit)) || SIMILAR_DEFAULT, 1, SIMILAR_MAX);
const json = await apiFetchSimilar(cleaned, size);
return normalizeList(json);
}

async function create(payload) {
await loadOptions();
const check = validate(payload);
throwIfInvalid(check);
return normalizeWritten(await apiCreate(check.value), check.value);
}

async function update(id, payload) {
await loadOptions();
const cleaned = cleanId(id);
const check = validate(payload);
throwIfInvalid(check);
return normalizeWritten(await apiUpdate(cleaned, check.value), check.value);
}

async function remove(id) {
const cleaned = cleanId(id);
await apiRemove(cleaned);
return true;
}

async function markSold(id) {
const cleaned = cleanId(id);
await apiMarkSold(cleaned);
return true;
}

async function setSaved(id, saved) {
const cleaned = cleanId(id);
const json = await apiSetSaved(cleaned, !!saved);
const result = normalizeSaved(json);
if (result.saved) savedIds.add(cleaned);
else savedIds.delete(cleaned);
return result;
}

const warmCategories = () => { loadCategories(); };
if (document.readyState === "complete") warmCategories();
else window.addEventListener("load", warmCategories, { once: true });

window.GMMarket = Object.freeze({
categories: CATEGORIES,
conditions: CONDITIONS,
maxImages: MAX_IMAGES,
maxImageBytes: MAX_IMAGE_BYTES,
imageTypes: IMAGE_TYPES,
limits: LIMITS,
loadOptions: loadOptions,
options: getOptions,
categoryName: categoryName,
isKnownRegion: isKnownRegion,
validate: validate,
fetchPage: fetchPage,
fetchMine: fetchMine,
fetchOne: fetchOne,
fetchSimilar: fetchSimilar,
create: create,
update: update,
remove: remove,
markSold: markSold,
setSaved: setSaved,
});
})();