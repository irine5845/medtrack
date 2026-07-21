<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$doctorId = (int) ($_GET['doctor_id'] ?? 0);
$date = $_GET['date'] ?? '';
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$excludeId = !empty($_GET['exclude_id']) ? (int) $_GET['exclude_id'] : null;

if (!$doctorId || !$date || !$start || !$end || $end <= $start) {
    echo json_encode(['conflict' => false]);
    exit;
}

$pdo = getDB();
$conflict = hasAppointmentConflict($pdo, $doctorId, $date, $start, $end, $excludeId);

echo json_encode(['conflict' => $conflict]);
