<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin']);
$pdo = getDB();
$pageTitle = 'Add Staff Member';
$errors = [];

$form = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'receptionist', 'specialization' => '', 'department_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';

    if ($form['full_name'] === '' || $form['email'] === '' || $password === '') {
        $errors[] = 'Full name, email, and password are required.';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $check->execute([$form['email']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'A staff member with this email already exists.';
        }
    }

    if (empty($errors)) {
        $prefix = ['admin' => 'ADM', 'doctor' => 'DOC', 'receptionist' => 'REC'][$form['role']] ?? 'STF';
        $count = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = '{$form['role']}'")->fetchColumn() + 1;
        $staffCode = sprintf('%s-%03d', $prefix, $count);

        $stmt = $pdo->prepare("INSERT INTO users (staff_code, full_name, email, phone, password_hash, role, specialization, department_id)
            VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $staffCode, $form['full_name'], $form['email'], $form['phone'] ?: null,
            password_hash($password, PASSWORD_DEFAULT), $form['role'],
            $form['role'] === 'doctor' ? ($form['specialization'] ?: null) : null,
            $form['department_id'] ?: null,
        ]);
        $newId = $pdo->lastInsertId();
        logAudit(currentUser()['id'], 'staff_created', 'user', (int) $newId, "Added staff member {$staffCode} ({$form['role']})");
        flash('success', "Staff member {$staffCode} added successfully.");
        redirect(BASE_URL . '/pages/staff/index.php');
    }
}

$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header"><h5><i class="bi bi-person-plus text-teal me-1"></i> Add Staff Member</h5></div>
  <div class="mt-card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Full name *</label><input type="text" name="full_name" class="form-control" required value="<?= e($form['full_name']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required value="<?= e($form['email']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($form['phone']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Temporary password *</label><input type="password" name="password" class="form-control" required minlength="8"></div>
        <div class="col-md-6">
          <label class="form-label">Role *</label>
          <select name="role" id="roleSelect" class="form-select">
            <option value="receptionist" <?= $form['role']==='receptionist'?'selected':'' ?>>Receptionist</option>
            <option value="doctor" <?= $form['role']==='doctor'?'selected':'' ?>>Doctor</option>
            <option value="admin" <?= $form['role']==='admin'?'selected':'' ?>>Administrator</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Specialization (doctors)</label><input type="text" name="specialization" class="form-control" value="<?= e($form['specialization']) ?>"></div>
        <div class="col-md-6">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-select">
            <option value="">None</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= (string) $form['department_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Add Staff Member</button>
        <a href="<?= BASE_URL ?>/pages/staff/index.php" class="btn btn-light">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
