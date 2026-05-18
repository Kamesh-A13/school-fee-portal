<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_layout.php';

requireStudent();
$sid      = $_SESSION['student_id'];
$student  = getStudentById($sid);
$payments = getStudentPaymentHistory($sid);

studentHead('My Receipts');
studentHeader('receipts');
echo showFlash();
?>

<style>
.timeline {
    position: relative;
    max-width: 800px;
    margin: 20px auto;
    padding-left: 24px;
    border-left: 3px solid #e2e8f0;
}
.timeline-item {
    position: relative;
    margin-bottom: 24px;
    background: #fff;
    border-radius: 8px;
    padding: 16px 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    border: 1px solid #e2e8f0;
}
.timeline-item::before {
    content: '';
    position: absolute;
    left: -33px;
    top: 20px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #10b981;
    border: 3px solid #fff;
    box-shadow: 0 0 0 2px #10b981;
}
.tl-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; }
.tl-title { font-weight: 600; font-size: 16px; color: #1e293b; }
.tl-amount { font-size: 18px; font-weight: 700; color: #10b981; }
.tl-meta { font-size: 13px; color: #64748b; margin-bottom: 12px; }
.tl-actions { display: flex; gap: 8px; align-items: center; }
</style>

<div class="flex-between" style="margin-bottom: 20px;">
  <h2 class="page-title" style="margin:0">Payment Timeline</h2>
  <a href="<?= BASE_URL ?>/student/certificate.php" target="_blank" class="btn btn-primary" style="background:#4f46e5;color:white">
    <span style="margin-right:4px">🎓</span> Download Annual Fee Certificate
  </a>
</div>

<?php if (empty($payments)): ?>
  <div class="card"><p class="text-muted">No payments made yet.</p></div>
<?php else: ?>
  <div class="timeline">
    <?php foreach ($payments as $p): ?>
      <div class="timeline-item">
        <div class="tl-header">
          <div class="tl-title"><?= sanitize($p['installment_label']) ?> — <?= sanitize($p['class_name']) ?></div>
          <div class="tl-amount"><?= formatCurrency($p['amount']) ?></div>
        </div>
        <div class="tl-meta">
          Receipt: <strong><?= sanitize($p['receipt_number']) ?></strong> &nbsp;•&nbsp; 
          Date: <?= formatDateTime($p['paid_at']) ?> &nbsp;•&nbsp; 
          Mode: <span style="text-transform:capitalize"><?= sanitize($p['payment_mode']) ?></span>
        </div>
        <div class="tl-actions">
          <span class="badge badge-success">✓ Paid</span>
          <a href="<?= BASE_URL ?>/student/receipt-print.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-left:auto">🖨 Print Receipt</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php studentFooter(); ?>
