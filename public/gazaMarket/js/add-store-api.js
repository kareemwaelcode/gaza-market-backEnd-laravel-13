"use strict";
(function () {
const DEFAULTS = {
API_BASE: "/api",
CSRF_URL: "/api/auth/me",
TIMEOUT_MS: 30000,
};

const CONFIG = Object.assign({}, DEFAULTS, window.GM_CONFIG || {});
const API_BASE = String(CONFIG.API_BASE).replace(/\/+$/, "");

const KNOWN_FIELDS = ["type", "sub_category", "name", "region", "address", "phone", "whatsapp", "image"];

const KNOWN_CODES = {
unauthenticated: "UNAUTHENTICATED",
validation: "VALIDATION",
number_taken: "NUMBER_TAKEN",
rate_limited: "RATE_LIMITED",
already_has_place: "ALREADY_HAS_PLACE",
};

const MINE_STATUSES = ["pending", "approved", "rejected"];

const ok = (data) => ({ ok: true, data: data || {} });
const fail = (code, extra) => Object.assign({ ok: false, code: code, fields: [], field: "", retryAfter: 0 }, extra || {});

function codeFromStatus(status) {
if (status === 0) return "NETWORK";
if (status === 401 || status === 419) return "UNAUTHENTICATED";
if (status === 409) return "NUMBER_TAKEN";
if (status === 413 || status === 422) return "VALIDATION";
if (status === 429) return "RATE_LIMITED";
return "SERVER";
}

function toResult(res) {
const status = res.status;
const payload = res.payload && typeof res.payload === "object" ? res.payload : {};

if (status >= 200 && status < 300) {
const data = payload.data && typeof payload.data === "object" ? payload.data : {};
return ok({ id: data.id, status: data.status });
}

const serverCode = typeof payload.code === "string" ? KNOWN_CODES[payload.code.toLowerCase()] : "";
const code = serverCode || codeFromStatus(status);

const errors = payload.errors && typeof payload.errors === "object" ? Object.keys(payload.errors) : [];
const fields = errors.filter((f) => KNOWN_FIELDS.indexOf(f) !== -1);
const field = payload.field === "phone" || payload.field === "whatsapp" ? payload.field : "";
const retryAfter = Number(payload.retry_after) > 0 ? Number(payload.retry_after) : 0;

return fail(code, { fields: fields, field: field, retryAfter: retryAfter });
}

function normalizeMine(d) {
if (!d || typeof d !== "object" || MINE_STATUSES.indexOf(d.status) === -1) return null;
return {
id: typeof d.id === "string" || typeof d.id === "number" ? String(d.id) : "",
status: d.status,
name: typeof d.name === "string" ? d.name.slice(0, 80) : "",
type: typeof d.type === "string" ? d.type : "",
subCategory: typeof d.sub_category === "string" ? d.sub_category.slice(0, 60) : "",
plan: d.plan === "paid" ? "paid" : "free",
activated: d.activated === true,
rejectionReason: typeof d.rejection_reason === "string" ? d.rejection_reason.slice(0, 300) : "",
};
}

function mineToResult(res) {
if (res.status >= 200 && res.status < 300) {
const body = res.payload && typeof res.payload === "object" ? res.payload : {};
if (body.data === null || body.data === undefined) return ok({ mine: null });
const mine = normalizeMine(body.data);
return mine ? ok({ mine: mine }) : fail("SERVER");
}
return fail(codeFromStatus(res.status));
}

function createLiveDriver() {
let csrfPromise = null;

function getXsrfToken() {
const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
return match ? decodeURIComponent(match[1]) : null;
}

function ensureCsrfCookie(force) {
if (!force && getXsrfToken()) return Promise.resolve();
if (!csrfPromise) {
csrfPromise = fetch(CONFIG.CSRF_URL, {
    method: "GET",
    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
    credentials: "same-origin",
    cache: "no-store",
})
    .then(() => {}, () => {})
    .then(() => { csrfPromise = null; });
}
return csrfPromise;
}

function buildFormData(p) {
const fd = new FormData();
fd.append("type", p.type);
if (p.type === "store" && p.subCategory) fd.append("sub_category", p.subCategory);
fd.append("name", p.name);
fd.append("region", p.region);
fd.append("address", p.address);
fd.append("phone", p.phone);
fd.append("whatsapp", p.whatsapp);
if (p.imageFile) fd.append("image", p.imageFile);
return fd;
}

function send(payload) {
const controller = typeof AbortController === "function" ? new AbortController() : null;
const timer = controller ? window.setTimeout(() => controller.abort(), CONFIG.TIMEOUT_MS) : null;

return ensureCsrfCookie(false)
.then(() => {
    const headers = { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" };
    const xsrf = getXsrfToken();
    if (xsrf) headers["X-XSRF-TOKEN"] = xsrf;
    return fetch(API_BASE + "/places", {
    method: "POST",
    headers: headers,
    body: buildFormData(payload),
    credentials: "same-origin",
    cache: "no-store",
    signal: controller ? controller.signal : undefined,
    });
})
.then(
    (response) =>
    response.json().then(
        (body) => ({ status: response.status, payload: body }),
        () => ({ status: response.status, payload: {} })
    ),
    () => ({ status: 0, payload: {} })
)
.then((res) => {
    window.clearTimeout(timer);
    return res;
});
}

function fetchMine() {
const controller = typeof AbortController === "function" ? new AbortController() : null;
const timer = controller ? window.setTimeout(() => controller.abort(), CONFIG.TIMEOUT_MS) : null;

return fetch(API_BASE + "/places/mine", {
method: "GET",
headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
credentials: "same-origin",
cache: "no-store",
signal: controller ? controller.signal : undefined,
})
.then(
    (response) =>
    response.json().then(
        (body) => ({ status: response.status, payload: body }),
        () => ({ status: response.status, payload: {} })
    ),
    () => ({ status: 0, payload: {} })
)
.then((res) => {
    window.clearTimeout(timer);
    return res;
});
}

return {
submit: function (payload) {
return send(payload)
    .then((res) => {
    if (res.status === 419) return ensureCsrfCookie(true).then(() => send(payload));
    return res;
    })
    .then(toResult);
},

getMine: function () {
return fetchMine().then(mineToResult);
},
};
}

const driver = createLiveDriver();

window.GMAddStoreApi = Object.freeze({
mode: "live",
submit: driver.submit,
getMine: driver.getMine,
});
})();