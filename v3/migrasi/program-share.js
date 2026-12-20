(() => {
  const dialog = document.getElementById('program-share');
  const trigger = document.querySelector('.program-share-trigger');
  if (!dialog || !trigger || typeof dialog.showModal !== 'function') return;
  const input = document.getElementById('program-share-link');
  const status = dialog.querySelector('.program-share-status');

  trigger.hidden = false;
  trigger.addEventListener('click', () => {
    status.textContent = '';
    dialog.showModal();
  });
  dialog.addEventListener('close', () => trigger.focus());
  dialog.querySelectorAll('[data-program-copy]').forEach(button => {
    button.addEventListener('click', async () => {
      const instagram = button.dataset.programCopy === 'instagram';
      try {
        await navigator.clipboard.writeText(input.value);
        status.textContent = instagram
          ? 'Tautan disalin. Tempel di DM Instagram atau stiker Tautan di Story.'
          : 'Tautan program disalin.';
      } catch {
        input.focus();
        input.select();
        status.textContent = instagram
          ? 'Salin tautan dari kolom ini, lalu tempel di DM atau stiker Tautan di Story Instagram.'
          : 'Tautan dipilih. Salin dari kolom ini.';
      }
    });
  });
})();
