document.querySelectorAll('[data-print]').forEach(function (el) {
  el.addEventListener('click', function (ev) { ev.preventDefault(); window.print(); });
});
