<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin', 'doctor']);
$pdo = getDB();
$user = currentUser();
$pageTitle = 'New Visit Record';
$errors = [];

$presetPatientId = (int) ($_GET['patient_id'] ?? 0);
$presetApptId = (int) ($_GET['appointment_id'] ?? 0);

$form = [
    'patient_id' => $presetPatientId ?: '', 'doctor_id' => $user['role'] === 'doctor' ? $user['id'] : '',
    'appointment_id' => $presetApptId ?: '', 'visit_date' => date('Y-m-d'), 'chief_complaint' => '',
    'diagnosis' => '', 'consultation_notes' => '', 'temperature_c' => '', 'blood_pressure' => '',
    'pulse_rate' => '', 'respiratory_rate' => '', 'weight_kg' => '', 'height_cm' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? '');
    }
    if ($user['role'] === 'doctor') {
        $form['doctor_id'] = $user['id'];
    }

    if (!$form['patient_id'] || !$form['doctor_id'] || !$form['visit_date']) {
        $errors[] = 'Patient, doctor, and visit date are required.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO medical_records
                (patient_id, doctor_id, appointment_id, visit_date, chief_complaint, diagnosis, consultation_notes,
                 temperature_c, blood_pressure, pulse_rate, respiratory_rate, weight_kg, height_cm)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $form['patient_id'], $form['doctor_id'], $form['appointment_id'] ?: null, $form['visit_date'],
                $form['chief_complaint'] ?: null, $form['diagnosis'] ?: null, $form['consultation_notes'] ?: null,
                $form['temperature_c'] ?: null, $form['blood_pressure'] ?: null, $form['pulse_rate'] ?: null,
                $form['respiratory_rate'] ?: null, $form['weight_kg'] ?: null, $form['height_cm'] ?: null,
            ]);
            $recordId = (int) $pdo->lastInsertId();

            // Prescriptions
            $medNames = $_POST['med_name'] ?? [];
            $dosages = $_POST['dosage'] ?? [];
            $freqs = $_POST['frequency'] ?? [];
            $durations = $_POST['duration'] ?? [];
            $instructions = $_POST['rx_instructions'] ?? [];
            $rxStmt = $pdo->prepare("INSERT INTO prescriptions (medical_record_id, medication_name, dosage, frequency, duration, instructions) VALUES (?,?,?,?,?,?)");
            foreach ($medNames as $i => $name) {
                $name = trim($name);
                if ($name === '') continue;
                $rxStmt->execute([$recordId, $name, trim($dosages[$i] ?? ''), trim($freqs[$i] ?? ''), trim($durations[$i] ?? ''), trim($instructions[$i] ?? '')]);
            }

            // Lab / imaging results
            $testNames = $_POST['test_name'] ?? [];
            $resultValues = $_POST['result_value'] ?? [];
            $refRanges = $_POST['reference_range'] ?? [];
            $labStmt = $pdo->prepare("INSERT INTO lab_results (medical_record_id, test_name, result_value, reference_range, result_date) VALUES (?,?,?,?,?)");
            foreach ($testNames as $i => $test) {
                $test = trim($test);
                if ($test === '') continue;
                $labStmt->execute([$recordId, $test, trim($resultValues[$i] ?? ''), trim($refRanges[$i] ?? ''), $form['visit_date']]);
            }

            if ($form['appointment_id']) {
                $pdo->prepare("UPDATE appointments SET status='completed' WHERE id=?")->execute([$form['appointment_id']]);
            }

            $pdo->commit();
            logAudit($user['id'], 'medical_record_created', 'medical_record', $recordId, "Created visit record for patient #{$form['patient_id']}");
            flash('success', 'Visit record saved successfully.');
            redirect(BASE_URL . '/pages/emr/view.php?id=' . $recordId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to save visit record: ' . $e->getMessage();
        }
    }
}

