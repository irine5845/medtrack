<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();
$user = currentUser();
$pdo = getDB();
$pageTitle = 'Dashboard';

// ---- Stats ----
$totalPatients = (int) $pdo->query("SELECT COUNT(*) FROM patients WHERE status='active'")->fetchColumn();

$todayApptStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()" . ($user['role'] === 'doctor' ? " AND doctor_id = ?" : ""));
$user['role'] === 'doctor' ? $todayApptStmt->execute([$user['id']]) : $todayApptStmt->execute();
$todayAppointments = (int) $todayApptStmt->fetchColumn();

$revenueStmt = $pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM invoices WHERE MONTH(invoice_date) = MONTH(CURDATE()) AND YEAR(invoice_date) = YEAR(CURDATE())");
$monthRevenue = (float) $revenueStmt->fetchColumn();

$outstandingStmt = $pdo->query("SELECT COALESCE(SUM(balance),0) FROM invoices WHERE status IN ('unpaid','partial')");
$outstanding = (float) $outstandingStmt->fetchColumn();

// ---- Today's appointment list ----
$sql = "SELECT a.*, p.first_name, p.last_name, p.patient_code, u.full_name AS doctor_name
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        JOIN users u ON u.id = a.doctor_id
        WHERE a.appointment_date = CURDATE()";
if ($user['role'] === 'doctor') {
    $sql .= " AND a.doctor_id = " . (int) $user['id'];
}
$sql .= " ORDER BY a.start_time ASC";
$todayList = $pdo->query($sql)->fetchAll();

// ---- Recent patients ----
$recentPatients = $pdo->query("SELECT * FROM patients ORDER BY created_at DESC LIMIT 5")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="mt-stat mt-stat-teal">
      <div class="mt-stat-icon"><i class="bi bi-people-fill"></i></div>
      <div><div class="mt-stat-value"><?= number_format($totalPatients) ?></div><div class="mt-stat-label">Registered patients</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="mt-stat mt-stat-clay">
      <div class="mt-stat-icon"><i class="bi bi-calendar2-check-fill"></i></div>
      <div><div class="mt-stat-value"><?= number_format($todayAppointments) ?></div><div class="mt-stat-label">Today's appointments</div></div>
    </div>
  </div>
  <?php if (in_array($user['role'], ['admin'], true)): ?>
  <div class="col-6 col-lg-3">
    <div class="mt-stat mt-stat-blue">
      <div class="mt-stat-icon"><i class="bi bi-cash-coin"></i></div>
      <div><div class="mt-stat-value"><?= formatMoney($monthRevenue) ?></div><div class="mt-stat-label">Revenue this month</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="mt-stat mt-stat-amber">
      <div class="mt-stat-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
      <div><div class="mt-stat-value"><?= formatMoney($outstanding) ?></div><div class="mt-stat-label">Outstanding balance</div></div>
    </div>
  </div>
  <?php endif; ?>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="mt-card">
      <div class="mt-card-header">
        <h5><i class="bi bi-calendar2-week text-teal me-1"></i> Today's Appointments</h5>
        <a href="<?= BASE_URL ?>/pages/appointments/index.php" class="btn btn-sm btn-outline-primary">View all</a>
      </div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Time</th><th>Patient</th><th>Doctor</th><th>Reason</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (empty($todayList)): ?>
            <tr><td colspan="5" class="mt-empty"><i class="bi bi-calendar-x d-block mb-2"></i>No appointments scheduled for today.</td></tr>
          <?php else: foreach ($todayList as $a): ?>
            <tr>
              <td><?= formatTime($a['start_time']) ?> – <?= formatTime($a['end_time']) ?></td>
              <td><?= e($a['first_name'] . ' ' . $a['last_name']) ?> <span class="text-muted small">(<?= e($a['patient_code']) ?>)</span></td>
              <td><?= e($a['doctor_name']) ?></td>
              <td><?= e($a['reason'] ?: '—') ?></td>
              <td><?= statusBadge($a['status']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="mt-card">
      <div class="mt-card-header">
        <h5><i class="bi bi-person-plus text-teal me-1"></i> Recently Registered</h5>
        <a href="<?= BASE_URL ?>/pages/patients/index.php" class="btn btn-sm btn-outline-primary">View all</a>
      </div>
      <div class="table-responsive">
        <table class="table mb-0">
          <tbody>
          <?php if (empty($recentPatients)): ?>
            <tr><td class="mt-empty"><i class="bi bi-people d-block mb-2"></i>No patients registered yet.</td></tr>
          <?php else: foreach ($recentPatients as $p): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="mt-avatar-sm"><?= e(strtoupper(substr($p['first_name'],0,1))) ?></div>
                  <div>
                    <div class="fw-semibold"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></div>
                    <div class="small text-muted"><?= e($p['patient_code']) ?> · <?= e($p['phone'] ?: 'No phone') ?></div>
                  </div>
                </div>
              </td>
              <td class="text-end"><a href="<?= BASE_URL ?>/pages/patients/view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-right"></i></a></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-card mt-4">
      <div class="mt-card-body">
        <h5 class="fw-bold mb-3" style="color:var(--mt-teal-900);font-size:1rem;"><i class="bi bi-lightning-charge-fill text-teal me-1"></i> Quick Actions</h5>
        <div class="d-grid gap-2">
          <a href="<?= BASE_URL ?>/pages/patients/create.php" class="btn btn-primary text-start"><i class="bi bi-person-plus me-2"></i>Register new patient</a>
          <a href="<?= BASE_URL ?>/pages/appointments/create.php" class="btn btn-outline-primary text-start"><i class="bi bi-calendar-plus me-2"></i>Book appointment</a>
          <?php if (in_array($user['role'], ['admin','receptionist'], true)): ?>
          <a href="<?= BASE_URL ?>/pages/billing/create.php" class="btn btn-outline-primary text-start"><i class="bi bi-receipt me-2"></i>Create invoice</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
