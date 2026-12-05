document.querySelectorAll('[data-print]').forEach(function (el) {
  el.addEventListener('click', function (ev) { ev.preventDefault(); window.print(); });
});

// Pre-fill the agreed price from the chosen unit, keeping anything typed by hand
document.querySelectorAll('select[data-prices]').forEach(function (select) {
  var price = select.form.elements.price;
  var typed = false;
  price.addEventListener('input', function () { typed = price.value !== ''; });
  select.addEventListener('change', function () {
    if (!typed) price.value = select.options[select.selectedIndex].dataset.price;
  });
});
