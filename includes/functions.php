<?php
/**
 * Shared Utility Functions
 * Fee Management Portal
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// ── Output & Redirect ─────────────────────────────────────────

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function sanitize(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function formatCurrency(float $amount): string {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

function formatDate(?string $date): string {
    if (!$date) return '—';
    return date('d M Y', strtotime($date));
}

function formatDateTime(?string $date): string {
    if (!$date) return '—';
    return date('d M Y, h:i A', strtotime($date));
}

// ── Receipt Number Generator ──────────────────────────────────

function generateReceiptNumber(): string {
    return 'RCP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

// ── CSRF Token ────────────────────────────────────────────────

function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

// ── Flash Messages ────────────────────────────────────────────

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function showFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $icon = match($flash['type']) {
        'success' => '✓',
        'error'   => '✕',
        'warning' => '⚠',
        default   => 'ℹ',
    };
    return '<div class="alert alert-' . $flash['type'] . '"><span class="alert-icon">' . $icon . '</span> ' . sanitize($flash['message']) . '</div>';
}

// ── Data Fetchers ─────────────────────────────────────────────

function getClassById(int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM classes WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getAllActiveClasses(): array {
    return getDB()->query("SELECT * FROM classes WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
}

function getAllClasses(): array {
    return getDB()->query("SELECT * FROM classes ORDER BY name ASC")->fetchAll();
}



function getInstallmentsByClass(int $classId): array {
    $stmt = getDB()->prepare('SELECT * FROM installments WHERE class_id = ? ORDER BY installment_number ASC');
    $stmt->execute([$classId]);
    return $stmt->fetchAll();
}

function getInstallmentById(int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM installments WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getStudentById(int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getStudentByRegno(string $regno): ?array {
    $stmt = getDB()->prepare('SELECT * FROM students WHERE regno = ?');
    $stmt->execute([$regno]);
    return $stmt->fetch() ?: null;
}

function getEnrollment(int $studentId, int $classId): ?array {
    $stmt = getDB()->prepare('SELECT * FROM enrollments WHERE student_id = ? AND class_id = ?');
    $stmt->execute([$studentId, $classId]);
    return $stmt->fetch() ?: null;
}

function getEnrollmentById(int $id): ?array {
    $stmt = getDB()->prepare('SELECT * FROM enrollments WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Ensure a student is enrolled in their assigned class.
 * Called automatically — if student has class_id set but no enrollment record,
 * the enrollment is created on the spot so fees appear immediately.
 */
function ensureEnrollment(int $studentId, int $classId): int {
    $db   = getDB();
    $stmt = $db->prepare('SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?');
    $stmt->execute([$studentId, $classId]);
    $row = $stmt->fetch();
    if ($row) return (int)$row['id'];
    // Auto-create
    $db->prepare('INSERT INTO enrollments (student_id, class_id) VALUES (?,?)')->execute([$studentId, $classId]);
    return (int)$db->lastInsertId();
}

