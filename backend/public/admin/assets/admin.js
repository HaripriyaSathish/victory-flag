(() => {
  const popup = document.getElementById('popup');
  const text = document.getElementById('popup-text');
  const ok = popup.querySelector('[data-ok]');
  const cancel = popup.querySelector('[data-cancel]');
  let onConfirm = null;

  function show(message, type = 'success', confirm = null) {
    text.textContent = message;
    popup.dataset.type = type;
    cancel.hidden = !confirm;
    ok.textContent = confirm ? 'Yes, delete' : 'OK';
    onConfirm = confirm;
    if (!popup.open) popup.showModal();
    (confirm ? cancel : ok).focus();
  }
  ok.addEventListener('click', () => { const run = onConfirm; onConfirm = null; popup.close(); if (run) run(); });
  cancel.addEventListener('click', () => popup.close());
  popup.addEventListener('click', (event) => { if (event.target === popup) popup.close(); });

  const flash = document.getElementById('flash');
  if (flash) show(flash.textContent, flash.dataset.type);
  else {
    const firstError = document.querySelector('.field .error');
    if (firstError) {
      show('Nothing was saved yet. Please correct the highlighted fields.', 'error');
      popup.addEventListener('close', () => firstError.closest('.field').querySelector('input, textarea, select')?.focus(), { once: true });
    }
  }

  document.querySelectorAll('form[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
    event.preventDefault();
    show(form.dataset.confirm, 'error', () => form.submit());
  }));

  document.querySelectorAll('[data-toggle]').forEach((input) => input.addEventListener('change', async () => {
    const label = input.closest('.toggle').querySelector('.toggle-text');
    input.disabled = true;
    try {
      const response = await fetch('/admin/action.php', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new URLSearchParams({ csrf: document.querySelector('meta[name=csrf]').content, do: 'toggle', type: input.dataset.toggle, id: input.dataset.id, active: input.checked ? '1' : '0' }),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error);
      label.textContent = input.checked ? 'Visible' : 'Hidden';
      show(data.message);
    } catch (error) {
      input.checked = !input.checked;
      show(error instanceof TypeError || error instanceof SyntaxError ? 'The change was not saved. Check your connection and try again.' : error.message, 'error');
    } finally {
      input.disabled = false;
    }
  }));

  document.querySelectorAll('input[type=file]').forEach((input) => input.addEventListener('change', () => {
    const file = input.files[0];
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) { input.value = ''; show('The picture is too large. The limit is 5 MB.', 'error'); return; }
    document.querySelector(`[data-preview="${input.name}"]`).src = URL.createObjectURL(file);
  }));

  // Email page: show only what the chosen email service needs.
  const mail = document.querySelector('[data-mail]');
  if (mail) {
    const update = () => {
      const provider = mail.querySelector('[name=smtp_provider]:checked')?.value;
      mail.querySelectorAll('[data-for]').forEach((part) => { part.hidden = part.disabled = part.dataset.for !== provider; });
      mail.querySelector('[data-reply]').hidden = !mail.querySelector('[name=autoreply_enabled]').checked;
    };
    mail.addEventListener('change', update);
    update();
  }

  const menu = document.querySelector('.menu-btn');
  const setMenu = (open) => { document.body.classList.toggle('menu-open', open); menu.setAttribute('aria-expanded', open); };
  menu.addEventListener('click', () => setMenu(!document.body.classList.contains('menu-open')));
  document.querySelector('[data-menu-close]').addEventListener('click', () => setMenu(false));
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setMenu(false); });
  document.querySelector('.sidebar .active')?.scrollIntoView({ block: 'nearest' });
})();
