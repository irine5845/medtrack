<?php
/**
 * MedTrack - Shared helper functions
 */

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function flash(string $key, ?string $message = null)
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        die('Invalid or expired form submission (CSRF check failed). Please go back and try again.');
    }
}

/** Generate the next sequential patient code, e.g. PT-2026-0001 */
function generatePatientCode(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE patient_code LIKE ?");
    $stmt->execute(["PT-{$year}-%"]);
    $count = (int) $stmt->fetchColumn() + 1;
    return sprintf('PT-%s-%04d', $year, $count);
}

/** Generate the next sequential invoice number, e.g. INV-2026-0001 */
function generateInvoiceNo(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE invoice_no LIKE ?");
    $stmt->execute(["INV-{$year}-%"]);
    $count = (int) $stmt->fetchColumn() + 1;
    return sprintf('INV-%s-%04d', $year, $count);
}

function formatMoney(float $amount): string
{
    return 'KSh ' . number_format($amount, 2);
}

function formatDate(?string $date, string $format = 'd M Y'): string
{
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

function formatTime(?string $time): string
{
    if (!$time) return '—';
    $ts = strtotime($time);
    return $ts ? date('h:i A', $ts) : '—';
}

function calculateAge(?string $dob): ?int
{
    if (!$dob) return null;
    try {
        $birth = new DateTime($dob);
        $now = new DateTime();
        return $now->diff($birth)->y;
    } catch (Exception $e) {
        return null;
    }
}

function statusBadge(string $status): string
{
    $map = [
        'scheduled'  => 'secondary',
        'confirmed'  => 'info',
        'completed'  => 'success',
        'cancelled'  => 'danger',
        'no_show'    => 'warning',
        'active'     => 'success',
        'inactive'   => 'secondary',
        'unpaid'     => 'danger',
        'partial'    => 'warning',
        'paid'       => 'success',
        'void'       => 'secondary',
    ];
    $color = $map[$status] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return "<span class=\"badge bg-{$color}\">{$label}</span>";
}

/**
 * Check whether a doctor already has an overlapping appointment.
 * Returns true if there IS a conflict.
 */
function hasAppointmentConflict(PDO $pdo, int $doctorId, string $date, string $start, string $end, ?int $excludeId = null): bool
{
    $sql = "SELECT COUNT(*) FROM appointments
            WHERE doctor_id = ? AND appointment_date = ?
            AND status NOT IN ('cancelled','no_show')
            AND (start_time < ? AND end_time > ?)";
    $params = [$doctorId, $date, $end, $start];

    if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

function roleLabel(string $role): string
{
    $labels = [
        'admin' => 'Administrator',
        'doctor' => 'Doctor',
        'receptionist' => 'Receptionist',
    ];
    return $labels[$role] ?? ucfirst($role);
}