function getStudentEnrollments(int $studentId): array {
    // Auto-enroll based on student's class_id if not already enrolled
    $student = getStudentById($studentId);
    if (!empty($student['class_id'])) {
        ensureEnrollment($studentId, (int)$student['class_id']);
    }

    $stmt = getDB()->prepare("
        SELECT e.*, c.name AS class_name, c.total_fees, c.duration
        FROM enrollments e
        JOIN classes c ON c.id = e.class_id
        WHERE e.student_id = ?
        ORDER BY e.enrolled_at DESC
    ");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function getPaidInstallmentIds(int $enrollmentId): array {
    $stmt = getDB()->prepare("SELECT installment_id FROM payments WHERE enrollment_id = ? AND status = 'paid'");
    $stmt->execute([$enrollmentId]);
    return array_column($stmt->fetchAll(), 'installment_id');
}

function getPaymentByOrderId(string $orderId): ?array {
    $stmt = getDB()->prepare('SELECT * FROM payments WHERE razorpay_order_id = ?');
    $stmt->execute([$orderId]);
    return $stmt->fetch() ?: null;
}

function getPaymentById(int $id): ?array {
    $stmt = getDB()->prepare("
        SELECT p.*, s.name AS student_name, s.regno, s.email AS student_email,
               c.name AS class_name, i.label AS installment_label, i.installment_number
        FROM payments p
        JOIN enrollments e  ON e.id = p.enrollment_id
        JOIN students s     ON s.id = e.student_id
        JOIN classes c      ON c.id = e.class_id
        JOIN installments i ON i.id = p.installment_id
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getStudentPaymentHistory(int $studentId): array {
    $stmt = getDB()->prepare("
        SELECT p.*, c.name AS class_name, i.label AS installment_label, i.installment_number
        FROM payments p
        JOIN enrollments e  ON e.id = p.enrollment_id
        JOIN classes c      ON c.id = e.class_id
        JOIN installments i ON i.id = p.installment_id
        WHERE e.student_id = ? AND p.status = 'paid'
        ORDER BY p.paid_at DESC
    ");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

// ── Admin Stats ───────────────────────────────────────────────

function getAdminStats(): array {
    $db = getDB();
    return [
        'total_students' => $db->query('SELECT COUNT(*) FROM students')->fetchColumn(),
        'total_classes'  => $db->query("SELECT COUNT(*) FROM classes WHERE is_active = 1")->fetchColumn(),
        'total_revenue'  => (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn(),
        'pending_count'  => $db->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn(),
    ];
}

function getRecentPayments(int $limit = 10): array {
    $stmt = getDB()->prepare("
        SELECT p.*, s.name AS student_name, s.regno,
               c.name AS class_name, i.label AS installment_label
        FROM payments p
        JOIN enrollments e  ON e.id = p.enrollment_id
        JOIN students s     ON s.id = e.student_id
        JOIN classes c      ON c.id = e.class_id
        JOIN installments i ON i.id = p.installment_id
        WHERE p.status = 'paid'
        ORDER BY p.paid_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// ── CSV Import Helper ─────────────────────────────────────────

/**
 * Parse uploaded CSV and return array of student rows.
 * Expected columns: regno, name, phone, parent_name, dob [, email, class_id]
 */
function parseStudentCsv(string $filePath): array {
    $rows   = [];
    $errors = [];
    $handle = fopen($filePath, 'r');
    if (!$handle) return ['rows' => [], 'errors' => ['Cannot open file']];

    $header = fgetcsv($handle); // skip header row
    // Normalise header
    $header = array_map(fn($h) => strtolower(trim($h)), $header);

    $lineNum = 1;
    while (($data = fgetcsv($handle)) !== false) {
        $lineNum++;
        if (count($data) < 4) {
            $errors[] = "Line {$lineNum}: insufficient columns";
            continue;
        }
        $row = array_combine(array_slice($header, 0, count($data)), $data);
        // Basic validation
        if (empty($row['regno'])) {
            $errors[] = "Line {$lineNum}: regno is required";
            continue;
        }
        if (empty($row['name'])) {
            $errors[] = "Line {$lineNum}: name is required";
            continue;
        }
        if (empty($row['phone'])) {
            $errors[] = "Line {$lineNum}: phone is required";
            continue;
        }
        if (empty($row['parent_name'])) {
            $errors[] = "Line {$lineNum}: parent_name is required";
            continue;
        }
        if (empty($row['dob']) || !strtotime($row['dob'])) {
            $errors[] = "Line {$lineNum}: invalid or missing dob (use YYYY-MM-DD)";
            continue;
        }
        $rows[] = [
            'regno'       => trim($row['regno'] ?? ''),
            'name'        => trim($row['name'] ?? ''),
            'phone'       => trim($row['phone'] ?? ''),
            'parent_name' => trim($row['parent_name'] ?? ''),
            'dob'         => date('Y-m-d', strtotime($row['dob'])),
            'email'       => trim($row['email'] ?? ''),
            'class_name'  => trim($row['class_name'] ?? ''),
        ];
    }
    fclose($handle);
    return ['rows' => $rows, 'errors' => $errors];
}
