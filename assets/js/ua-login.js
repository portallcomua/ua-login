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
    if (panel && redirect) panel.dataset.redirect = redirect;
    const first = modal.querySelector('input');
    if (first) setTimeout(() => first.focus(), 30);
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
      openModal(opener.dataset.redirect || window.location.href);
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
      toggle.textContent = reveal ? '◉' : '◌';
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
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
    data.append('redirect', panel.dataset.redirect || window.location.href);
    submit.disabled = true;
    message.className = 'ua-login-message';
    message.textContent = UALogin.i18n.working;
    try {
      const res = await fetch(UALogin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data });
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
