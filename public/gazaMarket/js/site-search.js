'use strict';
/*
 * بحث الناف بار الموحد: محلات، أصناف وخدمات، أسعار السوق، وإعلانات.
 * البيانات من GET /api/search، والروابط جاهزة من السيرفر. كل النصوص بتنعرض بـ textContent.
 * الضغط على سعر بيفتح نافذة فيها أسعار المنتج بكل المتاجر (GET /api/products/{id}/prices?sort=cheapest):
 * الأرخص أولاً من كل الأسعار المعتمدة، مع عنوان المتجر، ورابط صفحة المحل لو السعر مربوط بمحل مسجّل.
 * على الجوال: أيقونة بحث بالناف بار بجانب زر القائمة، بتفتح شريط بحث بعرض الشاشة.
 */
(function () {
var CONFIG = Object.assign({ API_BASE: '/api', TIMEOUT_MS: 15000, CREDENTIALS: 'same-origin' }, window.GM_CONFIG || {});
var API_BASE = String(CONFIG.API_BASE).replace(/\/+$/, '');

var SELECTOR = 'input.search-input';
var DELAY_MS = 300;
var MIN_CHARS = 2;
var MAX_CHARS = 50;
var MODAL_LIMIT = 50;
var SVG_NS = 'http://www.w3.org/2000/svg';

function isEnglish() {
return document.documentElement.lang === 'en';
}

function text(ar, en) {
return isEnglish() ? en : ar;
}

function pickLang(obj, arKey, enKey) {
if (!obj) return '';
var ar = obj[arKey];
var en = obj[enKey];
return (isEnglish() ? en || ar : ar || en) || '';
}

function money(value) {
var num = Number(value);
if (!isFinite(num)) return '';
return '\u20AA' + (+num.toFixed(2)).toLocaleString('en-US');
}

// روابط من نفس الموقع فقط (مسار يبدأ بـ / وليس //)
function safeUrl(url) {
return typeof url === 'string' && url.charAt(0) === '/' && url.charAt(1) !== '/' ? url : null;
}

function safeImage(url) {
if (typeof url !== 'string' || !url) return null;
if (url.charAt(0) === '/' && url.charAt(1) !== '/') return url;
return /^https?:\/\//i.test(url) ? url : null;
}

function debounce(fn, wait) {
var timer = null;
function debounced() {
    var ctx = this;
    var args = arguments;
    clearTimeout(timer);
    timer = setTimeout(function () {
    timer = null;
    fn.apply(ctx, args);
    }, wait);
}
debounced.cancel = function () {
    clearTimeout(timer);
    timer = null;
};
return debounced;
}

function el(tag, className, content) {
var node = document.createElement(tag);
if (className) node.className = className;
if (content !== undefined && content !== null) node.textContent = content;
return node;
}

/* ---------- أيقونات (Lucide-style، stroke) ---------- */
var ICON_PATHS = {
store: ['M3 9h18l-1.5-5h-15z', 'M4 9v11h16V9', 'M9 20v-6h6v6'],
tag: ['M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z', 'M7.5 7.5h.01'],
trend: ['M3 17l6-6 4 4 8-8', 'M15 7h6v6'],
megaphone: ['M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z', 'M15 9a4 4 0 0 1 0 6', 'M18 6a8 8 0 0 1 0 12'],
alert: ['M12 8v4', 'M12 16h.01', 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z'],
x: ['M18 6 6 18', 'm6 6 12 12']
};

function icon(name) {
var svg = document.createElementNS(SVG_NS, 'svg');
svg.setAttribute('viewBox', '0 0 24 24');
svg.setAttribute('width', '18');
svg.setAttribute('height', '18');
svg.setAttribute('fill', 'none');
svg.setAttribute('stroke', 'currentColor');
svg.setAttribute('stroke-width', '2');
svg.setAttribute('stroke-linecap', 'round');
svg.setAttribute('stroke-linejoin', 'round');
svg.setAttribute('aria-hidden', 'true');
svg.setAttribute('focusable', 'false');
(ICON_PATHS[name] || []).forEach(function (d) {
    var path = document.createElementNS(SVG_NS, 'path');
    path.setAttribute('d', d);
    svg.appendChild(path);
});
return svg;
}

/* ---------- أنماط ---------- */
function injectStyles() {
if (document.getElementById('gm-ssearch-style')) return;
var style = document.createElement('style');
style.id = 'gm-ssearch-style';
style.textContent =
    '.gm-ss-panel{position:absolute;top:calc(100% + 6px);inset-inline-start:0;z-index:1080;width:min(420px,92vw);max-height:min(70vh,520px);' +
    'overflow-y:auto;overscroll-behavior:contain;padding:6px;background:#fff;color:#212529;border:1px solid rgba(0,0,0,.12);' +
    'border-radius:14px;box-shadow:0 12px 32px rgba(0,0,0,.14);text-align:start}' +
    '.gm-ss-panel[hidden]{display:none}' +
    '.gm-ss-head{margin:0;padding:8px 10px 4px;font-size:.74rem;font-weight:700;letter-spacing:.02em;opacity:.6}' +
    '.gm-ss-item{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;color:inherit;text-decoration:none;cursor:pointer;' +
    'width:100%;border:0;background:transparent;font:inherit;text-align:start}' +
    '.gm-ss-item:hover,.gm-ss-item.is-active{background:rgba(56,102,223,.09);color:inherit}' +
    '.gm-ss-ico{flex:0 0 36px;width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;overflow:hidden;' +
    'background:rgba(56,102,223,.1);color:var(--blue,#3866df)}' +
    '.gm-ss-ico img{width:100%;height:100%;object-fit:cover}' +
    '.gm-ss-body{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;gap:1px}' +
    '.gm-ss-name{font-weight:600;font-size:.92rem;line-height:1.3;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}' +
    '.gm-ss-meta{font-size:.78rem;opacity:.7;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}' +
    '.gm-ss-price{flex:0 0 auto;font-weight:700;font-size:.88rem;color:var(--blue,#3866df);white-space:nowrap;direction:ltr}' +
    '.gm-ss-state{display:flex;align-items:center;justify-content:center;gap:8px;padding:18px 12px;font-size:.88rem;opacity:.8;text-align:center}' +
    '.gm-ss-retry{border:1px solid currentColor;background:transparent;color:inherit;border-radius:8px;padding:3px 10px;font:inherit;font-size:.82rem;cursor:pointer}' +
    '.gm-ss-spin{width:16px;height:16px;border-radius:50%;border:2px solid rgba(56,102,223,.25);border-top-color:var(--blue,#3866df);animation:gm-ss-rot .7s linear infinite}' +
    '@keyframes gm-ss-rot{to{transform:rotate(360deg)}}' +
    '@media (prefers-reduced-motion:reduce){.gm-ss-spin{animation-duration:2s}}' +
    '@media (max-width:575.98px){.gm-ss-panel{position:fixed;inset-inline:8px;width:auto;max-height:60vh}}' +
    '.gm-ss-backdrop{position:fixed;inset:0;z-index:1090;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.45)}' +
    '.gm-ss-modal{width:min(460px,100%);max-height:min(80vh,620px);display:flex;flex-direction:column;background:#fff;color:#212529;border-radius:16px;' +
    'box-shadow:0 20px 50px rgba(0,0,0,.25);overflow:hidden}' +
    '.gm-ss-modal-head{display:flex;align-items:flex-start;gap:10px;padding:14px 16px;border-bottom:1px solid rgba(0,0,0,.08)}' +
    '.gm-ss-modal-title{margin:0;font-size:1.02rem;font-weight:700;line-height:1.35}' +
    '.gm-ss-modal-sub{margin:2px 0 0;font-size:.8rem;opacity:.7}' +
    '.gm-ss-close{margin-inline-start:auto;flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border:0;' +
    'border-radius:8px;background:transparent;color:inherit;cursor:pointer}' +
    '.gm-ss-close:hover,.gm-ss-close:focus-visible{background:rgba(0,0,0,.08);outline:none}' +
    '.gm-ss-modal-body{overflow-y:auto;padding:6px 8px 10px}' +
    '.gm-ss-row{display:flex;align-items:center;gap:10px;padding:9px 8px;border-radius:10px}' +
    '.gm-ss-row+.gm-ss-row{border-top:1px solid rgba(0,0,0,.06)}' +
    '.gm-ss-row.is-best .gm-ss-price{color:#16794c}' +
    '.gm-ss-badge{display:inline-block;margin-inline-start:6px;padding:1px 7px;border-radius:999px;font-size:.68rem;font-weight:700;background:rgba(22,121,76,.12);color:#16794c}' +
    '.gm-ss-note{padding:8px 10px;font-size:.76rem;opacity:.65;text-align:center}' +
    'a.gm-ss-row-link{color:inherit;text-decoration:none;cursor:pointer}' +
    'a.gm-ss-row-link:hover,a.gm-ss-row-link:focus-visible{background:rgba(56,102,223,.09);outline:none}' +
    '.gm-ss-tag{display:inline-block;margin-inline-start:6px;padding:1px 7px;border-radius:999px;font-size:.68rem;font-weight:700;background:rgba(56,102,223,.12);color:var(--blue,#3866df)}' +
    '.gm-nav-tools{gap:2px;margin-inline-start:auto}' +
    '.gm-msearch-btn{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border:0;border-radius:10px;background:transparent;color:inherit;cursor:pointer}' +
    '.gm-msearch-btn:focus-visible{outline:2px solid var(--blue,#3866df);outline-offset:1px}' +
    '.gm-msearch-btn[aria-expanded="true"] .gm-ms-open{display:none!important}' +
    '.gm-msearch-btn[aria-expanded="true"] .gm-ms-close{display:block!important}' +
    '.gm-msearch{flex:0 0 100%;width:100%;padding:8px 0 4px}' +
    '.gm-msearch[hidden]{display:none}' +
    '.gm-msearch-form{position:relative;width:100%;margin:0}' +
    'body.dark-mode .gm-ss-panel,body.dark-mode .gm-ss-modal{background:#1f2328;color:#e6e6e6;border-color:rgba(255,255,255,.14)}' +
    'body.dark-mode .gm-ss-item:hover,body.dark-mode .gm-ss-item.is-active{background:rgba(143,176,255,.14)}' +
    'body.dark-mode .gm-ss-ico{background:rgba(143,176,255,.14);color:#8fb0ff}' +
    'body.dark-mode .gm-ss-price{color:#8fb0ff}' +
    'body.dark-mode .gm-ss-modal-head{border-color:rgba(255,255,255,.12)}' +
    'body.dark-mode .gm-ss-row+.gm-ss-row{border-color:rgba(255,255,255,.08)}' +
    'body.dark-mode .gm-ss-close:hover,body.dark-mode .gm-ss-close:focus-visible{background:rgba(255,255,255,.1)}' +
    'body.dark-mode .gm-ss-row.is-best .gm-ss-price{color:#5fd39a}' +
    'body.dark-mode .gm-ss-badge{background:rgba(95,211,154,.16);color:#5fd39a}' +
    'body.dark-mode a.gm-ss-row-link:hover,body.dark-mode a.gm-ss-row-link:focus-visible{background:rgba(143,176,255,.14)}' +
    'body.dark-mode .gm-ss-tag{background:rgba(143,176,255,.16);color:#8fb0ff}';
document.head.appendChild(style);
}

/* ---------- الطلبات ---------- */
function request(path, signal) {
var timeoutController = typeof AbortController === 'function' ? new AbortController() : null;
var timer = timeoutController ? setTimeout(function () { timeoutController.abort(); }, CONFIG.TIMEOUT_MS) : null;

if (signal && timeoutController) {
    signal.addEventListener('abort', function () { timeoutController.abort(); });
}

return fetch(API_BASE + path, {
    method: 'GET',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    credentials: CONFIG.CREDENTIALS,
    signal: timeoutController ? timeoutController.signal : undefined,
})
    .then(function (res) {
    if (!res.ok) {
        var err = new Error('HTTP ' + res.status);
        err.status = res.status;
        throw err;
    }
    return res.json();
    })
    .then(
    function (json) { if (timer) clearTimeout(timer); return json; },
    function (err) { if (timer) clearTimeout(timer); throw err; }
    );
}

/* ---------- نصوص العرض ---------- */
var TYPE_LABELS = {
restaurant: ['مطعم', 'Restaurant'],
cafe: ['كافيه', 'Cafe'],
'restaurant-cafe': ['مطعم وكافيه', 'Restaurant & cafe'],
workspace: ['مساحة عمل', 'Workspace'],
store: ['متجر', 'Store']
};

var KIND_LABELS = {
menu: ['صنف', 'Menu item'],
product: ['منتج', 'Product'],
service: ['خدمة', 'Service']
};

function typeLabel(type) {
var pair = TYPE_LABELS[type];
return pair ? text(pair[0], pair[1]) : '';
}

function sizeText(item) {
var qty = Number(item.quantity);
var parts = [];
if (isFinite(qty) && item.quantity !== null && item.quantity !== undefined && item.quantity !== '') parts.push(String(+qty.toFixed(2)));
var unit = pickLang(item.unit, 'name_ar', 'name_en');
if (unit) parts.push(unit);
return parts.join(' ');
}

function productTitle(item) {
var name = pickLang(item, 'name_ar', 'name_en');
var size = sizeText(item);
return size ? name + ' (' + size + ')' : name;
}

function joinMeta(parts) {
return parts.filter(Boolean).join(' \u00B7 ');
}

/* ---------- بناء النتائج ---------- */
function thumb(iconName, imageUrl) {
var box = el('span', 'gm-ss-ico');
var src = safeImage(imageUrl);
if (src) {
    var img = document.createElement('img');
    img.alt = '';
    img.loading = 'lazy';
    img.decoding = 'async';
    img.addEventListener('error', function () {
    box.textContent = '';
    box.appendChild(icon(iconName));
    });
    img.src = src;
    box.appendChild(img);
} else {
    box.appendChild(icon(iconName));
}
return box;
}

function rowShell(node, iconName, imageUrl, name, meta, price) {
node.classList.add('gm-ss-item');
node.setAttribute('role', 'option');
node.appendChild(thumb(iconName, imageUrl));
var body = el('span', 'gm-ss-body');
body.appendChild(el('span', 'gm-ss-name', name));
if (meta) body.appendChild(el('span', 'gm-ss-meta', meta));
node.appendChild(body);
if (price) node.appendChild(el('span', 'gm-ss-price', price));
return node;
}

function linkRow(url, iconName, imageUrl, name, meta, price) {
var a = document.createElement('a');
a.href = safeUrl(url) || '#';
return rowShell(a, iconName, imageUrl, name, meta, price);
}

var SECTIONS = [
{
    key: 'places',
    title: ['المحلات والأماكن', 'Places'],
    build: function (p) {
    return linkRow(p.url, 'store', p.logo, p.title,
        joinMeta([p.address, pickLang(p.area, 'name_ar', 'name_en'), typeLabel(p.place_type), pickLang(p.category, 'name_ar', 'name_en')]), '');
    }
},
{
    key: 'items',
    title: ['أصناف وخدمات المحلات', 'Items & services'],
    build: function (i) {
    var pair = KIND_LABELS[i.kind];
    var price = i.price !== null && i.price !== undefined ? (i.price_from ? text('من ', 'From ') : '') + money(i.price) : '';
    return linkRow(i.url, 'tag', null, i.title, joinMeta([i.place_name, i.place_address, pair ? text(pair[0], pair[1]) : '']), price);
    }
},
{
    key: 'prices',
    title: ['أسعار السوق', 'Market prices'],
    build: function (p) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.dataset.priceId = String(p.id);
    btn.dataset.title = productTitle(p);
    btn._gmPrice = p;
    var count = Number(p.prices_count) || 0;
    var meta = text('أقل سعر', 'Lowest price') + ' \u00B7 ' + count + ' ' + text('سعر', count === 1 ? 'price' : 'prices');
    return rowShell(btn, 'trend', null, productTitle(p), meta, money(p.min_price));
    }
},
{
    key: 'listings',
    title: ['إعلانات البيع والشراء', 'Buy & sell ads'],
    build: function (l) {
    return linkRow(l.url, 'megaphone', l.cover, l.title, pickLang(l.area, 'name_ar', 'name_en'), money(l.price));
    }
}
];

/* ---------- نافذة أسعار المنتج ---------- */
var modalState = null;

function closeModal() {
if (!modalState) return;
var state = modalState;
modalState = null;
if (state.controller) state.controller.abort();
document.removeEventListener('keydown', state.onKey, true);
if (state.node.parentNode) state.node.parentNode.removeChild(state.node);
if (state.returnFocus && document.contains(state.returnFocus)) state.returnFocus.focus();
}

function timeAgo(iso) {
var ms = Date.parse(iso);
if (!isFinite(ms) || typeof Intl === 'undefined' || !Intl.RelativeTimeFormat) return '';
var diff = Math.round((ms - Date.now()) / 1000);
var abs = Math.abs(diff);
var rtf = new Intl.RelativeTimeFormat(isEnglish() ? 'en' : 'ar', { numeric: 'auto' });
if (abs < 3600) return rtf.format(Math.round(diff / 60), 'minute');
if (abs < 86400) return rtf.format(Math.round(diff / 3600), 'hour');
if (abs < 2592000) return rtf.format(Math.round(diff / 86400), 'day');
return rtf.format(Math.round(diff / 2592000), 'month');
}

function openPriceModal(price, returnFocus) {
closeModal();
injectStyles();

var backdrop = el('div', 'gm-ss-backdrop');
var modal = el('div', 'gm-ss-modal');
modal.setAttribute('role', 'dialog');
modal.setAttribute('aria-modal', 'true');

var head = el('div', 'gm-ss-modal-head');
var titles = el('div');
var title = el('h2', 'gm-ss-modal-title', productTitle(price));
title.id = 'gm-ss-modal-title';
modal.setAttribute('aria-labelledby', title.id);
var sub = el('p', 'gm-ss-modal-sub', text('الأسعار بكل المتاجر', 'Prices across stores'));
titles.appendChild(title);
titles.appendChild(sub);

var close = el('button', 'gm-ss-close');
close.type = 'button';
close.setAttribute('aria-label', text('إغلاق', 'Close'));
close.appendChild(icon('x'));
head.appendChild(titles);
head.appendChild(close);

var body = el('div', 'gm-ss-modal-body');
modal.appendChild(head);
modal.appendChild(body);
backdrop.appendChild(modal);
document.body.appendChild(backdrop);

var controller = typeof AbortController === 'function' ? new AbortController() : null;

function onKey(e) {
    if (e.key === 'Escape') {
    e.stopPropagation();
    closeModal();
    } else if (e.key === 'Tab') {
    // التركيز بيدور داخل النافذة فقط (زر الإغلاق + روابط المحلات)
    var focusables = modal.querySelectorAll('a[href],button:not([disabled])');
    if (!focusables.length) return;
    var first = focusables[0];
    var last = focusables[focusables.length - 1];
    if (!modal.contains(document.activeElement)) {
        e.preventDefault();
        first.focus();
    } else if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
    }
    }
}

modalState = { node: backdrop, controller: controller, onKey: onKey, returnFocus: returnFocus };
document.addEventListener('keydown', onKey, true);
close.addEventListener('click', closeModal);
backdrop.addEventListener('mousedown', function (e) {
    if (e.target === backdrop) closeModal();
});
close.focus();

function showState(message, withRetry) {
    body.textContent = '';
    var box = el('div', 'gm-ss-state');
    if (message === null) {
    box.appendChild(el('span', 'gm-ss-spin'));
    box.appendChild(el('span', null, text('جاري التحميل...', 'Loading...')));
    } else {
    box.appendChild(el('span', null, message));
    if (withRetry) {
        var retry = el('button', 'gm-ss-retry', text('إعادة المحاولة', 'Retry'));
        retry.type = 'button';
        retry.addEventListener('click', load);
        box.appendChild(retry);
    }
    }
    body.appendChild(box);
}

function load() {
    showState(null);
    request('/products/' + encodeURIComponent(price.id) + '/prices?sort=cheapest&limit=' + MODAL_LIMIT, controller ? controller.signal : undefined).then(
    function (json) {
        if (!modalState || modalState.node !== backdrop) return;
        var rows = json && Array.isArray(json.data) ? json.data.slice() : [];
        if (!rows.length) {
        showState(text('ما في أسعار لهذا المنتج', 'No prices for this product'), false);
        return;
        }
        rows.sort(function (a, b) { return Number(a.price) - Number(b.price); });
        var total = Number(json.total) || rows.length;
        sub.textContent = text('أقل سعر ', 'Lowest ') + money(rows[0].price) + ' \u00B7 ' + total + ' ' + text('سعر بكل المتاجر', 'prices across stores');

        body.textContent = '';
        rows.forEach(function (row, idx) {
        // لو السعر مربوط بمحل مسجّل، الصف كله رابط لصفحة المحل
        var placeLink = safeUrl(row.place_url);
        var item;
        if (placeLink) {
            item = document.createElement('a');
            item.href = placeLink;
            item.className = 'gm-ss-row gm-ss-row-link' + (idx === 0 ? ' is-best' : '');
        } else {
            item = el('div', 'gm-ss-row' + (idx === 0 ? ' is-best' : ''));
        }
        var info = el('div', 'gm-ss-body');
        var name = el('span', 'gm-ss-name', row.store_name || '');
        if (idx === 0) name.appendChild(el('span', 'gm-ss-badge', text('الأرخص', 'Cheapest')));
        if (placeLink) name.appendChild(el('span', 'gm-ss-tag', text('صفحة المحل', 'Store page')));
        info.appendChild(name);
        var meta = joinMeta([row.store_address, timeAgo(row.created_at)]);
        if (meta) info.appendChild(el('span', 'gm-ss-meta', meta));
        item.appendChild(info);
        item.appendChild(el('span', 'gm-ss-price', money(row.price)));
        body.appendChild(item);
        });

        if (json.has_more) {
        body.appendChild(el('div', 'gm-ss-note', text('عرض أرخص ' + rows.length + ' سعر', 'Showing the ' + rows.length + ' cheapest prices')));
        }
    },
    function (err) {
        if (err && err.name === 'AbortError' && (!modalState || modalState.node !== backdrop)) return;
        if (!modalState || modalState.node !== backdrop) return;
        showState(text('تعذّر تحميل الأسعار', 'Could not load prices'), true);
    }
    );
}

load();
}

/* ---------- ربط الحقل ---------- */
var uid = 0;

function attach(input) {
if (!input || input.dataset.gmSsearch === '1') return;
input.dataset.gmSsearch = '1';

var host = input.parentElement;
if (!host) return;
if (window.getComputedStyle(host).position === 'static') host.style.position = 'relative';

var panel = el('div', 'gm-ss-panel');
panel.id = 'gm-ssearch-' + (++uid);
panel.setAttribute('role', 'listbox');
panel.setAttribute('aria-label', text('نتائج البحث', 'Search results'));
panel.hidden = true;
host.appendChild(panel);

input.setAttribute('autocomplete', 'off');
input.setAttribute('role', 'combobox');
input.setAttribute('aria-autocomplete', 'list');
input.setAttribute('aria-controls', panel.id);
input.setAttribute('aria-expanded', 'false');

var controller = null;
var seq = 0;
var items = [];
var active = -1;

function setActive(index) {
    if (items[active]) {
    items[active].classList.remove('is-active');
    items[active].removeAttribute('aria-selected');
    }
    active = index;
    if (items[active]) {
    items[active].classList.add('is-active');
    items[active].setAttribute('aria-selected', 'true');
    if (!items[active].id) items[active].id = panel.id + '-opt-' + active;
    input.setAttribute('aria-activedescendant', items[active].id);
    if (items[active].scrollIntoView) items[active].scrollIntoView({ block: 'nearest' });
    } else {
    input.removeAttribute('aria-activedescendant');
    }
}

function show() {
    // على الموبايل القائمة fixed بعرض الشاشة، فبنحط أعلاها تحت الحقل
    if (window.innerWidth < 576) panel.style.top = Math.round(host.getBoundingClientRect().bottom + 6) + 'px';
    else panel.style.top = '';
    panel.hidden = false;
    input.setAttribute('aria-expanded', 'true');
}

function hide() {
    panel.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
    items = [];
    active = -1;
}

function cancelPending() {
    seq++;
    if (controller) {
    controller.abort();
    controller = null;
    }
}

function showState(message, kind, onRetry) {
    panel.textContent = '';
    items = [];
    active = -1;
    var box = el('div', 'gm-ss-state');
    box.setAttribute('role', 'status');
    if (kind === 'loading') box.appendChild(el('span', 'gm-ss-spin'));
    if (kind === 'error') box.appendChild(icon('alert'));
    box.appendChild(el('span', null, message));
    if (onRetry) {
    var retry = el('button', 'gm-ss-retry', text('إعادة المحاولة', 'Retry'));
    retry.type = 'button';
    retry.addEventListener('mousedown', function (e) { e.preventDefault(); });
    retry.addEventListener('click', onRetry);
    box.appendChild(retry);
    }
    panel.appendChild(box);
    show();
}

function render(data) {
    panel.textContent = '';
    items = [];
    active = -1;
    var any = false;

    SECTIONS.forEach(function (section) {
    var rows = Array.isArray(data[section.key]) ? data[section.key] : [];
    if (!rows.length) return;
    any = true;
    var head = el('p', 'gm-ss-head', text(section.title[0], section.title[1]));
    head.setAttribute('role', 'presentation');
    panel.appendChild(head);
    rows.forEach(function (row) {
        var node = section.build(row);
        panel.appendChild(node);
        items.push(node);
    });
    });

    if (!any) {
    showState(text('ما في نتائج', 'No results'), 'empty');
    return;
    }
    show();
}

function run() {
    var q = input.value.trim();
    if (q.length < MIN_CHARS) {
    hide();
    return;
    }
    q = q.slice(0, MAX_CHARS);

    cancelPending();
    var mine = seq;
    controller = typeof AbortController === 'function' ? new AbortController() : null;
    showState(text('جاري البحث...', 'Searching...'), 'loading');

    request('/search?q=' + encodeURIComponent(q), controller ? controller.signal : undefined).then(
    function (json) {
        if (mine !== seq) return;
        controller = null;
        render(json && json.data ? json.data : {});
    },
    function (err) {
        if (mine !== seq) return;
        controller = null;
        // أي فشل هون (حتى انتهاء المهلة) خطأ حقيقي، لأن إلغاءنا بيرفع seq قبل ما يوصل
        var message = err && err.status === 429
        ? text('طلبات كثيرة، جرّب بعد شوي', 'Too many requests, try again shortly')
        : text('تعذّر البحث', 'Search failed');
        showState(message, 'error', run);
    }
    );
}

var debouncedRun = debounce(run, DELAY_MS);

input.addEventListener('input', function () {
    if (input.value.trim().length < MIN_CHARS) {
    debouncedRun.cancel();
    cancelPending();
    hide();
    return;
    }
    debouncedRun();
});

input.addEventListener('focus', function () {
    if (panel.childNodes.length && input.value.trim().length >= MIN_CHARS) show();
});

input.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
    debouncedRun.cancel();
    cancelPending();
    hide();
    return;
    }
    if (panel.hidden || !items.length) return;

    if (e.key === 'ArrowDown') {
    e.preventDefault();
    setActive(active + 1 >= items.length ? 0 : active + 1);
    } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    setActive(active <= 0 ? items.length - 1 : active - 1);
    } else if (e.key === 'Enter' && items[active]) {
    e.preventDefault();
    items[active].click();
    }
});

