/* PRAYAS UI enhancements (progressive; pages work without this file) */
(function () {
  'use strict';
  var header = document.querySelector('header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }
  // Close the mobile menu after choosing a link (same-page anchors otherwise leave it open)
  var mm = document.getElementById('mmenu');
  if (mm) {
    mm.addEventListener('click', function (e) {
      if (e.target.closest('a')) mm.classList.remove('open');
    });
  }
  // Empty photo slots: show the photo named in data-img once it exists in /images
  // (matches the README workflow: drop a file with that name into images/).
  document.querySelectorAll('.photo-slot:not(.filled)[data-img]').forEach(function (slot) {
    var name = slot.getAttribute('data-img');
    if (!name || /[\/\\]/.test(name)) return;
    var img = new Image();
    img.onload = function () {
      img.alt = slot.getAttribute('data-alt') || '';
      slot.appendChild(img);
      slot.classList.add('filled');
    };
    img.src = 'images/' + name;
  });
  // Keyboard support for the FAQ accordion items on the home page
  document.querySelectorAll('.faq-item').forEach(function (item) {
    item.setAttribute('tabindex', '0');
    item.setAttribute('role', 'button');
    item.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); item.click(); }
    });
  });
})();
