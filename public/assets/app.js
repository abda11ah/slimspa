/* Minimal progressive enhancements; oat.ink components handle menus and uploads. */
(function () {
  'use strict';

  // Language selector dropdowns (dynamic locales) navigate on change and keep
  // the current path + query parameters, including after MuJS SPA navigation
  // (header/footer live outside #app and must be refreshed in place).
  function localeSwitchUrl(code, baseHref) {
    var url = new URL(baseHref || window.location.href, window.location.origin);
    url.searchParams.set('lang', code);
    return url.pathname + url.search;
  }

  function refreshLanguageSelectors(baseHref) {
    document.querySelectorAll('[data-language-switch]').forEach(function (select) {
      var selected = select.querySelector('option[selected]');
      var selectedCode = selected ? selected.getAttribute('data-locale') : null;
      if (!selectedCode) {
        selectedCode = document.documentElement.getAttribute('lang') || '';
      }
      select.querySelectorAll('option').forEach(function (option) {
        var code = option.getAttribute('data-locale');
        if (!code) {
          try {
            code = new URL(option.value, window.location.origin).searchParams.get('lang');
          } catch (e) {
            code = '';
          }
          if (code) {
            option.setAttribute('data-locale', code);
          }
        }
        if (code) {
          option.value = localeSwitchUrl(code, baseHref);
          option.selected = code === selectedCode;
        }
      });
    });
  }

  refreshLanguageSelectors();
  document.addEventListener('mu:after-render', function (event) {
    var finalUrl = event && event.detail && event.detail.finalUrl ? event.detail.finalUrl : null;
    refreshLanguageSelectors(finalUrl);
  });
  window.addEventListener('popstate', function () {
    refreshLanguageSelectors();
  });
  document.querySelectorAll('[data-language-switch]').forEach(function (select) {
    select.addEventListener('change', function () {
      var option = select.options[select.selectedIndex];
      var code = option ? option.getAttribute('data-locale') : null;
      if (!code && option) {
        try {
          code = new URL(option.value, window.location.origin).searchParams.get('lang');
        } catch (e) {
          code = null;
        }
      }
      if (code) {
        window.location.href = localeSwitchUrl(code);
      } else if (select.value) {
        window.location.href = select.value;
      }
    });
  });

  // Theme selector: instant preview only, persisted when the settings form is saved.
  var themeSelect = document.getElementById('theme');
  if (themeSelect) {
    themeSelect.addEventListener('change', function () {
      document.documentElement.setAttribute('data-theme', themeSelect.value);
    });
  }

  // Submenus are pure HTML <details>; close siblings/outside clicks minimally.
  // oat.ink owns the hamburger toggle (data-sidebar-toggle / data-sidebar-open);
  // close the drawer on navigation so SPA renders don't leave it open.
  function closeMobileSidebar() {
    document.querySelectorAll('[data-sidebar-layout][data-sidebar-open]').forEach(function (layout) {
      layout.removeAttribute('data-sidebar-open');
    });
  }
  document.addEventListener('click', function (event) {
    document.querySelectorAll('header[data-topnav] nav details[open], aside[data-sidebar] nav details[open]').forEach(function (details) {
      if (!details.contains(event.target)) {
        details.removeAttribute('open');
      }
    });
    if (event.target && event.target.closest && event.target.closest('aside[data-sidebar] a[href]')) {
      closeMobileSidebar();
    }
  });
  document.addEventListener('mu:after-render', closeMobileSidebar);

  // MuJS must not intercept admin pages, file downloads or XML/asset routes
  // (those are full-document/native navigations, not #app fragments). This also
  // covers links inserted through editable header/footer HTML.
  function isNativeOnlyUrl(href) {
    return /^\/admin(?:[/?#]|$)/.test(href)
      || /^\/downloads\/\d+\/file(?:[?#]|$)/.test(href)
      || /^\/(?:sitemap\.xml|site\/logo|assets\/)(?:[?#]|$)/.test(href);
  }
  document.addEventListener('click', function (event) {
    var anchor = event.target && event.target.closest ? event.target.closest('a[href]') : null;
    if (!anchor) {
      return;
    }
    var href = anchor.getAttribute('href') || '';
    if (isNativeOnlyUrl(href)) {
      event.stopImmediatePropagation();
    }
  }, true);
  document.addEventListener('submit', function (event) {
    var form = event.target;
    var action = form && form.getAttribute ? (form.getAttribute('action') || '') : '';
    if (/^\/admin(?:[/?#]|$)/.test(action)) {
      event.stopImmediatePropagation();
    }
  }, true);

  // New article/page/category forms: suggest a unique slug via AJAX when the
  // title loses focus. A manually edited slug is preserved.
  document.querySelectorAll('form[data-slug-autocomplete]').forEach(function (form) {
    var title = form.querySelector('#title') || form.querySelector('#name');
    var slug = form.querySelector('#slug');
    if (!title || !slug) {
      return;
    }
    var pending = null;
    slug.addEventListener('input', function () {
      if (slug.value !== (slug.dataset.autoSlug || '')) {
        slug.dataset.manual = 'true';
      }
    });
    title.addEventListener('blur', function () {
      var value = title.value.trim();
      if (!value) {
        return;
      }
      var manuallyEdited = slug.dataset.manual === 'true'
        && slug.value !== ''
        && slug.value !== (slug.dataset.autoSlug || '');
      if (manuallyEdited) {
        return;
      }
      if (pending && pending.abort) {
        pending.abort();
      }
      pending = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var endpoint = form.getAttribute('data-slug-autocomplete') || '';
      var url = new URL(endpoint, window.location.origin);
      url.searchParams.set('title', value);
      fetch(url.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal: pending ? pending.signal : undefined
      })
        .then(function (response) {
          return response.ok ? response.json() : null;
        })
        .then(function (data) {
          if (!data || typeof data.slug !== 'string' || data.slug === '') {
            return;
          }
          slug.value = data.slug;
          slug.dataset.autoSlug = data.slug;
          delete slug.dataset.manual;
          slug.dispatchEvent(new Event('input', { bubbles: true }));
          slug.dispatchEvent(new Event('change', { bubbles: true }));
        })
        .catch(function () {});
    });
  });
})();
