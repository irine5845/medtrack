<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin', 'doctor']);
$pdo = getDB();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT r.*, p.first_name, p.last_name, p.patient_code, p.date_of_birth, p.gender, u.full_name AS doctor_name
    FROM medical_records r
    JOIN patients p ON p.id = r.patient_id
    JOIN users u ON u.id = r.doctor_id
    WHERE r.id = ?");
$stmt->execute([$id]);
$record = $stmt->fetch();
if (!$record) {
    flash('error', 'Medical record not found.');
    redirect(BASE_URL . '/pages/emr/index.php');
}
$pageTitle = 'Visit Record';

$rxStmt = $pdo->prepare("SELECT * FROM prescriptions WHERE medical_record_id = ?");
$rxStmt->execute([$id]);
$prescriptions = $rxStmt->fetchAll();

$labStmt = $pdo->prepare("SELECT * FROM lab_results WHERE medical_record_id = ?");
$labStmt->execute([$id]);
$labs = $labStmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card mb-3">
  <div class="mt-card-header">
    <h5><i class="bi bi-file-earmark-medical-fill text-teal me-1"></i> Visit Record — <?= formatDate($record['visit_date']) ?></h5>
    <a href="<?= BASE_URL ?>/pages/patients/view.php?id=<?= $record['patient_id'] ?>" class="btn btn-sm btn-light">Back to patient profile</a>
  </div>
  <div class="mt-card-body">
    <div class="row g-3 mb-3">
      <div class="col-md-4"><strong>Patient:</strong> <?= e($record['first_name'] . ' ' . $record['last_name']) ?> (<?= e($record['patient_code']) ?>)</div>
      <div class="col-md-4"><strong>Doctor:</strong> <?= e($record['doctor_name']) ?></div>
      <div class="col-md-4"><strong>Age / Gender:</strong> <?= calculateAge($record['date_of_birth']) ?? '—' ?> yrs, <?= ucfirst(e($record['gender'] ?: '—')) ?></div>
    </div>

    <div class="section-title">Chief Complaint</div>
    <p><?= nl2br(e($record['chief_complaint'] ?: 'None recorded')) ?></p>

    <div class="section-title">Vital Signs</div>
    <div class="row g-3 mb-3 text-center">
      <div class="col"><div class="mt-stat-value fs-5"><?= e($record['temperature_c'] ?: '—') ?></div><div class="mt-stat-label">Temp (°C)</div></div>
      <div class="col"><div class="mt-stat-value fs-5"><?= e($record['blood_pressure'] ?: '—') ?></div><div class="mt-stat-label">BP</div></div>
      <div class="col"><div class="mt-stat-value fs-5"><?= e($record['pulse_rate'] ?: '—') ?></div><div class="mt-stat-label">Pulse</div></div>
      <div class="col"><div class="mt-stat-value fs-5"><?= e($record['respiratory_rate'] ?: '—') ?></div><div class="mt-stat-label">Resp. rate</div></div>
      <div class="col"><div class="mt-stat-value fs-5"><?= e($record['weight_kg'] ?: '—') ?></div><div class="mt-stat-label">Weight (kg)</div></div>
      <div class="col"><div class="mt-stat-value fs-5"><?= e($record['height_cm'] ?: '—') ?></div><div class="mt-stat-label">Height (cm)</div></div>
    </div>

    <div class="section-title">Diagnosis</div>
    <p><?= nl2br(e($record['diagnosis'] ?: 'None recorded')) ?></p>

    <div class="section-title">Consultation Notes</div>
    <p><?= nl2br(e($record['consultation_notes'] ?: 'None recorded')) ?></p>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-capsule text-teal me-1"></i> Prescriptions</h5></div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th></tr></thead>
          <tbody>
          <?php if (empty($prescriptions)): ?>
            <tr><td colspan="5" class="mt-empty">No medication prescribed.</td></tr>
          <?php else: foreach ($prescriptions as $rx): ?>
            <tr><td><?= e($rx['medication_name']) ?></td><td><?= e($rx['dosage'] ?: '—') ?></td><td><?= e($rx['frequency'] ?: '—') ?></td><td><?= e($rx['duration'] ?: '—') ?></td><td><?= e($rx['instructions'] ?: '—') ?></td></tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-clipboard2-data text-teal me-1"></i> Lab / Imaging Results</h5></div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Test</th><th>Result</th><th>Reference</th></tr></thead>
          <tbody>
          <?php if (empty($labs)): ?>
            <tr><td colspan="3" class="mt-empty">No lab results recorded.</td></tr>
          <?php else: foreach ($labs as $lab): ?>
            <tr><td><?= e($lab['test_name']) ?></td><td><?= e($lab['result_value'] ?: '—') ?></td><td><?= e($lab['reference_range'] ?: '—') ?></td></tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