$patients = $pdo->query("SELECT id, first_name, last_name, patient_code FROM patients WHERE status='active' ORDER BY first_name")->fetchAll();
$doctors = $pdo->query("SELECT id, full_name FROM users WHERE role='doctor' AND status='active' ORDER BY full_name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header"><h5><i class="bi bi-file-earmark-medical text-teal me-1"></i> New Consultation / Visit Record</h5></div>
  <div class="mt-card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label">Patient *</label>
          <select name="patient_id" class="form-select" required <?= $presetPatientId ? 'disabled' : '' ?>>
            <option value="">Select patient…</option>
            <?php foreach ($patients as $p): ?>
              <option value="<?= $p['id'] ?>" <?= (string) $form['patient_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['first_name'] . ' ' . $p['last_name']) ?> (<?= e($p['patient_code']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <?php if ($presetPatientId): ?><input type="hidden" name="patient_id" value="<?= $presetPatientId ?>"><?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Doctor *</label>
          <?php if ($user['role'] === 'doctor'): ?>
            <input type="text" class="form-control" value="<?= e($user['full_name']) ?>" disabled>
            <input type="hidden" name="doctor_id" value="<?= $user['id'] ?>">
          <?php else: ?>
            <select name="doctor_id" class="form-select" required>
              <option value="">Select doctor…</option>
              <?php foreach ($doctors as $d): ?>
                <option value="<?= $d['id'] ?>"><?= e($d['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Visit date *</label>
          <input type="date" name="visit_date" class="form-control" required value="<?= e($form['visit_date']) ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Chief complaint</label>
          <input type="text" name="chief_complaint" class="form-control" value="<?= e($form['chief_complaint']) ?>">
        </div>
      </div>

      <div class="section-title">Vital Signs</div>
      <div class="row g-3 mb-3">
        <div class="col-md-2"><label class="form-label">Temp (°C)</label><input type="number" step="0.1" name="temperature_c" class="form-control" value="<?= e($form['temperature_c']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Blood pressure</label><input type="text" name="blood_pressure" placeholder="120/80" class="form-control" value="<?= e($form['blood_pressure']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Pulse (bpm)</label><input type="number" name="pulse_rate" class="form-control" value="<?= e($form['pulse_rate']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Resp. rate</label><input type="number" name="respiratory_rate" class="form-control" value="<?= e($form['respiratory_rate']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Weight (kg)</label><input type="number" step="0.1" name="weight_kg" class="form-control" value="<?= e($form['weight_kg']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Height (cm)</label><input type="number" step="0.1" name="height_cm" class="form-control" value="<?= e($form['height_cm']) ?>"></div>
      </div>

      <div class="section-title">Diagnosis & Notes</div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Diagnosis</label><textarea name="diagnosis" class="form-control" rows="3"><?= e($form['diagnosis']) ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Consultation notes</label><textarea name="consultation_notes" class="form-control" rows="3"><?= e($form['consultation_notes']) ?></textarea></div>
      </div>

      <div class="section-title d-flex justify-content-between align-items-center">
        <span>Prescriptions</span>
        <button type="button" id="addPrescriptionRow" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> Add medication</button>
      </div>
      <div class="table-responsive mb-4">
        <table class="table table-sm align-middle">
          <thead><tr><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th><th></th></tr></thead>
          <tbody id="prescriptionRowsBody">
            <tr>
              <td><input type="text" class="form-control form-control-sm" name="med_name[]" placeholder="Medication name"></td>
              <td><input type="text" class="form-control form-control-sm" name="dosage[]" placeholder="e.g. 500mg"></td>
              <td><input type="text" class="form-control form-control-sm" name="frequency[]" placeholder="e.g. 3x daily"></td>
              <td><input type="text" class="form-control form-control-sm" name="duration[]" placeholder="e.g. 5 days"></td>
              <td><input type="text" class="form-control form-control-sm" name="rx_instructions[]" placeholder="Instructions"></td>
              <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-rx"><i class="bi bi-trash"></i></button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="section-title">Laboratory / Imaging Results</div>
      <div class="row g-3 mb-2">
        <div class="col-md-4"><input type="text" class="form-control" name="test_name[]" placeholder="Test name, e.g. Full Blood Count"></div>
        <div class="col-md-4"><input type="text" class="form-control" name="result_value[]" placeholder="Result value"></div>
        <div class="col-md-4"><input type="text" class="form-control" name="reference_range[]" placeholder="Reference range"></div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Visit Record</button>
        <a href="<?= BASE_URL ?>/pages/emr/index.php" class="btn btn-light">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
