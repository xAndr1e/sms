// ─── Department Select Helper (exported for role.js and position.js) ──────────

export function getFreshDepartmentSelect() {
  const departmentSelect = document.getElementById('department');
  if (!departmentSelect) return null;

  if (departmentSelect.dataset.init) return departmentSelect;

  const fresh = departmentSelect.cloneNode(true);
  fresh.dataset.init = 'true';
  departmentSelect.parentNode.replaceChild(fresh, departmentSelect);
  return fresh;
}

// ─── Page scope ───────────────────────────────────────────────────────────────
// Bawat page ay may sariling AbortController (window.__pageAbort). Kapag lumipat ng
// module, ina-abort ito, kaya nawawala lahat ng document/window listener na nilagay
// ng lumang page gamit ang { signal: window.__pageAbort.signal }. Ito ang pumipigil
// sa pag-ipon ng listeners (sanhi ng pagbagal pagkatapos ng ilang lipat).

function startNewPageScope() {
  try { if (window.__pageAbort) window.__pageAbort.abort(); } catch (e) { /* ignore */ }
  window.__pageAbort = new AbortController();
}
if (!window.__pageAbort) window.__pageAbort = new AbortController();

// ─── Main ─────────────────────────────────────────────────────────────────────

const DEFAULT_PAGE = 'dashboard-overview';
const REQUEST_TIMEOUT_MS = 30000;

function currentPageName() {
  return new URL(location.href).searchParams.get('page') || DEFAULT_PAGE;
}

