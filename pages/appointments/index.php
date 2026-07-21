<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();
$pdo = getDB();
$user = currentUser();
$pageTitle = 'Appointments';

$date = $_GET['date'] ?? date('Y-m-d');
$statusFilter = $_GET['status'] ?? '';
$doctorFilter = $_GET['doctor_id'] ?? '';

$sql = "SELECT a.*, p.first_name, p.last_name, p.patient_code, u.full_name AS doctor_name
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        JOIN users u ON u.id = a.doctor_id
        WHERE a.appointment_date = ?";
$params = [$date];

if ($user['role'] === 'doctor') {
    $sql .= " AND a.doctor_id = ?";
    $params[] = $user['id'];
} elseif ($doctorFilter) {
    $sql .= " AND a.doctor_id = ?";
    $params[] = $doctorFilter;
}
if ($statusFilter) {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY a.start_time ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$doctors = $pdo->query("SELECT id, full_name FROM users WHERE role='doctor' AND status='active' ORDER BY full_name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header">
    <h5><i class="bi bi-calendar2-week text-teal me-1"></i> Appointments</h5>
    <a href="<?= BASE_URL ?>/pages/appointments/create.php" class="btn btn-primary btn-sm"><i class="bi bi-calendar-plus me-1"></i>Book Appointment</a>
  </div>
  <div class="mt-card-body pb-0">
    <form method="GET" class="row g-2 align-items-end mb-1">
      <div class="col-md-3">
        <label class="form-label mb-1">Date</label>
        <input type="date" name="date" class="form-control" value="<?= e($date) ?>">
      </div>
      <?php if ($user['role'] !== 'doctor'): ?>
      <div class="col-md-3">
        <label class="form-label mb-1">Doctor</label>
        <select name="doctor_id" class="form-select">
          <option value="">All doctors</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $doctorFilter == $d['id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-3">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select">
          <option value="">All statuses</option>
          <?php foreach (['scheduled','confirmed','completed','cancelled','no_show'] as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
      <div class="col-auto"><a href="<?= BASE_URL ?>/pages/appointments/index.php" class="btn btn-light">Today</a></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>Time</th><th>Patient</th><th>Doctor</th><th>Reason</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($appointments)): ?>
        <tr><td colspan="6" class="mt-empty"><i class="bi bi-calendar-x d-block mb-2"></i>No appointments found for this date.</td></tr>
      <?php else: foreach ($appointments as $a): ?>
        <tr>
          <td><?= formatTime($a['start_time']) ?> – <?= formatTime($a['end_time']) ?></td>
          <td><a href="<?= BASE_URL ?>/pages/patients/view.php?id=<?= $a['patient_id'] ?>"><?= e($a['first_name'] . ' ' . $a['last_name']) ?></a> <span class="text-muted small">(<?= e($a['patient_code']) ?>)</span></td>
          <td><?= e($a['doctor_name']) ?></td>
          <td><?= e($a['reason'] ?: '—') ?></td>
          <td><?= statusBadge($a['status']) ?></td>
          <td class="text-end">
            <a href="<?= BASE_URL ?>/pages/appointments/edit.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-light" title="Manage"><i class="bi bi-pencil"></i></a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
