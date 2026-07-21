<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin', 'receptionist']);
$pdo = getDB();
$pageTitle = 'Edit Patient';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$id]);
$patient = $stmt->fetch();
if (!$patient) {
    flash('error', 'Patient not found.');
    redirect(BASE_URL . '/pages/patients/index.php');
}

$errors = [];
$form = $patient;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $fields = ['first_name','last_name','date_of_birth','gender','phone','email','address',
        'emergency_contact_name','emergency_contact_phone','insurance_provider','insurance_policy_no',
        'blood_group','known_allergies','chronic_conditions','status'];
    foreach ($fields as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }

    if ($form['first_name'] === '' || $form['last_name'] === '') {
        $errors[] = 'First name and last name are required.';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE patients SET first_name=?, last_name=?, date_of_birth=?, gender=?, phone=?, email=?,
            address=?, emergency_contact_name=?, emergency_contact_phone=?, insurance_provider=?, insurance_policy_no=?,
            blood_group=?, known_allergies=?, chronic_conditions=?, status=? WHERE id=?");
        $stmt->execute([
            $form['first_name'], $form['last_name'], $form['date_of_birth'] ?: null, $form['gender'] ?: null,
            $form['phone'] ?: null, $form['email'] ?: null, $form['address'] ?: null,
            $form['emergency_contact_name'] ?: null, $form['emergency_contact_phone'] ?: null,
            $form['insurance_provider'] ?: null, $form['insurance_policy_no'] ?: null, $form['blood_group'] ?: null,
            $form['known_allergies'] ?: null, $form['chronic_conditions'] ?: null, $form['status'], $id,
        ]);
        logAudit(currentUser()['id'], 'patient_updated', 'patient', $id, "Updated patient {$patient['patient_code']}");
        flash('success', 'Patient details updated.');
        redirect(BASE_URL . '/pages/patients/view.php?id=' . $id);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header">
    <h5><i class="bi bi-pencil-square text-teal me-1"></i> Edit Patient — <?= e($patient['patient_code']) ?></h5>
    <a href="<?= BASE_URL ?>/pages/patients/view.php?id=<?= $id ?>" class="btn btn-sm btn-light">Back to profile</a>
  </div>
  <div class="mt-card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>

      <div class="section-title">Personal Details</div>
      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label">First name *</label><input type="text" name="first_name" class="form-control" required value="<?= e($form['first_name']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Last name *</label><input type="text" name="last_name" class="form-control" required value="<?= e($form['last_name']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Date of birth</label><input type="date" name="date_of_birth" class="form-control" value="<?= e($form['date_of_birth']) ?>"></div>
        <div class="col-md-4">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="">Select…</option>
            <option value="male" <?= $form['gender']==='male'?'selected':'' ?>>Male</option>
            <option value="female" <?= $form['gender']==='female'?'selected':'' ?>>Female</option>
            <option value="other" <?= $form['gender']==='other'?'selected':'' ?>>Other</option>
          </select>
        </div>
        <div class="col-md-4"><label class="form-label">Blood group</label><input type="text" name="blood_group" class="form-control" value="<?= e($form['blood_group']) ?>"></div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $form['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $form['status']==='inactive'?'selected':'' ?>>Inactive</option>
          </select>
        </div>
      </div>

      <div class="section-title">Contact Details</div>
      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($form['phone']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= e($form['address']) ?>"></div>
      </div>

      <div class="section-title">Emergency Contact</div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Contact name</label><input type="text" name="emergency_contact_name" class="form-control" value="<?= e($form['emergency_contact_name']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Contact phone</label><input type="text" name="emergency_contact_phone" class="form-control" value="<?= e($form['emergency_contact_phone']) ?>"></div>
      </div>

      <div class="section-title">Insurance</div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Insurance provider</label><input type="text" name="insurance_provider" class="form-control" value="<?= e($form['insurance_provider']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Policy number</label><input type="text" name="insurance_policy_no" class="form-control" value="<?= e($form['insurance_policy_no']) ?>"></div>
      </div>

      <div class="section-title">Medical Background</div>
      <div class="row g-3 mb-4">
        <div class="col-md-6"><label class="form-label">Known allergies</label><textarea name="known_allergies" class="form-control" rows="2"><?= e($form['known_allergies']) ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Chronic conditions</label><textarea name="chronic_conditions" class="form-control" rows="2"><?= e($form['chronic_conditions']) ?></textarea></div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
        <a href="<?= BASE_URL ?>/pages/patients/view.php?id=<?= $id ?>" class="btn btn-light">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
