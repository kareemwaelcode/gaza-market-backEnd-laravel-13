// يحمّل public/gazaMarket/js/store-type-config.js داخل vm معزول ويطبع قواعده JSON.
// للاختبارات فقط (StoreTypeConfigParityTest): لا يعدّل أي ملف ولا يتصل بشبكة.
// الاستخدام: node store-type-config-dump.cjs <path-to-js> '<json array of store variants>'
'use strict';

const fs = require('fs');
const vm = require('vm');

const [, , jsPath, variantsArg] = process.argv;
const variants = JSON.parse(variantsArg || '[]');
const source = fs.readFileSync(jsPath, 'utf8');

// سياق جديد لكل قراءة: الملف يحتفظ بحالة المحل (placeState) بعد أول hydrateFromPlace.
function load() {
  const data = {};
  const sandbox = {
    localStorage: {
      getItem: (k) => (k in data ? data[k] : null),
      setItem: (k, v) => { data[k] = String(v); },
      removeItem: (k) => { delete data[k]; },
    },
    document: { addEventListener() {}, querySelector: () => null, body: {} },
    console,
  };
  sandbox.window = sandbox;
  vm.createContext(sandbox);
  vm.runInContext(source, sandbox, { filename: jsPath });

  return sandbox.window.GMStoreTypeConfig;
}

const out = { stores: {}, types: {} };

for (const variant of variants) {
  const api = load();
  api.hydrateFromPlace({ id: 1, type: 'store', variant, plan: 'free' });
  const c = api.getConfig('store');
  out.stores[variant] = {
    exists: c.variant === variant, // المفتاح غير المعروف يرجع general
    hasProducts: c.hasProducts,
    hasDiscounts: c.hasDiscounts,
    hasAppointments: c.hasAppointments,
    hasServiceItems: c.hasServiceItems,
    services: (c.services || []).map((svc) => svc.id), // مفاتيح الخدمات المتاحة (amenities)
    free: c.limits.free,
  };
}

const api = load();
for (const type of ['workspace', 'restaurant', 'cafe', 'restaurant-cafe']) {
  const limits = api.getConfig(type).limits;
  out.types[type] = { free: limits ? limits.free : null }; // workspace بلا limits في الـ JS
}

process.stdout.write(JSON.stringify(out));