/* ENVICI front-end helpers: confirmation popups and the live quote total. */
(function () {
  // Confirmation popup: any form with data-confirm asks first.
  var dialog = document.getElementById('confirm-dialog');
  if (dialog) {
    var text = dialog.querySelector('[data-confirm-text]');
    var okButton = dialog.querySelector('[data-confirm-ok]');
    var cancelButton = dialog.querySelector('[data-confirm-cancel]');
    var pending = null;

    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') { return; }
      event.preventDefault();
      pending = form;
      text.textContent = form.dataset.confirm;
      okButton.textContent = form.dataset.confirmLabel || 'Continue';
      okButton.className = 'btn ' + (form.dataset.confirmTone === 'danger' ? 'danger' : 'primary');
      dialog.showModal();
    });

    okButton.addEventListener('click', function () {
      dialog.close();
      if (pending) {
        pending.dataset.confirmed = '1';
        if (pending.requestSubmit) { pending.requestSubmit(); } else { pending.submit(); }
      }
    });
    cancelButton.addEventListener('click', function () { dialog.close(); pending = null; });
  }

  // Live quote total in the employee quote builder (mirrors the server-side calculation exactly).
  var form = document.getElementById('quote-form');
  if (form) {
    var money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var fmt = function (cents) { return 'R ' + money.format(cents / 100); };
    // Percentage of cents in basis points, rounded half-up (same rule as PHP Money::pctOf).
    var pctOf = function (cents, bp) { return Math.floor((cents * bp * 2 + 10000) / 20000); };

    var rows = form.querySelectorAll('[data-line]');
    var feeBp = parseInt(form.dataset.adminFeeBp, 10) || 0;
    var vatBp = parseInt(form.dataset.vatBp, 10) || 0;
    var fixedBp = parseInt(form.dataset.fixedBp, 10) || 0;
    var commissionInput = form.querySelector('[name="commission_pct"]');
    var show = function (id, cents) { var el = document.getElementById(id); if (el) { el.textContent = fmt(cents); } };

    var recalc = function () {
      var bp = commissionInput ? Math.round((parseFloat(commissionInput.value) || 0) * 100) : fixedBp;
      var subtotal = 0;
      rows.forEach(function (row) {
        var base = parseInt(row.dataset.base, 10);
        var qty = parseInt(row.dataset.qty, 10);
        var override = row.querySelector('[data-override]').value.trim();
        var unit = (override !== '' && !isNaN(parseFloat(override)))
          ? Math.round(parseFloat(override) * 100)
          : base + pctOf(base, bp);
        row.querySelector('[data-unit]').textContent = fmt(unit);
        row.querySelector('[data-total]').textContent = fmt(unit * qty);
        subtotal += unit * qty;
      });
      var fee = pctOf(subtotal, feeBp);
      var vat = pctOf(subtotal + fee, vatBp);
      show('sum-subtotal', subtotal);
      show('sum-fee', fee);
      show('sum-vat', vat);
      show('sum-total', subtotal + fee + vat);
    };

    form.addEventListener('input', recalc);
    recalc();
  }
})();
