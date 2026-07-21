document.addEventListener('DOMContentLoaded', function () {
  var burger = document.getElementById('mtBurger');
  var sidebar = document.getElementById('mtSidebar');
  if (burger && sidebar) {
    burger.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
    document.addEventListener('click', function (e) {
      if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
        if (!sidebar.contains(e.target) && e.target !== burger && !burger.contains(e.target)) {
          sidebar.classList.remove('open');
        }
      }
    });
  }

  // Auto-dismiss alerts after 5s
  document.querySelectorAll('.alert').forEach(function (alertEl) {
    setTimeout(function () {
      var alert = bootstrap.Alert.getOrCreateInstance(alertEl);
      alert.close();
    }, 5000);
  });

  // Live client-side search filter for simple tables (data-filter-table)
  document.querySelectorAll('[data-table-search]').forEach(function (input) {
    var tableId = input.getAttribute('data-table-search');
    var table = document.getElementById(tableId);
    if (!table) return;
    input.addEventListener('input', function () {
      var q = input.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  });

  // Confirm-before-delete
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (e) {
      if (!confirm(el.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  // Invoice items dynamic add/remove
  var addItemBtn = document.getElementById('addInvoiceItem');
  if (addItemBtn) {
    var itemsBody = document.getElementById('invoiceItemsBody');
    var itemIndex = itemsBody.querySelectorAll('tr').length;
    addItemBtn.addEventListener('click', function () {
      var row = document.createElement('tr');
      row.innerHTML =
        '<td><select class="form-select form-select-sm" name="item_type[]">' +
        '<option value="consultation">Consultation</option>' +
        '<option value="laboratory">Laboratory</option>' +
        '<option value="medication">Medication</option>' +
        '<option value="procedure">Procedure</option>' +
        '<option value="other">Other</option></select></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="description[]" placeholder="Item description" required></td>' +
        '<td><input type="number" min="1" value="1" class="form-control form-control-sm item-qty" name="quantity[]" required></td>' +
        '<td><input type="number" min="0" step="0.01" value="0.00" class="form-control form-control-sm item-price" name="unit_price[]" required></td>' +
        '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-item"><i class="bi bi-trash"></i></button></td>';
      itemsBody.appendChild(row);
      itemIndex++;
      recalcInvoiceTotal();
    });

    itemsBody.addEventListener('click', function (e) {
      var btn = e.target.closest('.remove-item');
      if (btn) {
        btn.closest('tr').remove();
        recalcInvoiceTotal();
      }
    });

    itemsBody.addEventListener('input', recalcInvoiceTotal);
    document.getElementById('invoiceDiscount')?.addEventListener('input', recalcInvoiceTotal);
    document.getElementById('invoiceTax')?.addEventListener('input', recalcInvoiceTotal);
  }

  function recalcInvoiceTotal() {
    var subtotal = 0;
    document.querySelectorAll('#invoiceItemsBody tr').forEach(function (row) {
      var qty = parseFloat(row.querySelector('.item-qty')?.value || 0);
      var price = parseFloat(row.querySelector('.item-price')?.value || 0);
      subtotal += qty * price;
    });
    var discount = parseFloat(document.getElementById('invoiceDiscount')?.value || 0);
    var tax = parseFloat(document.getElementById('invoiceTax')?.value || 0);
    var total = subtotal - discount + tax;
    var subtotalEl = document.getElementById('invoiceSubtotalDisplay');
    var totalEl = document.getElementById('invoiceTotalDisplay');
    if (subtotalEl) subtotalEl.textContent = subtotal.toFixed(2);
    if (totalEl) totalEl.textContent = total.toFixed(2);
  }
  recalcInvoiceTotal();

  // Prescription rows dynamic add/remove (EMR create page)
  var addRxBtn = document.getElementById('addPrescriptionRow');
  if (addRxBtn) {
    var rxBody = document.getElementById('prescriptionRowsBody');
    addRxBtn.addEventListener('click', function () {
      var row = document.createElement('tr');
      row.innerHTML =
        '<td><input type="text" class="form-control form-control-sm" name="med_name[]" placeholder="Medication name"></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="dosage[]" placeholder="e.g. 500mg"></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="frequency[]" placeholder="e.g. 3x daily"></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="duration[]" placeholder="e.g. 5 days"></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="rx_instructions[]" placeholder="Instructions"></td>' +
        '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-rx"><i class="bi bi-trash"></i></button></td>';
      rxBody.appendChild(row);
    });
    rxBody.addEventListener('click', function (e) {
      var btn = e.target.closest('.remove-rx');
      if (btn) btn.closest('tr').remove();
    });
  }

  // Appointment conflict check (calls api/check_conflict.php)
  var doctorSel = document.getElementById('appt_doctor_id');
  var dateInput = document.getElementById('appt_date');
  var startInput = document.getElementById('appt_start');
  var endInput = document.getElementById('appt_end');
  var conflictBox = document.getElementById('conflictWarning');
  var excludeId = document.getElementById('appt_exclude_id');

  function checkConflict() {
    if (!doctorSel || !dateInput || !startInput || !endInput) return;
    if (!doctorSel.value || !dateInput.value || !startInput.value || !endInput.value) {
      conflictBox.classList.add('d-none');
      return;
    }
    var params = new URLSearchParams({
      doctor_id: doctorSel.value,
      date: dateInput.value,
      start: startInput.value,
      end: endInput.value,
      exclude_id: excludeId ? excludeId.value : ''
    });
    fetch('/api/check_conflict.php?' + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (data) {
        conflictBox.classList.toggle('d-none', !data.conflict);
      })
      .catch(function () {});
  }

  [doctorSel, dateInput, startInput, endInput].forEach(function (el) {
    if (el) el.addEventListener('change', checkConflict);
  });
});
