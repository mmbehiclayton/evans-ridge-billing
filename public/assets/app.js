// Everything here is a convenience. The server validates all input again.
function on(selector, event, fn) {
  document.querySelectorAll(selector).forEach(function (el) { el.addEventListener(event, function (ev) { fn(el, ev); }); });
}
function cents(text) {
  var v = text.replace(/[,\s]/g, '');
  return /^\d+(\.\d{1,2})?$/.test(v) ? Math.round(parseFloat(v) * 100) : null;
}
function format(c) {
  return (c / 100).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

on('[data-print]', 'click', function (el, ev) { ev.preventDefault(); window.print(); });
on('form[data-confirm]', 'submit', function (form, ev) { if (!window.confirm(form.dataset.confirm)) ev.preventDefault(); });
on('form[data-once]', 'submit', function (form) { form.querySelector('button').disabled = true; });
// Restore buttons when the browser's Back button brings a page back from cache
window.addEventListener('pageshow', function () { document.querySelectorAll('button[disabled]').forEach(function (b) { b.disabled = false; }); });

// Thousands separators once the admin leaves an amount field
on('input[data-money]', 'blur', function (input) { var c = cents(input.value); if (c !== null) input.value = format(c); });

// Payment form: show the balance that will remain, and mark the reference optional for cash
on('form[data-pay]', 'input', update);
on('form[data-pay]', 'change', update);
document.querySelectorAll('form[data-pay]').forEach(function (f) { update(f); });
function update(form) {
  var balance = Number(form.dataset.balance), c = cents(form.elements.amount.value);
  var out = form.querySelector('[data-after]');
  out.textContent = c === null ? '' : c > balance ? 'That is more than the balance.' : 'Balance after this: KES ' + format(balance - c);
  var cash = form.elements.method.value === 'cash';
  form.querySelector('[data-ref-label]').textContent = cash ? 'Reference (optional for cash)' : 'Transaction or cheque reference';
  form.elements.reference.required = !cash;
}
on('[data-fill]', 'click', function (button) {
  var form = button.closest('form');
  form.elements.amount.value = button.dataset.fill;
  update(form);
});

// Mobile nav drawer
(function () {
  var toggle = document.getElementById('nav-toggle');
  var overlay = document.getElementById('nav-overlay');
  var sidebar = document.getElementById('sidebar');
  if (!toggle) return;

  function open() {
    document.body.classList.add('nav-open');
    toggle.setAttribute('aria-expanded', 'true');
    if (overlay) overlay.removeAttribute('aria-hidden');
    sidebar.removeAttribute('aria-hidden');
  }
  function close() {
    document.body.classList.remove('nav-open');
    toggle.setAttribute('aria-expanded', 'false');
    if (overlay) overlay.setAttribute('aria-hidden', 'true');
  }

  toggle.addEventListener('click', function () {
    document.body.classList.contains('nav-open') ? close() : open();
  });
  if (overlay) overlay.addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  // Close on nav link click so drawer slides away before navigation
  if (sidebar) sidebar.querySelectorAll('nav a').forEach(function (a) {
    a.addEventListener('click', close);
  });
})();

// Pre-fill the purchase price from the chosen unit, keeping anything typed by hand
on('select[data-prices]', 'change', function (select) {
  var price = select.form.elements.price;
  if (!price.dataset.typed) price.value = select.options[select.selectedIndex].dataset.price;
});
on('input[name="price"]', 'input', function (input) { input.dataset.typed = input.value ? '1' : ''; });
