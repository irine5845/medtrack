<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin', 'receptionist']);
$pdo = getDB();
$pageTitle = 'Create Invoice';
$errors = [];

$presetPatientId = (int) ($_GET['patient_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $invoiceDate = $_POST['invoice_date'] ?? date('Y-m-d');
    $discount = (float) ($_POST['discount'] ?? 0);
    $tax = (float) ($_POST['tax'] ?? 0);
    $types = $_POST['item_type'] ?? [];
    $descriptions = $_POST['description'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $prices = $_POST['unit_price'] ?? [];

    if (!$patientId) {
        $errors[] = 'Please select a patient.';
    }
    $lineItems = [];
    foreach ($descriptions as $i => $desc) {
        $desc = trim($desc);
        if ($desc === '') continue;
        $qty = max(1, (int) ($quantities[$i] ?? 1));
        $price = max(0, (float) ($prices[$i] ?? 0));
        $lineItems[] = ['type' => $types[$i] ?? 'other', 'description' => $desc, 'quantity' => $qty, 'unit_price' => $price];
    }
    if (empty($lineItems)) {
        $errors[] = 'Please add at least one billing item.';
    }

    if (empty($errors)) {
        $subtotal = array_sum(array_map(fn($it) => $it['quantity'] * $it['unit_price'], $lineItems));
        $total = max(0, $subtotal - $discount + $tax);

        $pdo->beginTransaction();
        try {
            $invoiceNo = generateInvoiceNo($pdo);
            $stmt = $pdo->prepare("INSERT INTO invoices (invoice_no, patient_id, invoice_date, subtotal, discount, tax, total_amount, created_by)
                VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$invoiceNo, $patientId, $invoiceDate, $subtotal, $discount, $tax, $total, currentUser()['id']]);
            $invoiceId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, item_type, description, quantity, unit_price) VALUES (?,?,?,?,?)");
            foreach ($lineItems as $it) {
                $itemStmt->execute([$invoiceId, $it['type'], $it['description'], $it['quantity'], $it['unit_price']]);
            }

            $pdo->commit();
            logAudit(currentUser()['id'], 'invoice_created', 'invoice', $invoiceId, "Created invoice {$invoiceNo}");
            flash('success', "Invoice {$invoiceNo} created successfully.");
            redirect(BASE_URL . '/pages/billing/view.php?id=' . $invoiceId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to create invoice: ' . $e->getMessage();
        }
    }
}

$patients = $pdo->query("SELECT id, first_name, last_name, patient_code FROM patients WHERE status='active' ORDER BY first_name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header"><h5><i class="bi bi-receipt text-teal me-1"></i> Create Invoice</h5></div>
  <div class="mt-card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">Patient *</label>
          <select name="patient_id" class="form-select" required>
            <option value="">Select patient…</option>
            <?php foreach ($patients as $p): ?>
              <option value="<?= $p['id'] ?>" <?= $presetPatientId === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['first_name'] . ' ' . $p['last_name']) ?> (<?= e($p['patient_code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Invoice date</label>
          <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
      </div>

      <div class="section-title d-flex justify-content-between align-items-center">
        <span>Billing Items</span>
        <button type="button" id="addInvoiceItem" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> Add item</button>
      </div>
      <div class="table-responsive mb-3">
        <table class="table table-sm align-middle">
          <thead><tr><th style="width:16%">Type</th><th>Description</th><th style="width:10%">Qty</th><th style="width:16%">Unit Price (KSh)</th><th></th></tr></thead>
          <tbody id="invoiceItemsBody">
            <tr>
              <td>
                <select class="form-select form-select-sm" name="item_type[]">
                  <option value="consultation">Consultation</option>
                  <option value="laboratory">Laboratory</option>
                  <option value="medication">Medication</option>
                  <option value="procedure">Procedure</option>
                  <option value="other">Other</option>
                </select>
              </td>
              <td><input type="text" class="form-control form-control-sm" name="description[]" placeholder="e.g. General consultation" required></td>
              <td><input type="number" min="1" value="1" class="form-control form-control-sm item-qty" name="quantity[]" required></td>
              <td><input type="number" min="0" step="0.01" value="0.00" class="form-control form-control-sm item-price" name="unit_price[]" required></td>
              <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-item"><i class="bi bi-trash"></i></button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="row g-3 justify-content-end">
        <div class="col-md-5">
          <table class="table table-sm mb-0">
            <tr><td>Subtotal</td><td class="text-end">KSh <span id="invoiceSubtotalDisplay">0.00</span></td></tr>
            <tr><td>Discount</td><td class="text-end"><input type="number" min="0" step="0.01" value="0" id="invoiceDiscount" name="discount" class="form-control form-control-sm text-end" style="max-width:140px;margin-left:auto;"></td></tr>
            <tr><td>Tax</td><td class="text-end"><input type="number" min="0" step="0.01" value="0" id="invoiceTax" name="tax" class="form-control form-control-sm text-end" style="max-width:140px;margin-left:auto;"></td></tr>
            <tr class="fw-bold border-top"><td>Total</td><td class="text-end">KSh <span id="invoiceTotalDisplay">0.00</span></td></tr>
          </table>
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Create Invoice</button>
        <a href="<?= BASE_URL ?>/pages/billing/index.php" class="btn btn-light">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
