/* Image links remain usable without JavaScript or native dialog support. */
(function () {
  'use strict';
  const page = document.querySelector('.sn-community');
  if (!page) return;
  const links = Array.from(page.querySelectorAll('[data-community-image]'));
  const dialog = page.querySelector('[data-community-lightbox]');
  if (!links.length || !dialog || typeof dialog.showModal !== 'function') return;
  const image = dialog.querySelector('[data-community-full-image]');
  const caption = dialog.querySelector('#community-lightbox-caption');
  const position = dialog.querySelector('[data-community-position]');
  const close = dialog.querySelector('[data-community-close]');
  const previous = dialog.querySelector('[data-community-previous]');
  const next = dialog.querySelector('[data-community-next]');
  if (!image || !caption || !position || !close || !previous || !next) return;
  let current = 0;
  let opener = null;
  const number = new Intl.NumberFormat(document.documentElement.lang || 'fa');
  const forward = document.documentElement.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
  function show(index) {
    current = (index + links.length) % links.length;
    const link = links[current];
    const preview = link.querySelector('img');
    image.src = link.href;
    image.alt = preview ? preview.alt : '';
    caption.textContent = link.dataset.caption || image.alt;
    position.textContent = number.format(current + 1) + ' / ' + number.format(links.length);
  }
  links.forEach(function (link, index) {
    link.addEventListener('click', function (event) {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      opener = link;
      show(index);
      dialog.showModal();
      close.focus();
    });
  });
  close.addEventListener('click', function () { dialog.close(); });
  previous.addEventListener('click', function () { show(current - 1); });
  next.addEventListener('click', function () { show(current + 1); });
  dialog.addEventListener('keydown', function (event) {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    show(current + (event.key === forward ? 1 : -1));
  });
  dialog.addEventListener('click', function (event) {
    if (event.target !== dialog) return;
    const bounds = dialog.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
  });
  dialog.addEventListener('close', function () {
    if (opener && opener.isConnected) opener.focus({preventScroll: true});
  });
}());
