<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();
$pdo = getDB();
$user = currentUser();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT i.*, p.first_name, p.last_name, p.patient_code, p.phone, p.email, p.address
    FROM invoices i JOIN patients p ON p.id = i.patient_id WHERE i.id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();
if (!$invoice) {
    flash('error', 'Invoice not found.');
    redirect(BASE_URL . '/pages/billing/index.php');
}
$pageTitle = 'Invoice ' . $invoice['invoice_no'];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($user['role'], ['admin', 'receptionist'], true)) {
    verifyCsrf();
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = $_POST['payment_method'] ?? 'cash';
    $ref = trim($_POST['reference_no'] ?? '');

    if ($amount <= 0) {
        $errors[] = 'Payment amount must be greater than zero.';
    } elseif ($amount > (float) $invoice['balance']) {
        $errors[] = 'Payment amount cannot exceed the outstanding balance of ' . formatMoney($invoice['balance']) . '.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO payments (invoice_id, amount, payment_method, reference_no, received_by) VALUES (?,?,?,?,?)")
                ->execute([$id, $amount, $method, $ref ?: null, $user['id']]);

            $newPaid = (float) $invoice['amount_paid'] + $amount;
            $newStatus = $newPaid >= (float) $invoice['total_amount'] ? 'paid' : 'partial';
            $pdo->prepare("UPDATE invoices SET amount_paid = ?, status = ? WHERE id = ?")->execute([$newPaid, $newStatus, $id]);

            $pdo->commit();
            logAudit($user['id'], 'payment_recorded', 'invoice', $id, "Recorded payment of " . formatMoney($amount));
            flash('success', 'Payment recorded successfully.');
            redirect(BASE_URL . '/pages/billing/view.php?id=' . $id);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to record payment: ' . $e->getMessage();
        }
    }
}

$items = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
$items->execute([$id]);
$items = $items->fetchAll();

$payments = $pdo->prepare("SELECT pay.*, u.full_name AS received_by_name FROM payments pay LEFT JOIN users u ON u.id = pay.received_by WHERE invoice_id = ? ORDER BY paid_at DESC");
$payments->execute([$id]);
$payments = $payments->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <a href="<?= BASE_URL ?>/pages/billing/index.php" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to invoices</a>
  <button onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Print Receipt</button>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="mt-card mb-3">
      <div class="mt-card-body">
        <div class="d-flex justify-content-between align-items-start mb-4">
          <div>
            <h4 class="fw-bold" style="color:var(--mt-teal-900);">MedTrack Clinic</h4>
            <div class="text-muted small">Invoice #<?= e($invoice['invoice_no']) ?></div>
            <div class="text-muted small">Date: <?= formatDate($invoice['invoice_date']) ?></div>
          </div>
          <div class="text-end"><?= statusBadge($invoice['status']) ?></div>
        </div>
        <div class="row mb-4">
          <div class="col-md-6">
            <div class="fw-semibold small text-muted mb-1">BILL TO</div>
            <div class="fw-semibold"><?= e($invoice['first_name'] . ' ' . $invoice['last_name']) ?></div>
            <div class="small text-muted"><?= e($invoice['patient_code']) ?></div>
            <div class="small text-muted"><?= e($invoice['phone'] ?: '') ?></div>
            <div class="small text-muted"><?= e($invoice['address'] ?: '') ?></div>
          </div>
        </div>

        <table class="table table-sm">
          <thead><tr><th>Type</th><th>Description</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Line Total</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td class="text-capitalize"><?= e($it['item_type']) ?></td>
              <td><?= e($it['description']) ?></td>
              <td class="text-end"><?= $it['quantity'] ?></td>
              <td class="text-end"><?= formatMoney($it['unit_price']) ?></td>
              <td class="text-end"><?= formatMoney($it['line_total']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>

        <div class="row justify-content-end">
          <div class="col-md-5">
            <table class="table table-sm mb-0">
              <tr><td>Subtotal</td><td class="text-end"><?= formatMoney($invoice['subtotal']) ?></td></tr>
              <tr><td>Discount</td><td class="text-end">-<?= formatMoney($invoice['discount']) ?></td></tr>
              <tr><td>Tax</td><td class="text-end"><?= formatMoney($invoice['tax']) ?></td></tr>
              <tr class="fw-bold border-top"><td>Total</td><td class="text-end"><?= formatMoney($invoice['total_amount']) ?></td></tr>
              <tr><td>Paid</td><td class="text-end text-teal fw-semibold"><?= formatMoney($invoice['amount_paid']) ?></td></tr>
              <tr class="fw-bold"><td>Balance Due</td><td class="text-end <?= $invoice['balance'] > 0 ? 'text-danger' : '' ?>"><?= formatMoney($invoice['balance']) ?></td></tr>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-card no-print">
      <div class="mt-card-header"><h5><i class="bi bi-clock-history text-teal me-1"></i> Payment History</h5></div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Received By</th></tr></thead>
          <tbody>
          <?php if (empty($payments)): ?>
            <tr><td colspan="5" class="mt-empty">No payments recorded yet.</td></tr>
          <?php else: foreach ($payments as $pay): ?>
            <tr>
              <td><?= formatDate($pay['paid_at'], 'd M Y, h:i A') ?></td>
              <td class="fw-semibold text-teal"><?= formatMoney($pay['amount']) ?></td>
              <td class="text-capitalize"><?= e(str_replace('_',' ',$pay['payment_method'])) ?></td>
              <td><?= e($pay['reference_no'] ?: '—') ?></td>
              <td><?= e($pay['received_by_name'] ?: '—') ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php if (in_array($user['role'], ['admin','receptionist'], true) && (float) $invoice['balance'] > 0): ?>
  <div class="col-lg-4 no-print">
    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-cash-coin text-teal me-1"></i> Record Payment</h5></div>
      <div class="mt-card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="POST">
          <?= csrfField() ?>
          <div class="mb-3">
            <label class="form-label">Amount (Balance: <?= formatMoney($invoice['balance']) ?>)</label>
            <input type="number" step="0.01" min="0.01" max="<?= $invoice['balance'] ?>" name="amount" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Payment method</label>
            <select name="payment_method" class="form-select">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="mobile_money">Mobile Money</option>
              <option value="insurance">Insurance</option>
              <option value="bank_transfer">Bank Transfer</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Reference no. (optional)</label>
            <input type="text" name="reference_no" class="form-control">
          </div>
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Record Payment</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<style>@media print { .no-print, .mt-sidebar, .mt-topbar, .mt-footer { display: none !important; } .mt-main { margin-left: 0 !important; } }</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
