<?php
require_once __DIR__ . '/../../config/config.php';
requireRole(['admin', 'doctor']);
$pdo = getDB();
$user = currentUser();
$pageTitle = 'Medical Records';

$q = trim($_GET['q'] ?? '');
$sql = "SELECT r.*, p.first_name, p.last_name, p.patient_code, u.full_name AS doctor_name
        FROM medical_records r
        JOIN patients p ON p.id = r.patient_id
        JOIN users u ON u.id = r.doctor_id
        WHERE 1=1";
$params = [];
if ($user['role'] === 'doctor') {
    $sql .= " AND r.doctor_id = ?";
    $params[] = $user['id'];
}
if ($q !== '') {
    $sql .= " AND (p.first_name LIKE ? OR p.last_name LIKE ? OR p.patient_code LIKE ?)";
    $like = "%{$q}%";
    array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY r.visit_date DESC, r.created_at DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mt-card">
  <div class="mt-card-header">
    <h5><i class="bi bi-file-earmark-medical-fill text-teal me-1"></i> Electronic Medical Records</h5>
    <a href="<?= BASE_URL ?>/pages/emr/create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Visit Record</a>
  </div>
  <div class="mt-card-body pb-0">
    <form method="GET" class="row g-2 mb-1">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Search by patient name or ID…" value="<?= e($q) ?>">
        </div>
      </div>
      <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>Visit Date</th><th>Patient</th><th>Doctor</th><th>Chief Complaint</th><th>Diagnosis</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($records)): ?>
        <tr><td colspan="6" class="mt-empty"><i class="bi bi-file-earmark-medical d-block mb-2"></i>No medical records found.</td></tr>
      <?php else: foreach ($records as $r): ?>
        <tr>
          <td><?= formatDate($r['visit_date']) ?></td>
          <td><a href="<?= BASE_URL ?>/pages/patients/view.php?id=<?= $r['patient_id'] ?>"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></a> <span class="text-muted small">(<?= e($r['patient_code']) ?>)</span></td>
          <td><?= e($r['doctor_name']) ?></td>
          <td><?= e($r['chief_complaint'] ?: '—') ?></td>
          <td><?= e($r['diagnosis'] ?: '—') ?></td>
          <td class="text-end"><a href="<?= BASE_URL ?>/pages/emr/view.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
