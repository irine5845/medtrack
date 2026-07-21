<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin', 'receptionist', 'doctor']);
$pdo = getDB();
$pageTitle = 'Book Appointment';
$errors = [];

$presetPatientId = (int) ($_GET['patient_id'] ?? 0);

$form = [
    'patient_id' => $presetPatientId ?: '', 'doctor_id' => '', 'appointment_date' => date('Y-m-d'),
    'start_time' => '', 'end_time' => '', 'reason' => '', 'notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    if (!$form['patient_id'] || !$form['doctor_id'] || !$form['appointment_date'] || !$form['start_time'] || !$form['end_time']) {
        $errors[] = 'Please fill in patient, doctor, date, and time.';
    } elseif ($form['end_time'] <= $form['start_time']) {
        $errors[] = 'End time must be after the start time.';
    } elseif (hasAppointmentConflict($pdo, (int) $form['doctor_id'], $form['appointment_date'], $form['start_time'], $form['end_time'])) {
        $errors[] = 'This doctor already has an appointment that overlaps with the selected time. Please choose another slot.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, start_time, end_time, reason, notes, created_by)
            VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $form['patient_id'], $form['doctor_id'], $form['appointment_date'], $form['start_time'],
            $form['end_time'], $form['reason'] ?: null, $form['notes'] ?: null, currentUser()['id'],
        ]);
        $newId = $pdo->lastInsertId();
        logAudit(currentUser()['id'], 'appointment_created', 'appointment', (int) $newId, "Booked appointment for patient #{$form['patient_id']}");
        flash('success', 'Appointment booked successfully.');
        redirect(BASE_URL . '/pages/patients/view.php?id=' . $form['patient_id']);
    }
}

$patients = $pdo->query("SELECT id, first_name, last_name, patient_code FROM patients WHERE status='active' ORDER BY first_name")->fetchAll();
$doctors = $pdo->query("SELECT id, full_name, specialization FROM users WHERE role='doctor' AND status='active' ORDER BY full_name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header"><h5><i class="bi bi-calendar-plus text-teal me-1"></i> Book New Appointment</h5></div>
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
              <option value="<?= $p['id'] ?>" <?= (string) $form['patient_id'] === (string) $p['id'] ? 'selected' : '' ?>>
                <?= e($p['first_name'] . ' ' . $p['last_name']) ?> (<?= e($p['patient_code']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Doctor *</label>
          <select name="doctor_id" id="appt_doctor_id" class="form-select" required>
            <option value="">Select doctor…</option>
            <?php foreach ($doctors as $d): ?>
              <option value="<?= $d['id'] ?>" <?= (string) $form['doctor_id'] === (string) $d['id'] ? 'selected' : '' ?>>
                <?= e($d['full_name']) ?><?= $d['specialization'] ? ' — ' . e($d['specialization']) : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Date *</label>
          <input type="date" name="appointment_date" id="appt_date" class="form-control" required value="<?= e($form['appointment_date']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Start time *</label>
          <input type="time" name="start_time" id="appt_start" class="form-control" required value="<?= e($form['start_time']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">End time *</label>
          <input type="time" name="end_time" id="appt_end" class="form-control" required value="<?= e($form['end_time']) ?>">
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
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Book Appointment</button>
        <a href="<?= BASE_URL ?>/pages/appointments/index.php" class="btn btn-light">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
