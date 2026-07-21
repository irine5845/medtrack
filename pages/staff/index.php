<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin']);
$pdo = getDB();
$pageTitle = 'Staff & Doctors';

$staff = $pdo->query("SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id = u.department_id ORDER BY u.role, u.full_name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header">
    <h5><i class="bi bi-person-badge-fill text-teal me-1"></i> Staff &amp; Doctors</h5>
    <a href="<?= BASE_URL ?>/pages/staff/create.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Add Staff Member</a>
  </div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>Staff Code</th><th>Name</th><th>Role</th><th>Department / Specialization</th><th>Email</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($staff)): ?>
        <tr><td colspan="7" class="mt-empty">No staff members found.</td></tr>
      <?php else: foreach ($staff as $s): ?>
        <tr>
          <td class="fw-semibold"><?= e($s['staff_code']) ?></td>
          <td><?= e($s['full_name']) ?></td>
          <td><span class="mt-role-pill mt-role-<?= e($s['role']) ?>"><?= e(roleLabel($s['role'])) ?></span></td>
          <td><?= e($s['specialization'] ?: $s['department_name'] ?: '—') ?></td>
          <td><?= e($s['email']) ?></td>
          <td><?= statusBadge($s['status']) ?></td>
          <td class="text-end"><a href="<?= BASE_URL ?>/pages/staff/edit.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
