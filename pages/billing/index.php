<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();
$pdo = getDB();
$pageTitle = 'Billing & Invoices';

$statusFilter = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');

$sql = "SELECT i.*, p.first_name, p.last_name, p.patient_code
        FROM invoices i JOIN patients p ON p.id = i.patient_id WHERE 1=1";
$params = [];
if ($statusFilter) {
    $sql .= " AND i.status = ?";
    $params[] = $statusFilter;
}
if ($q !== '') {
    $sql .= " AND (p.first_name LIKE ? OR p.last_name LIKE ? OR i.invoice_no LIKE ?)";
    $like = "%{$q}%";
    array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY i.invoice_date DESC, i.id DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

$totals = $pdo->query("SELECT
    COALESCE(SUM(total_amount),0) AS billed,
    COALESCE(SUM(amount_paid),0) AS collected,
    COALESCE(SUM(balance),0) AS outstanding
    FROM invoices")->fetch();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="mt-stat mt-stat-teal"><div class="mt-stat-icon"><i class="bi bi-receipt"></i></div>
      <div><div class="mt-stat-value"><?= formatMoney($totals['billed']) ?></div><div class="mt-stat-label">Total billed</div></div></div>
  </div>
  <div class="col-md-4">
    <div class="mt-stat mt-stat-blue"><div class="mt-stat-icon"><i class="bi bi-cash-coin"></i></div>
      <div><div class="mt-stat-value"><?= formatMoney($totals['collected']) ?></div><div class="mt-stat-label">Total collected</div></div></div>
  </div>
  <div class="col-md-4">
    <div class="mt-stat mt-stat-amber"><div class="mt-stat-icon"><i class="bi bi-exclamation-circle"></i></div>
      <div><div class="mt-stat-value"><?= formatMoney($totals['outstanding']) ?></div><div class="mt-stat-label">Outstanding</div></div></div>
  </div>
</div>

<div class="mt-card">
  <div class="mt-card-header">
    <h5><i class="bi bi-receipt text-teal me-1"></i> Invoices</h5>
    <a href="<?= BASE_URL ?>/pages/billing/create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Create Invoice</a>
  </div>
  <div class="mt-card-body pb-0">
    <form method="GET" class="row g-2 mb-1">
      <div class="col-md-4">
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Search patient or invoice #…" value="<?= e($q) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <select name="status" class="form-select">
          <option value="">All statuses</option>
          <?php foreach (['unpaid','partial','paid','void'] as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>Invoice #</th><th>Patient</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($invoices)): ?>
        <tr><td colspan="8" class="mt-empty"><i class="bi bi-receipt d-block mb-2"></i>No invoices found.</td></tr>
      <?php else: foreach ($invoices as $inv): ?>
        <tr>
          <td class="fw-semibold"><?= e($inv['invoice_no']) ?></td>
          <td><?= e($inv['first_name'] . ' ' . $inv['last_name']) ?> <span class="text-muted small">(<?= e($inv['patient_code']) ?>)</span></td>
          <td><?= formatDate($inv['invoice_date']) ?></td>
          <td class="text-end"><?= formatMoney($inv['total_amount']) ?></td>
          <td class="text-end"><?= formatMoney($inv['amount_paid']) ?></td>
          <td class="text-end fw-semibold <?= $inv['balance'] > 0 ? 'text-danger' : '' ?>"><?= formatMoney($inv['balance']) ?></td>
          <td><?= statusBadge($inv['status']) ?></td>
          <td class="text-end"><a href="<?= BASE_URL ?>/pages/billing/view.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
