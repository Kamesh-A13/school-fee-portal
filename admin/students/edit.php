<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();
$classes = getAllActiveClasses();

$id      = (int)($_GET['id'] ?? 0);
$student = $id ? getStudentById($id) : null;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)$_POST['student_id'];
    $name        = trim($_POST['name']        ?? '');
    $phone       = trim($_POST['phone']       ?? '');
    $parent_name = trim($_POST['parent_name'] ?? '');
    $email       = trim($_POST['email']       ?? '');
    $class_id    = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

    if (!$name) {
        $error = 'Name is required.';
        $student = getStudentById($id);
    } else {
        $db = getDB();
        $db->prepare('UPDATE students SET name=?, phone=?, parent_name=?, email=?, class_id=? WHERE id=?')
           ->execute([$name, $phone, $parent_name, $email ?: null, $class_id, $id]);

        // Auto-create or update enrollment when class changes
        if ($class_id) {
            ensureEnrollment($id, $class_id);
        }

        setFlash('success', 'Student updated. Fees auto-assigned for their class.');
        redirect(BASE_URL . '/admin/students/view.php?id=' . $id);
    }
} else {
    if (!$student) {
        setFlash('error', 'Student not found.');
        redirect(BASE_URL . '/admin/students/index.php');
    }
}

adminHead('Edit Student');
adminSidebar('students');
adminTopbar('Edit Student: ' . $student['name']);
?>

<?php if ($error): ?>
  <div class="alert alert-error">✕ <?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width:600px">
  <form method="POST">
    <input type="hidden" name="student_id" value="<?= $student['id'] ?>">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="name" class="form-control" required value="<?= sanitize($student['name']) ?>">
      </div>
      <div class="form-group">
        <label>Reg. Number <small class="text-muted">(read-only)</small></label>
        <input type="text" class="form-control" value="<?= sanitize($student['regno']) ?>" disabled>
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= sanitize($student['phone']) ?>">
      </div>
      <div class="form-group">
        <label>Date of Birth <small class="text-muted">(read-only)</small></label>
        <input type="date" class="form-control" value="<?= $student['dob'] ?>" disabled>
      </div>
      <div class="form-group">
        <label>Parent / Guardian Name</label>
        <input type="text" name="parent_name" class="form-control" value="<?= sanitize($student['parent_name']) ?>">
      </div>
      <div class="form-group">
        <label>Email <small class="text-muted">(for receipts)</small></label>
        <input type="email" name="email" class="form-control" value="<?= sanitize($student['email'] ?? '') ?>">
      </div>
    </div>

    <div class="form-group">
      <label>Assigned Class <small class="text-muted">— fees auto-assigned on save</small></label>
      <select name="class_id" class="form-control">
        <option value="">— No Class —</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $student['class_id'] == $c['id'] ? 'selected' : '' ?>>
            <?= sanitize($c['name']) ?> (<?= formatCurrency($c['total_fees']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <small class="text-muted">Changing the class will auto-enroll the student and assign the new class fees.</small>
    </div>

    <div class="flex gap-8 mt-24">
      <button type="submit" class="btn btn-primary">Save Changes</button>
      <a href="<?= BASE_URL ?>/admin/students/view.php?id=<?= $student['id'] ?>" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php adminFooter(); ?>