var form = input.closest ? input.closest('form') : null;
if (form) {
    form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (active >= 0) return;
    debouncedRun.cancel();
    run();
    });
}

panel.addEventListener('mousedown', function (e) {
    // خلّي التركيز بالحقل عشان ما يسكّر blur القائمة قبل الضغطة
    e.preventDefault();
});

panel.addEventListener('click', function (e) {
    var node = e.target.closest ? e.target.closest('.gm-ss-item') : null;
    if (!node) return;
    if (node._gmPrice) {
    e.preventDefault();
    hide();
    openPriceModal(node._gmPrice, input);
    return;
    }
    hide();
});

document.addEventListener('mousedown', function (e) {
    if (!host.contains(e.target)) hide();
});

input.addEventListener('blur', function () {
    setTimeout(function () {
    if (document.activeElement !== input && !modalState) hide();
    }, 150);
});
}

/* ---------- بحث الجوال: أيقونة بالناف بار بتفتح شريط بحث بعرض الشاشة ---------- */
function initMobileToggle() {
var btn = document.getElementById('gmMobileSearchBtn');
var bar = document.getElementById('gmMobileSearch');
if (!btn || !bar || btn.dataset.gmBound === '1') return;
btn.dataset.gmBound = '1';
var field = bar.querySelector('input');

function setOpen(open) {
    bar.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && field) field.focus();
}

btn.addEventListener('click', function () {
    setOpen(bar.hidden);
});

bar.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !bar.hidden) {
    setOpen(false);
    btn.focus();
    }
});
}

function init() {
injectStyles();
Array.prototype.forEach.call(document.querySelectorAll(SELECTOR), attach);
initMobileToggle();
}

window.GMSiteSearch = { init: init };

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
})();