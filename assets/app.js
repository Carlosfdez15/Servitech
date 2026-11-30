document.addEventListener('click', (e) => {
  const el = e.target.closest('[data-confirm]');
  if (el) {
    const msg = el.getAttribute('data-confirm') || '¿Confirmar acción?';
    if (!confirm(msg)) e.preventDefault();
  }
});