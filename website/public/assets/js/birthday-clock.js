(() => {
  const clock = document.querySelector('[data-birthday-seconds]');
  if (!clock || clock.dataset.running) return;
  clock.dataset.running = '1';
  const until = Date.now() + Number(clock.dataset.birthdaySeconds) * 1000;
  function tick() {
    const left = Math.max(0, Math.ceil((until - Date.now()) / 1000));
    if (!left) {
      clock.closest('[data-birthday-notice]')?.remove();
      document.querySelectorAll('[data-birthday-product-price]').forEach(node => node.remove());
      return;
    }
    clock.textContent = [Math.floor(left / 3600), Math.floor(left / 60) % 60, left % 60]
      .map(value => String(value).padStart(2, '0')).join(':');
    setTimeout(tick, 1000);
  }
  tick();
})();
