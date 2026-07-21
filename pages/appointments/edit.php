<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin', 'receptionist', 'doctor']);
$pdo = getDB();
$pageTitle = 'Manage Appointment';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT a.*, p.first_name, p.last_name, p.patient_code FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.id = ?");
$stmt->execute([$id]);
$appt = $stmt->fetch();
if (!$appt) {
    flash('error', 'Appointment not found.');
    redirect(BASE_URL . '/pages/appointments/index.php');
}

$errors = [];
$form = $appt;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (['doctor_id','appointment_date','start_time','end_time','reason','notes','status'] as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }

    if ($form['end_time'] <= $form['start_time']) {
        $errors[] = 'End time must be after the start time.';
    } elseif (hasAppointmentConflict($pdo, (int) $form['doctor_id'], $form['appointment_date'], $form['start_time'], $form['end_time'], $id)) {
        $errors[] = 'This doctor already has an overlapping appointment at the selected time.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE appointments SET doctor_id=?, appointment_date=?, start_time=?, end_time=?, reason=?, notes=?, status=? WHERE id=?");
        $stmt->execute([$form['doctor_id'], $form['appointment_date'], $form['start_time'], $form['end_time'], $form['reason'] ?: null, $form['notes'] ?: null, $form['status'], $id]);
        logAudit(currentUser()['id'], 'appointment_updated', 'appointment', $id, "Updated appointment status to {$form['status']}");
        flash('success', 'Appointment updated.');
        redirect(BASE_URL . '/pages/appointments/index.php?date=' . $form['appointment_date']);
    }
}

$doctors = $pdo->query("SELECT id, full_name FROM users WHERE role='doctor' AND status='active' ORDER BY full_name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header">
    <h5><i class="bi bi-calendar-check text-teal me-1"></i> Manage Appointment</h5>
    <span class="text-muted small">Patient: <?= e($appt['first_name'] . ' ' . $appt['last_name']) ?> (<?= e($appt['patient_code']) ?>)</span>
  </div>
  <div class="mt-card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>
      <input type="hidden" id="appt_exclude_id" value="<?= $id ?>">
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">Doctor</label>
          <select name="doctor_id" id="appt_doctor_id" class="form-select">
            <?php foreach ($doctors as $d): ?>
              <option value="<?= $d['id'] ?>" <?= (string) $form['doctor_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['scheduled','confirmed','completed','cancelled','no_show'] as $s): ?>
              <option value="<?= $s ?>" <?= $form['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Date</label>
          <input type="date" name="appointment_date" id="appt_date" class="form-control" value="<?= e($form['appointment_date']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Start time</label>
          <input type="time" name="start_time" id="appt_start" class="form-control" value="<?= e(substr($form['start_time'],0,5)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">End time</label>
          <input type="time" name="end_time" id="appt_end" class="form-control" value="<?= e(substr($form['end_time'],0,5)) ?>">
        </div>
        <div class="col-12">
          <div id="conflictWarning" class="alert alert-warning d-none mb-0">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>Heads up — this doctor already has an overlapping appointment at this time.
          </div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Reason for visit</label>
          <input type="text" name="reason" class="form-control" value="<?= e($form['reason']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Notes</label>
          <input type="text" name="notes" class="form-control" value="<?= e($form['notes']) ?>">
        </div>
      </div>
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
        <a href="<?= BASE_URL ?>/pages/appointments/index.php" class="btn btn-light">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
