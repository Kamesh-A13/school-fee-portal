<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_layout.php';

requireStudent();
$sid         = $_SESSION['student_id'];
$student     = getStudentById($sid);
$enrollments = getStudentEnrollments($sid);

studentHead('Dashboard');
studentHeader('dashboard');
echo showFlash();
?>

<h2 class="page-title">Welcome, <?= sanitize($student['name']) ?></h2>
<p class="text-muted" style="margin-top:-12px;margin-bottom:24px">Reg No: <strong><?= sanitize($student['regno']) ?></strong></p>

<?php
$currentEnrollment = null;
$pastEnrollments = [];

foreach ($enrollments as $enrol) {
    if ($enrol['class_id'] == $student['class_id']) {
        $currentEnrollment = $enrol;
    } else {
        $pastEnrollments[] = $enrol;
    }
}
?>

<?php if (empty($enrollments)): ?>
  <div class="card">
    <p class="text-muted">You are not enrolled in any class yet. Please contact the administrator.</p>
  </div>
<?php else: ?>

  <?php if ($currentEnrollment): ?>
    <h3 style="font-size:16px;font-weight:600;margin-bottom:12px;color:#1e293b">Current Academic Session</h3>
    <?php
      $enrol = $currentEnrollment;
      $installs = getInstallmentsByClass($enrol['class_id']);
      $paidIds  = getPaidInstallmentIds($enrol['id']);
      $paidAmt  = 0;
      foreach ($installs as $inst) { if (in_array($inst['id'], $paidIds)) $paidAmt += $inst['amount']; }
      $pct = $enrol['total_fees'] > 0 ? round(($paidAmt / $enrol['total_fees']) * 100) : 0;
    ?>
    <div class="card" style="margin-bottom:24px;border:2px solid #4f46e5;">
      <div class="flex-between" style="margin-bottom:12px">
        <h3 style="font-size:18px;font-weight:700;color:#4f46e5"><?= sanitize($enrol['class_name']) ?></h3>
        <span class="text-muted" style="font-size:13px"><?= sanitize($enrol['duration']) ?></span>
      </div>

      <div style="display:flex;justify-content:space-between;font-size:13px;color:#64748b;margin-bottom:6px">
        <span>Paid: <strong style="color:#16a34a"><?= formatCurrency($paidAmt) ?></strong></span>
        <span>Total: <strong><?= formatCurrency($enrol['total_fees']) ?></strong></span>
      </div>
      <div class="progress" style="margin-bottom:16px">
        <div class="progress-bar" style="width:<?= $pct ?>%"></div>
      </div>

      <table style="width:100%;font-size:14px">
        <thead><tr>
          <th style="padding:6px 8px;text-align:left;font-size:12px;color:#64748b">Installment</th>
          <th style="padding:6px 8px;text-align:right;font-size:12px;color:#64748b">Amount</th>
          <th style="padding:6px 8px;text-align:center;font-size:12px;color:#64748b">Status</th>
          <th style="padding:6px 8px;text-align:center;font-size:12px;color:#64748b">Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($installs as $inst): ?>
          <?php $paid = in_array($inst['id'], $paidIds); ?>
          <tr>
            <td style="padding:8px"><?= sanitize($inst['label']) ?></td>
            <td style="padding:8px;text-align:right;font-weight:700"><?= formatCurrency($inst['amount']) ?></td>
            <td style="padding:8px;text-align:center">
              <span class="badge badge-<?= $paid ? 'success' : 'warning' ?>"><?= $paid ? '✓ Paid' : 'Pending' ?></span>
            </td>
            <td style="padding:8px;text-align:center">
              <?php if (!$paid): ?>
                <a href="<?= BASE_URL ?>/student/pay.php?enrollment=<?= $enrol['id'] ?>&installment=<?= $inst['id'] ?>"
                   class="btn btn-primary btn-sm">Pay Now</a>
              <?php else: ?>
                <span class="text-muted" style="font-size:12px">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if (!empty($pastEnrollments)): ?>
    <h3 style="font-size:16px;font-weight:600;margin-bottom:12px;color:#64748b;margin-top:32px;">Historical Records</h3>
    <?php foreach ($pastEnrollments as $enrol): ?>
    <?php
      $installs = getInstallmentsByClass($enrol['class_id']);
      $paidIds  = getPaidInstallmentIds($enrol['id']);
      $paidAmt  = 0;
      foreach ($installs as $inst) { if (in_array($inst['id'], $paidIds)) $paidAmt += $inst['amount']; }
      $pct = $enrol['total_fees'] > 0 ? round(($paidAmt / $enrol['total_fees']) * 100) : 0;
    ?>
    <div class="card" style="margin-bottom:16px;opacity:0.85">
      <div class="flex-between" style="margin-bottom:12px">
        <h3 style="font-size:15px;font-weight:600;color:#475569"><?= sanitize($enrol['class_name']) ?> <small>(Archived)</small></h3>
        <span class="text-muted" style="font-size:13px"><?= sanitize($enrol['duration']) ?></span>
      </div>

      <div style="display:flex;justify-content:space-between;font-size:13px;color:#64748b;margin-bottom:6px">
        <span>Paid: <strong style="color:#16a34a"><?= formatCurrency($paidAmt) ?></strong></span>
        <span>Total: <strong><?= formatCurrency($enrol['total_fees']) ?></strong></span>
      </div>
      <div class="progress" style="margin-bottom:16px">
        <div class="progress-bar" style="width:<?= $pct ?>%;background-color:#94a3b8"></div>
      </div>

      <table style="width:100%;font-size:14px">
        <thead><tr>
          <th style="padding:6px 8px;text-align:left;font-size:12px;color:#64748b">Installment</th>
          <th style="padding:6px 8px;text-align:right;font-size:12px;color:#64748b">Amount</th>
          <th style="padding:6px 8px;text-align:center;font-size:12px;color:#64748b">Status</th>
          <th style="padding:6px 8px;text-align:center;font-size:12px;color:#64748b">Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($installs as $inst): ?>
          <?php $paid = in_array($inst['id'], $paidIds); ?>
          <tr>
            <td style="padding:8px"><?= sanitize($inst['label']) ?></td>
            <td style="padding:8px;text-align:right;font-weight:600;color:#475569"><?= formatCurrency($inst['amount']) ?></td>
            <td style="padding:8px;text-align:center">
              <span class="badge badge-<?= $paid ? 'success' : 'warning' ?>" style="background: <?= $paid ? '#dcfce7' : '#fef3c7' ?>; color: <?= $paid ? '#166534' : '#92400e' ?>"><?= $paid ? '✓ Paid' : 'Pending' ?></span>
            </td>
            <td style="padding:8px;text-align:center">
              <?php if (!$paid): ?>
                <a href="<?= BASE_URL ?>/student/pay.php?enrollment=<?= $enrol['id'] ?>&installment=<?= $inst['id'] ?>"
                   class="btn btn-outline btn-sm">Pay Arrears</a>
              <?php else: ?>
                <span class="text-muted" style="font-size:12px">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

<?php endif; ?>


<div class="flex gap-8 mt-16">
  <a href="<?= BASE_URL ?>/student/receipts.php" class="btn btn-outline">My Receipts</a>
</div>

<?php studentFooter(); ?>
