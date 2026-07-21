<?php
/**
 * Shared header/layout shell. Include after calling requireLogin()/requireRole().
 * Expects optional $pageTitle variable to be set before include.
 */
$user = currentUser();
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPath = $_SERVER['PHP_SELF'];
function navActive(string $needle, string $path): string {
    return strpos($path, $needle) !== false ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · MedTrack</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="mt-shell">
  <!-- Sidebar -->
  <aside class="mt-sidebar" id="mtSidebar">
    <div class="mt-brand">
      <span class="mt-brand-icon"><i class="bi bi-heart-pulse-fill"></i></span>
      <span class="mt-brand-text">MedTrack</span>
    </div>

    <nav class="mt-nav">
      <a href="<?= BASE_URL ?>/pages/dashboard/index.php" class="mt-nav-link <?= navActive('dashboard', $currentPath) ?>">
        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
      </a>
      <a href="<?= BASE_URL ?>/pages/patients/index.php" class="mt-nav-link <?= navActive('patients', $currentPath) ?>">
        <i class="bi bi-people-fill"></i><span>Patients</span>
      </a>
      <a href="<?= BASE_URL ?>/pages/appointments/index.php" class="mt-nav-link <?= navActive('appointments', $currentPath) ?>">
        <i class="bi bi-calendar2-week-fill"></i><span>Appointments</span>
      </a>
      <?php if (in_array($user['role'], ['admin', 'doctor'], true)): ?>
      <a href="<?= BASE_URL ?>/pages/emr/index.php" class="mt-nav-link <?= navActive('emr', $currentPath) ?>">
        <i class="bi bi-file-earmark-medical-fill"></i><span>Medical Records</span>
      </a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/pages/billing/index.php" class="mt-nav-link <?= navActive('billing', $currentPath) ?>">
        <i class="bi bi-receipt"></i><span>Billing</span>
      </a>
      <?php if ($user['role'] === 'admin'): ?>
      <a href="<?= BASE_URL ?>/pages/staff/index.php" class="mt-nav-link <?= navActive('staff', $currentPath) ?>">
        <i class="bi bi-person-badge-fill"></i><span>Staff &amp; Doctors</span>
      </a>
      <a href="<?= BASE_URL ?>/pages/dashboard/reports.php" class="mt-nav-link <?= navActive('reports', $currentPath) ?>">
        <i class="bi bi-bar-chart-fill"></i><span>Reports</span>
      </a>
      <?php endif; ?>
    </nav>

    <div class="mt-sidebar-footer">
      <a href="<?= BASE_URL ?>/pages/auth/logout.php" class="mt-nav-link text-danger">
        <i class="bi bi-box-arrow-right"></i><span>Log out</span>
      </a>
    </div>
  </aside>

  <!-- Main -->
  <div class="mt-main">
    <header class="mt-topbar">
      <button class="mt-burger" id="mtBurger" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
      <h1 class="mt-page-title"><?= e($pageTitle) ?></h1>
      <div class="mt-topbar-right">
        <span class="mt-role-pill mt-role-<?= e($user['role']) ?>"><?= e(roleLabel($user['role'])) ?></span>
        <div class="mt-user">
          <div class="mt-avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
          <span class="mt-user-name"><?= e($user['full_name']) ?></span>
        </div>
      </div>
    </header>

    <main class="mt-content">
      <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i><?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if ($msg = flash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
