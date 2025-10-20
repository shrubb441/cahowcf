(() => {
  function onClick(e) {
    const btn = e.currentTarget;
    const type = btn.getAttribute('data-type');
    const id = btn.getAttribute('data-id');
    const nonce = btn.getAttribute('data-nonce');
    const saved = btn.getAttribute('data-saved') === '1';
    const labelAdd = btn.getAttribute('data-label-add') || 'Save';
    const labelRemove = btn.getAttribute('data-label-remove') || 'Saved';
    const form = new FormData();
    form.append('action', 'cahow_toggle_favorite');
    form.append('type', type);
    form.append('id', id);
    form.append('nonce', nonce);
    btn.disabled = true;
    fetch((window.CAHOW_FAV && CAHOW_FAV.ajaxUrl) || '/wp-admin/admin-ajax.php', { method: 'POST', body: form, credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        if (!data || !data.success) throw new Error('toggle failed');
        const now = !!data.data.favorited;
        btn.setAttribute('data-saved', now ? '1' : '0');
        btn.textContent = now ? labelRemove : labelAdd;
        btn.classList.toggle('cahow-btn-outline', now);
      })
      .catch(() => { /* ignore */ })
      .finally(() => { btn.disabled = false; });
  }

  function init() {
    document.querySelectorAll('.cahow-fav-btn').forEach(btn => {
      btn.addEventListener('click', onClick);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

