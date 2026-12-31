(function () {
  'use strict';

  /* Menu mobile */
  document.querySelectorAll('[data-mobile-nav]').forEach(function (root) {
    var button = root.querySelector('button'), panel = document.getElementById('menu-principal');
    var labels = [button.getAttribute('aria-label'), button.dataset.close];
    var set = function (open) {
      button.setAttribute('aria-expanded', String(open));
      button.setAttribute('aria-label', labels[open ? 1 : 0]);
      button.classList.toggle('MobileNav-toggleOpen', open);
      panel.classList.toggle('MobileNav-panelOpen', open);
    };
    button.addEventListener('click', function () { set(button.getAttribute('aria-expanded') !== 'true'); });
    panel.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
    window.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') { set(false); button.focus(); }
    });
  });

  /* Carrosséis do portfólio: o número de fotografias por página vem do CSS. */
  document.querySelectorAll('[data-slider]').forEach(function (root) {
    var track = root.querySelector('ul'), dots = root.querySelector('nav');
    var prev = root.querySelector('.PortfolioSlider-previous'), next = root.querySelector('.PortfolioSlider-next');
    var page = 0, pages = 0;
    var metrics = function () {
      var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      var slide = track.firstElementChild.getBoundingClientRect().width + gap;
      var perView = Math.max(1, Math.round((track.clientWidth + gap) / slide));
      return { step: perView * slide, pages: Math.max(1, Math.ceil(track.children.length / perView)) };
    };
    var go = function (n) { track.scrollTo({ left: Math.min(Math.max(n, 0), pages - 1) * metrics().step, behavior: 'smooth' }); };
    var sync = function () {
      if (!track.clientWidth) return;
      var m = metrics();
      if (m.pages !== pages) {
        pages = m.pages;
        dots.replaceChildren.apply(dots, Array.from({ length: pages }, function (_, i) {
          var dot = document.createElement('button');
          dot.type = 'button'; dot.className = 'PortfolioSlider-dot';
          dot.setAttribute('aria-label', root.dataset.goto.replace('{n}', i + 1));
          dot.addEventListener('click', function () { go(i); });
          return dot;
        }));
        prev.hidden = next.hidden = dots.hidden = pages < 2;
      }
      var end = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
      page = end ? pages - 1 : Math.min(pages - 1, Math.round(track.scrollLeft / m.step));
      prev.disabled = page === 0; next.disabled = page >= pages - 1;
      Array.from(dots.children).forEach(function (d, i) { if (i === page) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    };
    prev.addEventListener('click', function () { go(page - 1); });
    next.addEventListener('click', function () { go(page + 1); });
    track.addEventListener('scroll', sync, { passive: true });
    new ResizeObserver(sync).observe(track);
    sync();
  });

  /* Janela de detalhe das galerias */
  document.querySelectorAll('[data-gallery]').forEach(function (root) {
    var items = JSON.parse(root.querySelector('script').textContent), dialog = root.querySelector('dialog');
    var img = dialog.querySelector('img'), index = 0;
    var show = function (i) {
      index = (i + items.length) % items.length;
      var item = items[index];
      img.removeAttribute('src');
      img.srcset = item.srcset; img.width = item.w; img.height = item.h; img.alt = item.alt; img.src = item.src;
      dialog.querySelectorAll('[data-fact]').forEach(function (dd) { dd.textContent = item[dd.dataset.fact]; });
    };
    root.querySelectorAll('.GalleryLightbox-cell').forEach(function (cell, i) {
      cell.addEventListener('click', function () { show(i); dialog.showModal(); });
    });
    dialog.querySelector('.GalleryLightbox-close').addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });
    var prev = dialog.querySelector('.GalleryLightbox-previous'), next = dialog.querySelector('.GalleryLightbox-next');
    if (prev) {
      prev.addEventListener('click', function () { show(index - 1); });
      next.addEventListener('click', function () { show(index + 1); });
      dialog.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
      });
    }
  });

  /* Formulário de contacto; sem JavaScript, o envio normal continua a funcionar. */
  document.querySelectorAll('form[data-contact]').forEach(function (form) {
    var s = JSON.parse(form.dataset.contact), input = form.querySelector('input[type=file]');
    var upload = form.querySelector('[data-upload]'), submit = form.querySelector('[type=submit]');
    var error = form.querySelector('[role=alert]'), done = form.nextElementSibling;
    var labels = [upload.textContent, submit.textContent];
    var fail = function (text) { error.textContent = text || ''; error.hidden = !text; };
    upload.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () {
      var files = Array.from(input.files), total = files.reduce(function (n, f) { return n + f.size; }, 0);
      var bad = files.length > s.maxFiles ? s.tooMany
        : files.some(function (f) { return s.types.indexOf(f.name.split('.').pop().toLowerCase()) < 0; }) ? s.type
        : files.some(function (f) { return f.size > s.maxFile; }) || total > s.maxTotal ? s.tooLarge : '';
      if (bad) input.value = '';
      fail(bad);
      var n = bad ? 0 : files.length;
      upload.textContent = n === 0 ? labels[0] : n === 1 ? s.one : s.many.replace('{n}', n);
    });
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      fail(''); submit.disabled = true; submit.textContent = s.sending;
      try {
        var res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } });
        var json = await res.json();
        if (json.ok) { form.hidden = true; done.textContent = json.message; done.hidden = false; return; }
        fail(json.message);
      } catch { fail(s.failed); }
      submit.disabled = false; submit.textContent = labels[1];
    });
  });
})();
