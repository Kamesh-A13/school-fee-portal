<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isStudentLoggedIn()) {
    redirect(BASE_URL . '/student/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $regno = trim($_POST['regno'] ?? '');
    $dob   = trim($_POST['dob']   ?? '');

    if ($regno && $dob) {
        $stmt = getDB()->prepare('SELECT * FROM students WHERE regno = ? LIMIT 1');
        $stmt->execute([$regno]);
        $student = $stmt->fetch();

        if ($student && $student['dob'] === $dob) {
            loginStudent($student);
            redirect(BASE_URL . '/student/dashboard.php');
        }
    }
    $error = 'Invalid Registration Number or Date of Birth.';
}

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Login — Fee Management Portal</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <div class="login-logo">
      <h1>FeePortal</h1>
      <p>Enter your Registration Number and Date of Birth to login</p>
    </div>
    <div class="card">
      <?php if ($error): ?>
        <div class="alert alert-error">✕ <?= sanitize($error) ?></div>
      <?php endif; ?>
      <?php if ($msg === 'login_required'): ?>
        <div class="alert alert-warning">⚠ Please login to continue.</div>
      <?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label for="regno">Registration Number</label>
          <input type="text" id="regno" name="regno" class="form-control" required autofocus placeholder="e.g. STU001">
        </div>
        <div class="form-group">
          <label for="dob">Date of Birth</label>
          <input type="date" id="dob" name="dob" class="form-control" required>
          <small class="text-muted">Use the date provided by your institution</small>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Login →</button>
      </form>
    </div>
    <p style="text-align:center;margin-top:16px;font-size:13px;color:#64748b">
      Contact your admin if you have trouble logging in.
    </p>
  </div>
</div>
</body>
</html>
