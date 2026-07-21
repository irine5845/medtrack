<?php
require_once __DIR__ . '/../../config/config.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/pages/dashboard/index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $result = attemptLogin($email, $password);
        if ($result['success']) {
            redirect(BASE_URL . '/pages/dashboard/index.php');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign in · MedTrack</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="mt-auth-wrap">
  <div class="mt-auth-visual">
    <div class="mt-brand-icon mb-4" style="width:52px;height:52px;font-size:1.5rem;"><i class="bi bi-heart-pulse-fill"></i></div>
    <h2>Every patient, every visit, one clear record.</h2>
    <p>MedTrack brings registration, scheduling, medical records and billing into a single, secure dashboard built for real clinic workflows.</p>
  </div>
  <div class="mt-auth-form">
    <div class="mt-auth-card">
      <h3 class="fw-bold mb-1" style="color:var(--mt-teal-900);">Welcome back</h3>
      <p class="text-muted mb-4">Sign in to your MedTrack dashboard.</p>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?= csrfField() ?>
        <div class="mb-3">
          <label class="form-label">Email address</label>
          <input type="email" name="email" class="form-control" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Sign in</button>
      </form>

      <div class="mt-demo-creds mt-4">
        <strong>Demo accounts</strong> (password: <code>Passw0rd!</code>)<br>
        Admin — admin@medtrack.local<br>
        Doctor — doctor@medtrack.local<br>
        Receptionist — reception@medtrack.local
      </div>
    </div>
  </div>
</div>
</body>
</html>
