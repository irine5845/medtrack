<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();
$pdo = getDB();
$user = currentUser();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$id]);
$patient = $stmt->fetch();
if (!$patient) {
    flash('error', 'Patient not found.');
    redirect(BASE_URL . '/pages/patients/index.php');
}
$pageTitle = $patient['first_name'] . ' ' . $patient['last_name'];

$appointments = $pdo->prepare("SELECT a.*, u.full_name AS doctor_name FROM appointments a JOIN users u ON u.id = a.doctor_id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT 15");
$appointments->execute([$id]);
$appointments = $appointments->fetchAll();

$records = $pdo->prepare("SELECT r.*, u.full_name AS doctor_name FROM medical_records r JOIN users u ON u.id = r.doctor_id WHERE r.patient_id = ? ORDER BY r.visit_date DESC LIMIT 15");
$records->execute([$id]);
$records = $records->fetchAll();

$invoices = $pdo->prepare("SELECT * FROM invoices WHERE patient_id = ? ORDER BY invoice_date DESC LIMIT 15");
$invoices->execute([$id]);
$invoices = $invoices->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card mb-3">
  <div class="mt-card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3">
      <div class="mt-avatar" style="width:56px;height:56px;font-size:1.4rem;"><?= e(strtoupper(substr($patient['first_name'],0,1))) ?></div>
      <div>
        <h4 class="fw-bold mb-0" style="color:var(--mt-teal-900);"><?= e($patient['first_name'] . ' ' . $patient['last_name']) ?></h4>
        <div class="text-muted small">
          <?= e($patient['patient_code']) ?> ·
          <?= $patient['gender'] ? ucfirst(e($patient['gender'])) : 'Gender N/A' ?> ·
          <?= calculateAge($patient['date_of_birth']) !== null ? calculateAge($patient['date_of_birth']) . ' yrs' : 'DOB N/A' ?> ·
          <?= statusBadge($patient['status']) ?>
        </div>
      </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= BASE_URL ?>/pages/appointments/create.php?patient_id=<?= $id ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar-plus me-1"></i>Book Appointment</a>
      <?php if (in_array($user['role'], ['admin','doctor'], true)): ?>
      <a href="<?= BASE_URL ?>/pages/emr/create.php?patient_id=<?= $id ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-medical me-1"></i>New Visit Record</a>
      <?php endif; ?>
      <?php if (in_array($user['role'], ['admin','receptionist'], true)): ?>
      <a href="<?= BASE_URL ?>/pages/billing/create.php?patient_id=<?= $id ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt me-1"></i>New Invoice</a>
      <a href="<?= BASE_URL ?>/pages/patients/edit.php?id=<?= $id ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="mt-card mb-3">
      <div class="mt-card-header"><h5><i class="bi bi-person-lines-fill text-teal me-1"></i> Contact Info</h5></div>
      <div class="mt-card-body small">
        <p class="mb-2"><i class="bi bi-telephone text-teal me-2"></i><?= e($patient['phone'] ?: 'Not provided') ?></p>
        <p class="mb-2"><i class="bi bi-envelope text-teal me-2"></i><?= e($patient['email'] ?: 'Not provided') ?></p>
        <p class="mb-2"><i class="bi bi-geo-alt text-teal me-2"></i><?= e($patient['address'] ?: 'Not provided') ?></p>
        <hr>
        <p class="mb-1 fw-semibold">Emergency Contact</p>
        <p class="mb-0 text-muted"><?= e($patient['emergency_contact_name'] ?: '—') ?> <?= $patient['emergency_contact_phone'] ? '· ' . e($patient['emergency_contact_phone']) : '' ?></p>
      </div>
    </div>

    <div class="mt-card mb-3">
      <div class="mt-card-header"><h5><i class="bi bi-shield-plus text-teal me-1"></i> Insurance</h5></div>
      <div class="mt-card-body small">
        <p class="mb-1"><strong>Provider:</strong> <?= e($patient['insurance_provider'] ?: 'None on file') ?></p>
        <p class="mb-0"><strong>Policy No.:</strong> <?= e($patient['insurance_policy_no'] ?: '—') ?></p>
      </div>
    </div>

    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-clipboard2-pulse text-teal me-1"></i> Medical Background</h5></div>
      <div class="mt-card-body small">
        <p class="mb-1"><strong>Blood group:</strong> <?= e($patient['blood_group'] ?: '—') ?></p>
        <p class="mb-1"><strong>Allergies:</strong> <?= e($patient['known_allergies'] ?: 'None recorded') ?></p>
        <p class="mb-0"><strong>Chronic conditions:</strong> <?= e($patient['chronic_conditions'] ?: 'None recorded') ?></p>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="mt-card mb-3">
      <div class="mt-card-header"><h5><i class="bi bi-calendar2-week text-teal me-1"></i> Appointment History</h5></div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Reason</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (empty($appointments)): ?>
            <tr><td colspan="5" class="mt-empty">No appointments on record.</td></tr>
          <?php else: foreach ($appointments as $a): ?>
            <tr>
              <td><?= formatDate($a['appointment_date']) ?></td>
              <td><?= formatTime($a['start_time']) ?></td>
              <td><?= e($a['doctor_name']) ?></td>
              <td><?= e($a['reason'] ?: '—') ?></td>
              <td><?= statusBadge($a['status']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if (in_array($user['role'], ['admin','doctor'], true)): ?>
    <div class="mt-card mb-3">
      <div class="mt-card-header"><h5><i class="bi bi-file-earmark-medical text-teal me-1"></i> Clinical Visit History</h5></div>
      <div class="mt-card-body">
        <?php if (empty($records)): ?>
          <div class="mt-empty">No consultation notes recorded yet.</div>
        <?php else: foreach ($records as $r): ?>
          <div class="border-bottom pb-3 mb-3">
            <div class="d-flex justify-content-between">
              <div class="fw-semibold"><?= formatDate($r['visit_date']) ?> — Dr. <?= e($r['doctor_name']) ?></div>
              <a href="<?= BASE_URL ?>/pages/emr/view.php?id=<?= $r['id'] ?>" class="small text-teal">View full record →</a>
            </div>
            <div class="small text-muted mb-1"><?= e($r['chief_complaint'] ?: 'No chief complaint recorded') ?></div>
            <div class="small"><strong>Diagnosis:</strong> <?= e($r['diagnosis'] ?: '—') ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="mt-card">
      <div class="mt-card-header"><h5><i class="bi bi-receipt text-teal me-1"></i> Billing History</h5></div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Invoice #</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Balance</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (empty($invoices)): ?>
            <tr><td colspan="5" class="mt-empty">No invoices on record.</td></tr>
          <?php else: foreach ($invoices as $inv): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/pages/billing/view.php?id=<?= $inv['id'] ?>"><?= e($inv['invoice_no']) ?></a></td>
              <td><?= formatDate($inv['invoice_date']) ?></td>
              <td class="text-end"><?= formatMoney($inv['total_amount']) ?></td>
              <td class="text-end"><?= formatMoney($inv['balance']) ?></td>
              <td><?= statusBadge($inv['status']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
