<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin']);
$pdo = getDB();
$pageTitle = 'Reports & Analytics';

$apptByStatus = $pdo->query("SELECT status, COUNT(*) c FROM appointments GROUP BY status")->fetchAll();
$doctorWorkload = $pdo->query("SELECT u.full_name, COUNT(a.id) c FROM users u LEFT JOIN appointments a ON a.doctor_id = u.id WHERE u.role='doctor' GROUP BY u.id ORDER BY c DESC")->fetchAll();
$visitTrend = $pdo->query("SELECT DATE_FORMAT(visit_date, '%Y-%m') ym, COUNT(*) c FROM medical_records GROUP BY ym ORDER BY ym DESC LIMIT 6")->fetchAll();
$revenueByMonth = $pdo->query("SELECT DATE_FORMAT(invoice_date, '%Y-%m') ym, SUM(total_amount) total, SUM(amount_paid) paid FROM invoices GROUP BY ym ORDER BY ym DESC LIMIT 6")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-calendar2-check text-teal me-1"></i> Appointments by Status</h5></div>
      <div class="mt-card-body">
        <table class="table mb-0">
          <thead><tr><th>Status</th><th class="text-end">Count</th></tr></thead>
          <tbody>
          <?php foreach ($apptByStatus as $row): ?>
            <tr><td><?= statusBadge($row['status']) ?></td><td class="text-end fw-semibold"><?= $row['c'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($apptByStatus)): ?><tr><td colspan="2" class="mt-empty">No appointment data yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-person-badge text-teal me-1"></i> Doctor Workload</h5></div>
      <div class="mt-card-body">
        <table class="table mb-0">
          <thead><tr><th>Doctor</th><th class="text-end">Appointments</th></tr></thead>
          <tbody>
          <?php foreach ($doctorWorkload as $row): ?>
            <tr><td><?= e($row['full_name']) ?></td><td class="text-end fw-semibold"><?= $row['c'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($doctorWorkload)): ?><tr><td colspan="2" class="mt-empty">No doctors registered yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-graph-up text-teal me-1"></i> Patient Visit Trend</h5></div>
      <div class="mt-card-body">
        <table class="table mb-0">
          <thead><tr><th>Month</th><th class="text-end">Visits</th></tr></thead>
          <tbody>
          <?php foreach ($visitTrend as $row): ?>
            <tr><td><?= e($row['ym']) ?></td><td class="text-end fw-semibold"><?= $row['c'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($visitTrend)): ?><tr><td colspan="2" class="mt-empty">No visit records yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-cash-stack text-teal me-1"></i> Revenue by Month</h5></div>
      <div class="mt-card-body">
        <table class="table mb-0">
          <thead><tr><th>Month</th><th class="text-end">Billed</th><th class="text-end">Collected</th></tr></thead>
          <tbody>
          <?php foreach ($revenueByMonth as $row): ?>
            <tr><td><?= e($row['ym']) ?></td><td class="text-end"><?= formatMoney($row['total']) ?></td><td class="text-end fw-semibold text-teal"><?= formatMoney($row['paid']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($revenueByMonth)): ?><tr><td colspan="3" class="mt-empty">No billing data yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
