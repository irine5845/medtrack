<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();
$pdo = getDB();
$pageTitle = 'Patients';

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT * FROM patients WHERE 1=1";
if ($q !== '') {
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR patient_code LIKE ? OR phone LIKE ?)";
    $like = "%{$q}%";
    $params = [$like, $like, $like, $like];
}
$sql .= " ORDER BY created_at DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header">
    <h5><i class="bi bi-people-fill text-teal me-1"></i> All Patients</h5>
    <a href="<?= BASE_URL ?>/pages/patients/create.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Register Patient</a>
  </div>
  <div class="mt-card-body pb-0">
    <form method="GET" class="row g-2 mb-1">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Search by name, patient ID or phone…" value="<?= e($q) ?>">
        </div>
      </div>
      <div class="col-auto">
        <button class="btn btn-outline-primary" type="submit">Search</button>
      </div>
      <?php if ($q): ?>
      <div class="col-auto">
        <a href="<?= BASE_URL ?>/pages/patients/index.php" class="btn btn-light">Clear</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table mb-0" id="patientsTable">
      <thead>
        <tr><th>Patient ID</th><th>Name</th><th>Gender</th><th>Age</th><th>Phone</th><th>Status</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
      <?php if (empty($patients)): ?>
        <tr><td colspan="7" class="mt-empty"><i class="bi bi-people d-block mb-2"></i>
          <?= $q ? 'No patients matched your search.' : 'No patients registered yet.' ?>
        </td></tr>
      <?php else: foreach ($patients as $p): ?>
        <tr>
          <td class="fw-semibold"><?= e($p['patient_code']) ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="mt-avatar-sm"><?= e(strtoupper(substr($p['first_name'],0,1))) ?></div>
              <?= e($p['first_name'] . ' ' . $p['last_name']) ?>
            </div>
          </td>
          <td class="text-capitalize"><?= e($p['gender'] ?: '—') ?></td>
          <td><?= calculateAge($p['date_of_birth']) ?? '—' ?></td>
          <td><?= e($p['phone'] ?: '—') ?></td>
          <td><?= statusBadge($p['status']) ?></td>
          <td class="text-end">
            <a href="<?= BASE_URL ?>/pages/patients/view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-light" title="View"><i class="bi bi-eye"></i></a>
            <a href="<?= BASE_URL ?>/pages/patients/edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