function init() {

  const loadedExternal = new Set();

  // I-execute ang lahat ng <script> sa loob ng bagong content.
  // (Hindi pinapatakbo ng browser ang <script> na nilagay gamit ang innerHTML.)
  // Sunud-sunod para tama ang order (external muna bago ang inline na gumagamit nito).
  function runScripts(container) {
    const scripts = Array.from(container.querySelectorAll('script'));

    return scripts.reduce(function (chain, old) {
      return chain.then(function () {
        return new Promise(function (resolve) {
          const src = old.getAttribute('src');

          // Huwag nang i-load ulit ang external library na na-load na
          if (src && loadedExternal.has(src)) { old.remove(); resolve(); return; }

          const s = document.createElement('script');
          Array.from(old.attributes).forEach(function (a) { s.setAttribute(a.name, a.value); });

          if (src) {
            let done = false;
            const finish = function () { if (!done) { done = true; resolve(); } };
            s.async  = false;
            s.onload  = function () { loadedExternal.add(src); finish(); };
            s.onerror = function () { console.error('Script failed to load:', src); finish(); };
            // Huwag hayaang ma-stuck ang page kapag mabagal / blocked ang CDN
            setTimeout(finish, 8000);
            old.replaceWith(s);
          } else {
            s.textContent = old.textContent;
            try { old.replaceWith(s); } catch (err) { console.error('Inline script error', err); }
            resolve();
          }
        });
      });
    }, Promise.resolve());
  }

  // ─── UI helpers ──────────────────────────────────────────────────────────────

  function showPageError(message) {
    const old = document.getElementById('pageSwitchError');
    if (old) old.remove();

    const el = document.createElement('div');
    el.id = 'pageSwitchError';
    el.setAttribute('role', 'alert');
    el.style.cssText =
      'position:fixed;top:70px;right:20px;z-index:10001;background:#dc3545;color:#fff;' +
      'padding:12px 18px;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,.25);' +
      'font-size:14px;max-width:340px;cursor:pointer;';
    el.textContent = message;
    el.addEventListener('click', function () { el.remove(); });
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 6000);
  }

  function setLoading(container, on) {
    container.style.transition = 'opacity .15s';
    container.style.opacity = on ? '0.55' : '';
    container.style.pointerEvents = on ? 'none' : '';
    container.setAttribute('aria-busy', on ? 'true' : 'false');
  }

  // ─── Page Fetching ───────────────────────────────────────────────────────────

  let requestId = 0;         // para hindi mag-overwrite ang lumang response kapag mabilis ang click
  let inflight  = null;      // AbortController ng kasalukuyang request

  /**
   * @param {string} page            pangalan ng page
   * @param {object} [opts]
   * @param {boolean} [opts.push]    mag-pushState? (default true)
   * @param {URLSearchParams} [opts.params]  dagdag na query (hal. q, p, status)
   * @param {string} [opts.method]   GET (default) o POST
   * @param {FormData} [opts.body]   para sa POST
   */
  function fetchPage(page, opts) {
    opts = opts || {};
    const push   = opts.push !== false;
    const method = (opts.method || 'GET').toUpperCase();

    const container = document.querySelector('main .container') || document.querySelector('.container');
    if (!container) return Promise.resolve();

    const params = new URLSearchParams(opts.params ? opts.params.toString() : '');
    params.set('page', page);

    const myRequest = ++requestId;

    // Kanselahin ang naunang request na hindi pa tapos
    if (inflight) { try { inflight.abort(); } catch (e) { /* ignore */ } }
    const ctrl = new AbortController();
    inflight = ctrl;
    const timer = setTimeout(function () { ctrl.abort(); }, REQUEST_TIMEOUT_MS);

    setLoading(container, true);

    const init = { credentials: 'same-origin', cache: 'no-store', signal: ctrl.signal, method: method };
    if (method !== 'GET' && method !== 'HEAD' && opts.body) init.body = opts.body;

    return fetch(window.CLINIC_BASE + '/page-loader.php?' + params.toString(), init)
      .then(function (response) {
        const rendered = response.headers.get('X-Rendered-Page');

        // Walang X-Rendered-Page = hindi galing sa page-loader (hal. na-redirect sa login
        // o expired ang session). Mag-full page load para tama ang gawin ng server.
        if (!rendered && (response.ok || response.redirected)) {
          if (myRequest === requestId) window.location.href = '?' + params.toString();
          return null;
        }
        if (!response.ok || !rendered) throw new Error('HTTP ' + response.status);

        return response.text().then(function (html) {
          return { html: html, rendered: rendered };
        });
      })
      .then(function (result) {
        if (!result || myRequest !== requestId) return; // may mas bago nang request

        startNewPageScope();                 // tanggalin ang listeners ng lumang page
        container.innerHTML = result.html;
        updateActiveLink(result.rendered);

        params.set('page', result.rendered);
        // Para sa POST: huwag nang i-push (nasa parehong page pa rin tayo)
        if (push && method === 'GET') {
          history.pushState({ page: result.rendered }, '', '?' + params.toString());
        }

        window.scrollTo(0, 0);

        return runScripts(container).then(function () {
          window.dispatchEvent(new CustomEvent('page:loaded', { detail: { page: result.rendered } }));
        });
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return; // sinadyang kanselahin
        console.error('Page switch failed', err);
        if (myRequest === requestId) showPageError('Hindi ma-load ang page. Subukan ulit.');
      })
      .then(function () {
        clearTimeout(timer);
        if (myRequest === requestId) {
          setLoading(container, false);
          inflight = null;
        }
      });
  }

  // ─── Active Link ─────────────────────────────────────────────────────────────

  function updateActiveLink(page) {
    const a = document.querySelector('.sidebar [data-page="' + page + '"]');
    if (!a) return;                       // hal. 'dashboard-overview' alias: iwan ang galing sa server
    document.querySelectorAll('.sidebar .menu-link, .sidebar .active-menu-link').forEach(function (el) {
      el.className = 'menu-link';
    });
    a.className = 'active-menu-link';
  }

  // ─── Sidebar Click Intercept ──────────────────────────────────────────────────
  // Sidebar lang (hindi ang lahat ng a[data-page], para hindi masagasaan ang
  // pagination links ng mga page).

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const target = e.target && e.target.closest ? e.target : null;
    if (!target) return;

    const nav = target.closest('.sidebar a[data-page]');
    if (nav) {
      e.preventDefault();
      fetchPage(nav.getAttribute('data-page'));
      return;
    }

    // Pagination / link na may ?page=... sa loob ng content (hal. Medication Inventory)
    const link = target.closest('main a.page-link[href^="?"]');
    if (link) {
      const q = new URLSearchParams(link.getAttribute('href'));
      const page = q.get('page') || currentPageName();
      q.delete('page');
      e.preventDefault();
      fetchPage(page, { params: q });
    }
  });

  // ─── Forms (opt-in: lagyan ng data-spa-form) ──────────────────────────────────
  // Dati, lahat ng form ay ni-clone at pinipigilan ang submit. Nagdulot ito ng
  // double-submit sa mga form na may sariling JS handler at error sa GET forms.
  // Ngayon, delegated at opt-in na lang.

  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!form || !form.matches || !form.matches('form[data-spa-form]')) return;
    if (e.defaultPrevented) return;          // hal. cancel sa confirm()
    e.preventDefault();

    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    const page   = currentPageName();

    if (method === 'GET') {
      const params = new URLSearchParams(new FormData(form));
      params.delete('page');
      fetchPage(page, { params: params });
      return;
    }

    let data;
    try { data = new FormData(form, e.submitter || undefined); }
    catch (err) { data = new FormData(form); }

    // Panatilihin ang kasalukuyang query (q, status, p) sa POST
    const params = new URLSearchParams(location.search);
    params.delete('page');
    fetchPage(page, { method: 'POST', body: data, params: params, push: false });
  });

  // ─── Back / Forward ───────────────────────────────────────────────────────────

  window.addEventListener('popstate', function () {
    const params = new URLSearchParams(location.search);
    const page = params.get('page') || DEFAULT_PAGE;
    params.delete('page');
    fetchPage(page, { push: false, params: params });
  });

  // ─── Initial Load ─────────────────────────────────────────────────────────────

  updateActiveLink(currentPageName());
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
