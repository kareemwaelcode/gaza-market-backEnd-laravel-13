(function () {
  'use strict';

  var CONFIG = {
    BASE_URL: '/api/dashboard',
    CSRF_URL: '/api/auth/me',
    TIMEOUT_MS: 15000,
    GET_RETRY_DELAY_MS: 400
  };

  var SAFE_ID_RE = /^[A-Za-z0-9_-]{1,64}$/;
  var TABLE_NAME_MAX = 40;
  var DEFAULT_LIMIT = 20;
  var MAX_LIMIT = 50;
  var TABLE_STATUSES = ['available', 'occupied'];
  var RESERVATION_TARGETS = ['confirmed', 'cancelled'];
  var RESERVATION_FILTERS = ['pending', 'confirmed', 'cancelled'];
  var SEARCH_MAX = 80;

  function ok(data) {
    return { ok: true, data: data || {} };
  }

  function fail(code, data) {
    return { ok: false, code: code, data: data || {} };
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

  function isSafeId(value) {
    return typeof value === 'string' && SAFE_ID_RE.test(value);
  }

  function toInt(value) {
    var n = Number(value);
    return isFinite(n) ? Math.floor(n) : NaN;
  }

  function limitOrNull(value) {
    if (value === null || value === undefined || value === '') return null;
    var n = toInt(value);
    return isFinite(n) && n >= 0 ? n : null;
  }

  function countOf(value) {
    var n = toInt(value);
    return isFinite(n) && n > 0 ? n : 0;
  }

  function normalizeTable(raw) {
    if (!raw || !isSafeId(String(raw.id)) || typeof raw.name !== 'string' || !raw.name.trim()) return null;
    var seats = toInt(raw.seats);
    return {
      id: String(raw.id),
      name: raw.name.trim().slice(0, TABLE_NAME_MAX),
      seats: isFinite(seats) && seats >= 1 ? seats : null,
      status: raw.status === 'occupied' ? 'occupied' : 'available'
    };
  }

  function toIso(value) {
    if (value === null || value === undefined || value === '') return '';
    var d = new Date(value);
    return isNaN(d.getTime()) ? '' : d.toISOString();
  }

  function normalizeReservation(raw) {
    if (!raw || !isSafeId(String(raw.id)) || typeof raw.name !== 'string') return null;
    var people = toInt(raw.peopleCount);
    var table = null;
    if (raw.table && isSafeId(String(raw.table.id)) && typeof raw.table.name === 'string') {
      table = { id: String(raw.table.id), name: raw.table.name };
    }
    var status = raw.status === 'confirmed' || raw.status === 'cancelled' ? raw.status : 'pending';
    return {
      id: String(raw.id),
      name: raw.name,
      countryCode: String(raw.countryCode || '970'),
      whatsapp: String(raw.whatsapp || ''),
      datetime: toIso(raw.datetime),
      peopleCount: isFinite(people) && people >= 1 ? people : null,
      tableId: raw.tableId === null || raw.tableId === undefined || raw.tableId === '' ? null : String(raw.tableId),
      table: table,
      tableDeleted: raw.tableDeleted === true,
      note: typeof raw.note === 'string' ? raw.note : '',
      status: status,
      createdAt: toIso(raw.createdAt)
    };
  }

  function normalizeList(items, mapper) {
    var out = [];
    (Array.isArray(items) ? items : []).forEach(function (item) {
      var mapped = mapper(item);
      if (mapped) out.push(mapped);
    });
    return out;
  }

  function normalizeCursorMeta(meta) {
    var m = meta && typeof meta === 'object' ? meta : {};
    var next = m.next_cursor ? String(m.next_cursor) : null;
    var total = toInt(m.total);
    return {
      nextCursor: next,
      hasMore: !!m.has_more && !!next,
      total: isFinite(total) && total >= 0 ? total : null
    };
  }

  function validateTableInput(input, partial) {
    var src = input || {};
    var errors = {};
    var payload = {};

    if (!partial || src.name !== undefined) {
      var name = String(src.name === undefined || src.name === null ? '' : src.name).replace(/\s+/g, ' ').trim();
      if (!name) errors.name = 'required';
      else if (name.length > TABLE_NAME_MAX) errors.name = 'too_long';
      else payload.name = name;
    }

    if (!partial || src.seats !== undefined) {
      if (src.seats === null || src.seats === '' || src.seats === undefined) {
        payload.seats = null;
      } else {
        var seats = toInt(src.seats);
        if (!isFinite(seats) || seats < 1) errors.seats = 'invalid';
        else payload.seats = seats;
      }
    }

    if (!partial || src.status !== undefined) {
      var status = src.status === undefined ? 'available' : src.status;
      if (TABLE_STATUSES.indexOf(status) === -1) errors.status = 'invalid';
      else payload.status = status;
    }

    if (partial && !Object.keys(errors).length && !Object.keys(payload).length) errors.name = 'required';

    return Object.keys(errors).length ? { errors: errors, payload: null } : { errors: null, payload: payload };
  }

  function cleanListParams(params) {
    var p = params || {};
    var limit = toInt(p.limit);
    return {
      status: RESERVATION_FILTERS.indexOf(p.status) !== -1 ? p.status : '',
      q: String(p.q === undefined || p.q === null ? '' : p.q).replace(/\s+/g, ' ').trim().slice(0, SEARCH_MAX),
      cursor: p.cursor ? String(p.cursor) : '',
      limit: isFinite(limit) && limit >= 1 ? Math.min(limit, MAX_LIMIT) : DEFAULT_LIMIT
    };
  }

  function createLiveDriver() {
    var csrfPromise = null;

    function getXsrfToken() {
      var match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
      return match ? decodeURIComponent(match[1]) : null;
    }

    function ensureCsrfCookie(force) {
      if (!force && getXsrfToken()) return Promise.resolve();
      if (!csrfPromise) {
        csrfPromise = fetch(CONFIG.CSRF_URL, {
          method: 'GET',
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin',
          cache: 'no-store'
        }).then(function () {}, function () {}).then(function () { csrfPromise = null; });
      }
      return csrfPromise;
    }

    function send(method, path, body) {
      var controller = typeof AbortController === 'function' ? new AbortController() : null;
      var timer = controller
        ? window.setTimeout(function () { controller.abort(); }, CONFIG.TIMEOUT_MS)
        : null;

      return ensureCsrfCookie(false).then(function () {
        var headers = {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        };
        var lang = document.documentElement.getAttribute('lang');
        if (lang) headers['Accept-Language'] = lang;
        var init = {
          method: method,
          headers: headers,
          credentials: 'same-origin',
          cache: 'no-store',
          signal: controller ? controller.signal : undefined
        };
        if (method !== 'GET') {
          var xsrf = getXsrfToken();
          if (xsrf) headers['X-XSRF-TOKEN'] = xsrf;
          if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(body);
          }
        }
        return fetch(CONFIG.BASE_URL + path, init);
      }).then(function (response) {
        var retryAfter = parseInt(response.headers && response.headers.get ? response.headers.get('Retry-After') : '', 10);
        return response.json().then(
          function (payload) { return { status: response.status, payload: payload || {}, retryAfter: retryAfter }; },
          function () { return { status: response.status, payload: {}, retryAfter: retryAfter }; }
        );
      }).catch(function () {
        return { status: 0, payload: {}, retryAfter: NaN };
      }).then(function (result) {
        window.clearTimeout(timer);
        return result;
      });
    }

    function delay(ms) {
      return new Promise(function (resolve) { window.setTimeout(resolve, ms); });
    }

    function request(method, path, body) {
      return send(method, path, body).then(function (res) {
        if (res.status === 419 && method !== 'GET') {
          return ensureCsrfCookie(true).then(function () { return send(method, path, body); });
        }
        if (method === 'GET' && (res.status === 0 || res.status >= 500)) {
          return delay(CONFIG.GET_RETRY_DELAY_MS).then(function () { return send(method, path, body); });
        }
        return res;
      });
    }

    function toFailure(res) {
      var body = res.payload || {};
      var data = {
        reason: typeof body.code === 'string' ? body.code : '',
        message: typeof body.message === 'string' ? body.message : '',
        errors: res.status === 422 && body.errors && typeof body.errors === 'object' ? body.errors : null,
        retryAfter: isFinite(res.retryAfter) ? res.retryAfter : null
      };
      return fail(codeFromStatus(res.status), data);
    }

    function done(res, mapData) {
      if (res.status >= 200 && res.status < 300) {
        return ok(mapData ? mapData(res.payload || {}) : {});
      }
      return toFailure(res);
    }

    function query(params) {
      var q = new URLSearchParams();
      Object.keys(params).forEach(function (key) {
        if (params[key] !== '' && params[key] !== null && params[key] !== undefined) q.set(key, String(params[key]));
      });
      var s = q.toString();
      return s ? '?' + s : '';
    }

    function tableOnly(body) {
      var table = normalizeTable(body.data);
      return table ? { table: table } : null;
    }

    function reservationOnly(body) {
      var reservation = normalizeReservation(body.data);
      return reservation ? { reservation: reservation } : null;
    }

    function guarded(res, mapper) {
      if (res.status >= 200 && res.status < 300) {
        var mapped = mapper(res.payload || {});
        return mapped ? ok(mapped) : fail('SERVER', { reason: 'invalid_response' });
      }
      return toFailure(res);
    }

    return {
      tables: {
        list: function () {
          return request('GET', '/tables').then(function (res) {
            return guarded(res, function (body) {
              var meta = body.meta && typeof body.meta === 'object' ? body.meta : {};
              return {
                items: normalizeList(body.data, normalizeTable),
                meta: { limit: limitOrNull(meta.limit), used: countOf(meta.used), hidden: countOf(meta.hidden) }
              };
            });
          });
        },
        create: function (input) {
          var v = validateTableInput(input, false);
          if (v.errors) return Promise.resolve(fail('VALIDATION', { errors: v.errors, reason: '' }));
          return request('POST', '/tables', v.payload).then(function (res) { return guarded(res, tableOnly); });
        },
        update: function (id, input) {
          if (!isSafeId(id)) return Promise.resolve(fail('NOT_FOUND'));
          var v = validateTableInput(input, true);
          if (v.errors) return Promise.resolve(fail('VALIDATION', { errors: v.errors, reason: '' }));
          return request('PATCH', '/tables/' + encodeURIComponent(id), v.payload).then(function (res) { return guarded(res, tableOnly); });
        },
        remove: function (id) {
          if (!isSafeId(id)) return Promise.resolve(fail('NOT_FOUND'));
          return request('DELETE', '/tables/' + encodeURIComponent(id)).then(function (res) { return done(res); });
        }
      },

      reservations: {
        list: function (params) {
          var p = cleanListParams(params);
          return request('GET', '/reservations' + query(p)).then(function (res) {
            return guarded(res, function (body) {
              return { items: normalizeList(body.data, normalizeReservation), meta: normalizeCursorMeta(body.meta) };
            });
          });
        },
        summary: function () {
          return request('GET', '/reservations/summary').then(function (res) {
            return guarded(res, function (body) {
              var d = body.data && typeof body.data === 'object' ? body.data : {};
              return {
                pending: countOf(d.pending),
                confirmed: countOf(d.confirmed),
                total: countOf(d.total),
                limit: limitOrNull(d.limit),
                used: countOf(d.used),
                hidden: countOf(d.hidden)
              };
            });
          });
        },
        setStatus: function (id, status) {
          if (!isSafeId(id)) return Promise.resolve(fail('NOT_FOUND'));
          if (RESERVATION_TARGETS.indexOf(status) === -1) {
            return Promise.resolve(fail('VALIDATION', { errors: { status: 'invalid' }, reason: '' }));
          }
          return request('PATCH', '/reservations/' + encodeURIComponent(id), { status: status }).then(function (res) {
            return guarded(res, reservationOnly);
          });
        },
        remove: function (id) {
          if (!isSafeId(id)) return Promise.resolve(fail('NOT_FOUND'));
          return request('DELETE', '/reservations/' + encodeURIComponent(id)).then(function (res) { return done(res); });
        }
      }
    };
  }

  var driver = createLiveDriver();

  window.GMBookingApi = {
    mode: 'live',
    maxLimit: MAX_LIMIT,
    defaultLimit: DEFAULT_LIMIT,
    tables: driver.tables,
    reservations: driver.reservations
  };
})();