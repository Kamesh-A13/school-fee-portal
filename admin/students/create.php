<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();
$classes = getAllActiveClasses();
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $regno       = trim($_POST['regno'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $parent_name = trim($_POST['parent_name'] ?? '');
    $dob         = trim($_POST['dob'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $class_id    = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

    if (!$name || !$regno || !$dob) {
        $error = 'Name, Reg No, and Date of Birth are required.';
    } else {
        $db = getDB();
        // Check duplicate regno
        $chk = $db->prepare('SELECT id FROM students WHERE regno = ?');
        $chk->execute([$regno]);
        if ($chk->fetch()) {
            $error = 'Registration number "' . sanitize($regno) . '" already exists.';
        } else {
            $db->prepare('INSERT INTO students (regno, name, email, phone, parent_name, dob, class_id) VALUES (?,?,?,?,?,?,?)')
               ->execute([$regno, $name, $email ?: null, $phone, $parent_name, $dob, $class_id]);
            $sid = $db->lastInsertId();
            // Auto-enroll in assigned class — fees will show up automatically
            if ($class_id) {
                ensureEnrollment((int)$sid, $class_id);
            }
            setFlash('success', 'Student "' . $name . '" added. Login: ' . $regno . ' / DOB: ' . $dob);
            redirect(BASE_URL . '/admin/students/index.php');
        }
    }
}

adminHead('Add Student');
adminSidebar('students');
adminTopbar('Add New Student');
?>

<?php if ($error): ?>
  <div class="alert alert-error">✕ <?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width:600px">
  <form method="POST">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="name" class="form-control" required placeholder="Student full name">
      </div>
      <div class="form-group">
        <label>Reg. Number *</label>
        <input type="text" name="regno" class="form-control" required placeholder="e.g. STU001">
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" name="phone" class="form-control" placeholder="Mobile number">
      </div>
      <div class="form-group">
        <label>Date of Birth * <small class="text-muted">(used as login credential)</small></label>
        <input type="date" name="dob" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Parent / Guardian Name</label>
        <input type="text" name="parent_name" class="form-control" placeholder="Parent name">
      </div>
      <div class="form-group">
        <label>Email <small class="text-muted">(for receipts)</small></label>
        <input type="email" name="email" class="form-control" placeholder="student@email.com">
      </div>
    </div>
    <div class="form-group">
      <label>Assign Class</label>
      <select name="class_id" class="form-control">
        <option value="">— Select Class (optional) —</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex gap-8 mt-24">
      <button type="submit" class="btn btn-primary">Add Student</button>
      <a href="<?= BASE_URL ?>/admin/students/index.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php adminFooter(); ?>
