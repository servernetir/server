(() => {
  const dialog = document.getElementById('rm-lightbox');
  if (!dialog?.showModal) return;
  const image = dialog.querySelector('img');
  document.querySelectorAll('.rm-view').forEach(link => {
    link.addEventListener('click', e => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
      e.preventDefault();
      image.alt = link.querySelector('img').alt;
      image.src = link.href;
      dialog.querySelector('span').textContent = image.alt;
      dialog.showModal();
    });
  });
  dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
})();
