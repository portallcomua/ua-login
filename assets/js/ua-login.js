(function () {
  'use strict';
  const modal = document.getElementById('ua-login-modal');
  let lastFocused = null;

  function openModal(redirect) {
    if (!modal) return;
    lastFocused = document.activeElement;
    modal.hidden = false;
    document.documentElement.classList.add('ua-login-lock');
    const panel = modal.querySelector('.ua-login-panel');
    if (panel) {
      if (redirect) panel.dataset.redirect = redirect;
      else delete panel.dataset.redirect;
      const google = panel.querySelector('.ua-login-google');
      if (google) {
        const url = new URL(google.href, window.location.href);
        if (redirect) url.searchParams.set('redirect', redirect);
        else url.searchParams.delete('redirect');
        google.href = url.toString();
      }
    }
    const first = modal.querySelector('.ua-login-form.is-active input:not([type="hidden"])');
    if (first) window.setTimeout(() => first.focus(), 30);
  }

  function closeModal() {
    if (!modal) return;
    modal.hidden = true;
    document.documentElement.classList.remove('ua-login-lock');
    if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
  }

  document.addEventListener('click', function (e) {
    const opener = e.target.closest('.ua-login-open');
    if (opener) {
      e.preventDefault();
      openModal(opener.dataset.redirect || '');
      return;
    }
    if (e.target.closest('[data-ua-close]')) closeModal();

    const tab = e.target.closest('.ua-login-tabs button');
    if (tab) {
      const panel = tab.closest('.ua-login-panel');
      panel.querySelectorAll('.ua-login-tabs button').forEach(b => {
        const active = b === tab;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      panel.querySelectorAll('.ua-login-form').forEach(f => f.classList.toggle('is-active', f.dataset.tabPanel === tab.dataset.tab));
    }

    const toggle = e.target.closest('.ua-toggle-password');
    if (toggle) {
      const input = toggle.parentElement.querySelector('input');
      const reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      toggle.setAttribute('aria-label', reveal ? UALogin.i18n.hidePassword : UALogin.i18n.showPassword);
      toggle.innerHTML = reveal ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>' : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.5 0 2.8-.4 4-1" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
    }
  });

  document.addEventListener('click', function (e) {
    const link = e.target.closest('.ua-login-menu-account > .ua-login-account-link');
    if (!link) {
      if (!e.target.closest('.ua-login-menu-account')) {
        document.querySelectorAll('.ua-login-menu-account.is-open').forEach(function (item) {
          item.classList.remove('is-open');
          const toggle = item.querySelector('.ua-login-account-link');
          if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });
      }
      return;
    }
    const item = link.parentElement;
    if (!item.classList.contains('is-open')) {
      e.preventDefault();
      item.classList.add('is-open');
      link.setAttribute('aria-expanded', 'true');
    }
  });

  document.addEventListener('keydown', function (e) {
    if (!modal || modal.hidden) return;
    if (e.key === 'Escape') { closeModal(); return; }
    if (e.key === 'Tab') {
      const items = Array.from(modal.querySelectorAll('button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')).filter(el => el.offsetParent !== null);
      if (!items.length) return;
      const first = items[0], last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  document.addEventListener('submit', async function (e) {
    const form = e.target.closest('.ua-login-form');
    if (!form) return;
    e.preventDefault();
    const panel = form.closest('.ua-login-panel');
    const message = form.querySelector('.ua-login-message');
    const submit = form.querySelector('.ua-submit');
    const data = new FormData(form);
    data.append('action', form.dataset.action);
    data.append('nonce', UALogin.nonce);
    if (panel.dataset.redirect) data.append('redirect', panel.dataset.redirect);
    if (panel.dataset.context) data.append('context', panel.dataset.context);
    submit.disabled = true;
    message.className = 'ua-login-message';
    message.textContent = UALogin.i18n.working;
    try {
      let res = await fetch(UALogin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data });
      if (res.status === 403) {
        const nonceRequest = new FormData();
        nonceRequest.append('action', 'ua_login_nonce');
        const nonceResponse = await fetch(UALogin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: nonceRequest, cache: 'no-store' });
        const nonceJson = await nonceResponse.json();
        if (!nonceResponse.ok || !nonceJson.success || !nonceJson.data || !nonceJson.data.nonce) {
          throw new Error(UALogin.i18n.refreshPage);
        }
        UALogin.nonce = nonceJson.data.nonce;
        data.set('nonce', UALogin.nonce);
        res = await fetch(UALogin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data });
      }
      const contentType = res.headers.get('content-type') || '';
      if (!res.ok || contentType.indexOf('application/json') === -1) {
        throw new Error(res.status === 403 ? UALogin.i18n.refreshPage : UALogin.i18n.error);
      }
      const json = await res.json();
      if (!json.success) throw new Error(json.data && json.data.message ? json.data.message : UALogin.i18n.error);
      message.classList.add('is-success');
      message.textContent = json.data.message || '';
      if (json.data.redirect) window.location.href = json.data.redirect;
    } catch (err) {
      message.classList.add('is-error');
      message.textContent = err.message || UALogin.i18n.error;
    } finally {
      submit.disabled = false;
    }
  });
})();
