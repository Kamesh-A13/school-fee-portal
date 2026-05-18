<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin('super_admin');

$classes = getAllClasses();

adminHead('Classes');
adminSidebar('classes');
adminTopbar('Class Management');
echo showFlash();
?>

<div class="flex-between" style="margin-bottom:16px">
  <h2 class="page-title" style="margin:0">All Classes</h2>
  <a href="<?= BASE_URL ?>/admin/classes/create.php" class="btn btn-primary">+ Add Class</a>
</div>

<div class="card">
  <?php if (empty($classes)): ?>
    <p class="text-muted">No classes yet. <a href="<?= BASE_URL ?>/admin/classes/create.php">Create one →</a></p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>#</th><th>Class Name</th><th>Duration</th><th>Total Fees</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($classes as $i => $c): ?>
        <tr>
          <td class="text-muted"><?= $i + 1 ?></td>
          <td><strong><?= sanitize($c['name']) ?></strong>
              <?php if ($c['description']): ?>
                <br><small class="text-muted"><?= sanitize(substr($c['description'], 0, 60)) ?>...</small>
              <?php endif; ?>
          </td>
          <td><?= sanitize($c['duration']) ?></td>
          <td><strong><?= formatCurrency($c['total_fees']) ?></strong></td>
          <td>
            <span class="badge badge-<?= $c['is_active'] ? 'success' : 'danger' ?>">
              <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td>
            <a href="<?= BASE_URL ?>/admin/classes/edit.php?id=<?= $c['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
            <a href="<?= BASE_URL ?>/admin/classes/delete.php?id=<?= $c['id'] ?>"
               class="btn btn-danger btn-sm"
               onclick="return confirm('Delete this class? This will also delete all installments.')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
