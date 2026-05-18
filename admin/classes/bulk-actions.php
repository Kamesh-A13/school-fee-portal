<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin('super_admin');
$db      = getDB();
$classes = getDB()->query("SELECT * FROM classes ORDER BY name ASC")->fetchAll();

// ── Handle Actions ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']   ?? '';
    $fromClass = (int)($_POST['from_class'] ?? 0);
    $toClass   = (int)($_POST['to_class']   ?? 0);

    // ── MOVE: all students from one class to another ──────────
    if ($action === 'move' && $fromClass && $toClass && $fromClass !== $toClass) {
        $db->beginTransaction();
        try {
            // Get all students in fromClass
            $stus = $db->prepare('SELECT id FROM students WHERE class_id = ?');
            $stus->execute([$fromClass]);
            $stuIds = array_column($stus->fetchAll(), 'id');

            if (empty($stuIds)) {
                $db->rollBack();
                setFlash('warning', 'No students found in the selected source class.');
                redirect(BASE_URL . '/admin/classes/bulk-actions.php');
            }

            // Update class_id on students
            $db->prepare('UPDATE students SET class_id = ? WHERE class_id = ?')
               ->execute([$toClass, $fromClass]);

            // For each student: create new enrollment (keep old ones for history)
            foreach ($stuIds as $sid) {
                ensureEnrollment((int)$sid, $toClass);
            }

            $db->commit();
            $to = getClassById($toClass);
            setFlash('success', count($stuIds) . ' student(s) moved to "' . $to['name'] . '" successfully.');
        } catch (Exception $e) {
            $db->rollBack();
            setFlash('error', 'Error: ' . $e->getMessage());
        }
        redirect(BASE_URL . '/admin/classes/bulk-actions.php');
    }

    // ── DELETE ALL students in a class ────────────────────────
    if ($action === 'delete_all' && $fromClass) {
        $count = $db->prepare('SELECT COUNT(*) FROM students WHERE class_id = ?');
        $count->execute([$fromClass]);
        $n = $count->fetchColumn();
        // CASCADE on FK will delete enrollments + payments
        $db->prepare('DELETE FROM students WHERE class_id = ?')->execute([$fromClass]);
        setFlash('success', $n . ' student(s) deleted from "' . (getClassById($fromClass)['name'] ?? 'class') . '".');
        redirect(BASE_URL . '/admin/classes/bulk-actions.php');
    }
}

// ── Student counts per class ──────────────────────────────────
$counts = [];
$rows   = $db->query('SELECT class_id, COUNT(*) AS n FROM students WHERE class_id IS NOT NULL GROUP BY class_id')->fetchAll();
foreach ($rows as $r) $counts[$r['class_id']] = $r['n'];

adminHead('Class Bulk Actions');
adminSidebar('classops');
adminTopbar('Class Bulk Actions');
echo showFlash();
?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

  <!-- Move Students -->
  <div class="card">
    <h3 style="font-size:16px;font-weight:600;margin-bottom:6px">🔀 Move All Students</h3>
    <p class="text-muted" style="font-size:13px;margin-bottom:16px">
      Transfer all students from one class to another. Their payment history is preserved.
    </p>
    <form method="POST" onsubmit="return confirm('Move ALL students from the selected class? This cannot be undone.')">
      <input type="hidden" name="action" value="move">
      <div class="form-group">
        <label>From Class</label>
        <select name="from_class" class="form-control" required>
          <option value="">— Select Source Class —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>">
              <?= sanitize($c['name']) ?> (<?= $counts[$c['id']] ?? 0 ?> students)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>To Class</label>
        <select name="to_class" class="form-control" required>
          <option value="">— Select Target Class —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Move Students →</button>
    </form>
  </div>

  <!-- Delete All Students in Class -->
  <div class="card">
    <h3 style="font-size:16px;font-weight:600;margin-bottom:6px">🗑 Delete All Students in Class</h3>
    <p class="text-muted" style="font-size:13px;margin-bottom:16px">
      Permanently deletes all students and their payment records from the selected class.
      <strong style="color:#dc2626">This cannot be undone.</strong>
    </p>
    <form method="POST" onsubmit="return confirm('PERMANENTLY DELETE all students in this class including their payment records? This cannot be undone!')">
      <input type="hidden" name="action" value="delete_all">
      <div class="form-group">
        <label>Class to Clear</label>
        <select name="from_class" class="form-control" required>
          <option value="">— Select Class —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>">
              <?= sanitize($c['name']) ?> (<?= $counts[$c['id']] ?? 0 ?> students)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-danger">Delete All Students</button>
    </form>
  </div>
</div>

<!-- Class overview table -->
<div class="card mt-24">
  <h3 style="font-size:15px;font-weight:600;margin-bottom:14px">Class Overview</h3>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Class</th><th>Total Students</th><th>Total Fees</th><th>Actions</th>
      </tr></thead>
      <tbody>
        <?php foreach ($classes as $c): ?>
        <tr>
          <td><strong><?= sanitize($c['name']) ?></strong></td>
          <td><?= $counts[$c['id']] ?? 0 ?></td>
          <td><?= formatCurrency($c['total_fees']) ?></td>
          <td>
            <a href="<?= BASE_URL ?>/admin/classes/edit.php?id=<?= $c['id'] ?>" class="btn btn-outline btn-sm">Edit Class</a>
            <a href="<?= BASE_URL ?>/admin/students/index.php?class_id=<?= $c['id'] ?>" class="btn btn-outline btn-sm">View Students</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php adminFooter(); ?>
