<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();
$db = getDB();

$search = trim($_GET['q'] ?? '');
$classFilter = (int) ($_GET['class_id'] ?? 0);

$where = ['1=1'];
$params = [];

if ($search) {
  $like = '%' . $search . '%';
  $where[] = '(s.name LIKE ? OR s.regno LIKE ? OR s.phone LIKE ?)';
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}
if ($classFilter) {
  $where[] = 's.class_id = ?';
  $params[] = $classFilter;
}

$stmt = $db->prepare("
    SELECT s.*, c.name AS class_name
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY c.name ASC, s.name ASC
");
$stmt->execute($params);
$students = $stmt->fetchAll();
$classes = getAllClasses();

adminHead('Students');
adminSidebar('students');
adminTopbar('Student Management');
echo showFlash();
?>

<div class="flex-between" style="margin-bottom:16px">
  <h2 class="page-title" style="margin:0">All Students</h2>
  <!-- <div class="flex gap-8">
    <a href="<?= BASE_URL ?>/admin/students/reminder.php" class="btn btn-outline">📧 Send Reminders</a>
    <a href="<?= BASE_URL ?>/admin/students/import.php" class="btn btn-outline">📥 Import CSV</a>
    <a href="<?= BASE_URL ?>/admin/students/create.php" class="btn btn-primary">+ Add Student</a>
  </div> -->
</div>
<!--  -->
<!-- Filter bar -->
<div class="card" style="margin-bottom:16px">
  <form method="GET" class="filter-bar" style="align-items:flex-end">
    <div class="form-group" style="margin:0">
      <label style="font-size:12px">Filter by Class</label>
      <select name="class_id" class="form-control" onchange="this.form.submit()">
        <option value="">All Classes</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $classFilter == $c['id'] ? 'selected' : '' ?>>
            <?= sanitize($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <input type="text" name="q" class="form-control" placeholder="Search name, reg no, phone..."
      value="<?= sanitize($search) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search || $classFilter): ?>
      <a href="?" class="btn btn-outline btn-sm">Clear</a>
    <?php endif; ?>
  </form>
</div>

<?php
// Group by class for class-wise display
$grouped = [];
foreach ($students as $s) {
  $key = $s['class_name'] ?? 'Unassigned';
  $grouped[$key][] = $s;
}
?>

<?php if (empty($students)): ?>
  <div class="card">
    <p class="text-muted">No students found.</p>
  </div>
<?php endif; ?>

<?php foreach ($grouped as $className => $group): ?>
  <div class="card" style="margin-bottom:16px">
    <div class="flex-between" style="margin-bottom:12px">
      <h3 style="font-size:15px;font-weight:600"><?= sanitize($className) ?></h3>
      <span class="badge badge-info"><?= count($group) ?> student(s)</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Reg No.</th>
            <th>Name</th>
            <th>Phone</th>
            <th>Parent</th>
            <th>DOB</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($group as $s): ?>
            <tr>
              <td><strong><?= sanitize($s['regno']) ?></strong></td>
              <td><?= sanitize($s['name']) ?></td>
              <td><?= sanitize($s['phone']) ?></td>
              <td><?= sanitize($s['parent_name']) ?></td>
              <td><?= formatDate($s['dob']) ?></td>
              <td>
                <a href="<?= BASE_URL ?>/admin/students/view.php?id=<?= $s['id'] ?>" class="btn btn-outline btn-sm">View</a>
                <a href="<?= BASE_URL ?>/admin/students/edit.php?id=<?= $s['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="<?= BASE_URL ?>/admin/students/delete.php?id=<?= $s['id'] ?>" class="btn btn-danger btn-sm"
                  onclick="return confirm('Delete <?= sanitize($s['name']) ?>?')">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<p class="text-muted" style="font-size:13px">Total: <?= count($students) ?> student(s)</p>

<?php adminFooter(); ?>