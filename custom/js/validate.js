/* Adds browser-side validation to every admin form: field rules by name, a red outline and a clear message.
   The server repeats every check, so this only gives faster feedback. */
(function () {
  var RULES = {
    userName: { min: 3, max: 30, pattern: '[A-Za-z0-9._\\-]+', title: 'Letters, numbers, dot, dash and underscore only (3-30 characters)' },
    edituserName: { min: 3, max: 30, pattern: '[A-Za-z0-9._\\-]+', title: 'Letters, numbers, dot, dash and underscore only (3-30 characters)' },
    username: { min: 3, max: 30, pattern: '[A-Za-z0-9._\\-]+', title: 'Letters, numbers, dot, dash and underscore only (3-30 characters)' },
    upassword: { min: 6, max: 72, required: true }, editPassword: { min: 6, max: 72 }, npassword: { min: 6, max: 72, required: true },
    cpassword: { min: 6, max: 72, required: true }, password: { required: true, max: 72 },
    uemail: { max: 120, required: true }, email: { max: 120 }, editEmail: { max: 120 },
    phone: { max: 30, pattern: '[0-9+\\-\\(\\) .]{7,30}', title: 'Digits, spaces, + - ( ) only (at least 7 digits)' },
    editPhone: { max: 30, pattern: '[0-9+\\-\\(\\) .]{7,30}', title: 'Digits, spaces, + - ( ) only (at least 7 digits)' },
    clientContact: { max: 20, pattern: '[0-9+\\-\\(\\) .]{7,20}', title: 'Digits, spaces, + - ( ) only (at least 7 digits)' },
    contact: { max: 20, pattern: '[0-9+\\-\\(\\) .]{7,20}', title: 'Digits, spaces, + - ( ) only (at least 7 digits)' },
    brandName: { required: true, max: 100 }, editBrandName: { max: 100 }, categoriesName: { required: true, max: 100 }, editCategoriesName: { required: true, max: 100 },
    productName: { max: 150 }, editProductName: { required: true, max: 150 },
    supplierName: { required: true, max: 150 }, editSupplierName: { required: true, max: 150 }, contactPerson: { max: 100 }, editContactPerson: { max: 100 },
    address: { max: 255 }, editAddress: { max: 255 }, clientAddress: { max: 255 }, name: { max: 150 }, clientName: { required: true, max: 100 },
    quantity: { numMin: 0, numMax: 1000000, step: 1 }, editQuantity: { required: true, numMin: 0, numMax: 1000000, step: 1 },
    rate: { numMin: 0, numMax: 100000000, step: 'any' }, editRate: { required: true, numMin: 0, numMax: 100000000, step: 'any' },
    payAmount: { required: true, numMin: 0.01, numMax: 1000000000, step: 'any' }, discount: { numMin: 0, step: 'any' }, paid: { numMin: 0, step: 'any' },
    reference_no: { max: 60 }, remarks: { max: 500 }, notes: { max: 2000 }, description: { max: 255 },
    lat: { numMin: -90, numMax: 90 }, lng: { numMin: -180, numMax: 180 }, amount: { numMin: 0.01, numMax: 1000000000 }
  };
  function apply(el) {
    var r = RULES[el.name]; if (!r || el.dataset.vdone) return; el.dataset.vdone = '1';
    var t = (el.type || '').toLowerCase(), text = !el.tagName.match(/select/i) && ['text', 'password', 'email', 'tel', 'search', 'textarea', ''].indexOf(t) > -1 || el.tagName === 'TEXTAREA';
    if (text) {
      if (r.min && el.minLength < 1) el.minLength = r.min;
      if (r.max && !el.maxLength || el.maxLength < 0) el.maxLength = r.max;
      if (r.pattern && !el.pattern) el.pattern = r.pattern;
    }
    if (r.pattern && r.title && !el.title) el.title = r.title;
    if (r.required && !el.required && !el.disabled) el.required = true;
    if (t === 'number') {
      if (r.numMin !== undefined && el.min === '') el.min = r.numMin;
      if (r.numMax !== undefined && el.max === '') el.max = r.numMax;
      if (r.step && !el.getAttribute('step')) el.step = r.step;
    }
  }
  function scan(root) { (root || document).querySelectorAll('input[name],textarea[name],select[name]').forEach(apply); }
  document.addEventListener('DOMContentLoaded', function () { scan(); });
  new MutationObserver(function () { scan(); }).observe(document.documentElement, { childList: true, subtree: true });

  /* run before the page's own submit handlers; stop them when something is invalid */
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f || f.tagName !== 'FORM' || f.noValidate || f.hasAttribute('data-novalidate')) return;
    scan(f);
    var pw = f.querySelector('[name=npassword]'), cf = f.querySelector('[name=cpassword]');
    if (cf) cf.setCustomValidity(pw && pw.value !== cf.value ? 'New password and confirm password do not match' : '');
    var cur = f.querySelector('[name=password]');
    if (pw && cur && pw.value && pw.value === cur.value) pw.setCustomValidity('The new password must be different from the current one'); else if (pw) pw.setCustomValidity('');
    var sub = f.querySelector('[name=installDate]'), od = f.querySelector('[name=orderDate]');
    if (!f.checkValidity()) {
      e.preventDefault(); e.stopImmediatePropagation();
      var bad = f.querySelector(':invalid'); f.classList.add('was-validated');
      if (bad) { bad.focus(); if (bad.reportValidity) bad.reportValidity(); }
    }
  }, true);
  /* clear a custom message as soon as the person edits the field */
  document.addEventListener('input', function (e) { if (e.target.setCustomValidity && e.target.name === 'cpassword') e.target.setCustomValidity(''); }, true);
})();
