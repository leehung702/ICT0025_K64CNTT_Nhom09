document.addEventListener('DOMContentLoaded', function () {
  const params = new URLSearchParams(window.location.search);

  if (params.has('edit')) {
    const editInput = document.querySelector('input[name="id"]');
    const editCard = editInput ? editInput.closest('.card') : null;
    if (editCard) {
      requestAnimationFrame(function () {
        const top = editCard.getBoundingClientRect().top + window.pageYOffset - 16;
        window.scrollTo({ top: top, behavior: 'auto' });
        const firstInput = editCard.querySelector('input:not([type="hidden"]), select');
        if (firstInput) firstInput.focus({ preventScroll: true });
      });
    }
  }

  if (params.has('edited')) {
    const row = document.querySelector('[data-row-id="' + CSS.escape(params.get('edited')) + '"]');
    if (row) {
      row.classList.add('edited-row');
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          const top = row.getBoundingClientRect().top + window.pageYOffset - 80;
          window.scrollTo({ top: top, behavior: 'auto' });
        });
      });
      window.setTimeout(function () {
        row.classList.remove('edited-row');
      }, 8000);
    }
  }
});
