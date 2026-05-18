<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_layout.php';

requireStudent();
$sid     = $_SESSION['student_id'];
$classes = getAllActiveClasses();
$db      = getDB();

// Enrollment is now handled exclusively by Admins via Import or Edit Student.
// Self-enrollment POST handler removed.

studentHead('Browse Classes');
studentHeader('classes');
echo showFlash();
?>

<h2 class="page-title">Available Classes</h2>

<div class="class-grid">
<?php foreach ($classes as $c):
  $installs = getInstallmentsByClass($c['id']);
  $enrolled = getEnrollment($sid, $c['id']);
?>
  <div class="class-card">
    <h3><?= sanitize($c['name']) ?></h3>
    <?php if ($c['description']): ?>
      <p class="meta"><?= sanitize($c['description']) ?></p>
    <?php endif; ?>
    <div class="fee"><?= formatCurrency($c['total_fees']) ?></div>
    <p class="meta">📅 Duration: <?= sanitize($c['duration']) ?></p>

    <?php if (!empty($installs)): ?>
    <div style="font-size:13px;margin-bottom:14px">
      <?php foreach ($installs as $inst): ?>
        <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f1f5f9">
          <span><?= sanitize($inst['label']) ?></span>
          <strong><?= formatCurrency($inst['amount']) ?></strong>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($enrolled): ?>
      <span class="badge badge-success">✓ Enrolled</span>
    <?php else: ?>
      <button type="button" class="btn btn-outline" style="width:100%;justify-content:center;cursor:not-allowed;opacity:0.6" disabled>Contact Admin to Enroll</button>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<?php if (empty($classes)): ?>
  <div class="card"><p class="text-muted">No classes available at the moment.</p></div>
<?php endif; ?>

<?php studentFooter(); ?>
