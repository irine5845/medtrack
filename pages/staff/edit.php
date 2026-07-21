<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin']);
$pdo = getDB();
$pageTitle = 'Edit Staff Member';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$staffMember = $stmt->fetch();
if (!$staffMember) {
    flash('error', 'Staff member not found.');
    redirect(BASE_URL . '/pages/staff/index.php');
}

$errors = [];
$form = $staffMember;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (['full_name','email','phone','role','specialization','department_id','status'] as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }
    $newPassword = $_POST['password'] ?? '';

    if ($form['full_name'] === '' || $form['email'] === '') {
        $errors[] = 'Full name and email are required.';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($id === currentUser()['id'] && $form['status'] === 'inactive') {
        $errors[] = 'You cannot deactivate your own account.';
    }

    if (empty($errors)) {
        if ($newPassword !== '') {
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, role=?, specialization=?, department_id=?, status=?, password_hash=? WHERE id=?");
            $stmt->execute([$form['full_name'], $form['email'], $form['phone'] ?: null, $form['role'],
                $form['role'] === 'doctor' ? ($form['specialization'] ?: null) : null, $form['department_id'] ?: null,
                $form['status'], password_hash($newPassword, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, role=?, specialization=?, department_id=?, status=? WHERE id=?");
            $stmt->execute([$form['full_name'], $form['email'], $form['phone'] ?: null, $form['role'],
                $form['role'] === 'doctor' ? ($form['specialization'] ?: null) : null, $form['department_id'] ?: null,
                $form['status'], $id]);
        }
        logAudit(currentUser()['id'], 'staff_updated', 'user', $id, "Updated staff member {$staffMember['staff_code']}");
        flash('success', 'Staff member updated.');
        redirect(BASE_URL . '/pages/staff/index.php');
    }
}

$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header"><h5><i class="bi bi-pencil-square text-teal me-1"></i> Edit Staff Member — <?= e($staffMember['staff_code']) ?></h5></div>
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
        <div class="col-md-6"><label class="form-label">New password (leave blank to keep current)</label><input type="password" name="password" class="form-control" minlength="8"></div>
        <div class="col-md-4">
          <label class="form-label">Role</label>
          <select name="role" class="form-select">
            <option value="receptionist" <?= $form['role']==='receptionist'?'selected':'' ?>>Receptionist</option>
            <option value="doctor" <?= $form['role']==='doctor'?'selected':'' ?>>Doctor</option>
            <option value="admin" <?= $form['role']==='admin'?'selected':'' ?>>Administrator</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $form['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $form['status']==='inactive'?'selected':'' ?>>Inactive</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-select">
            <option value="">None</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= (string) $form['department_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Specialization (doctors)</label><input type="text" name="specialization" class="form-control" value="<?= e($form['specialization']) ?>"></div>
      </div>
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
        <a href="<?= BASE_URL ?>/pages/staff/index.php" class="btn btn-light">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
