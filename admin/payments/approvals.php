<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';
require_once __DIR__ . '/../../includes/mailer.php';

requireAdmin(); // Both super_admin and accountant can access

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $payId  = (int)($_POST['payment_id'] ?? 0);
    
    $payment = getPaymentById($payId);
    if ($payment && $payment['status'] === 'pending_approval') {
        if ($action === 'approve') {
            $receiptNum = generateReceiptNumber();
            $db->prepare("UPDATE payments SET status = 'paid', receipt_number = ?, paid_at = NOW(), marked_by_admin = ? WHERE id = ?")
               ->execute([$receiptNum, $_SESSION['admin_id'], $payId]);
            
            // Re-fetch to send receipt
            $fullPayment = getPaymentById($payId);
            sendReceiptEmail($fullPayment);
            
            setFlash('success', 'Payment approved and receipt generated.');
        } elseif ($action === 'reject') {
            $db->prepare("UPDATE payments SET status = 'failed', marked_by_admin = ? WHERE id = ?")
               ->execute([$_SESSION['admin_id'], $payId]);
            setFlash('success', 'Payment proof rejected.');
        }
    }
    redirect(BASE_URL . '/admin/payments/approvals.php');
}

$stmt = $db->query("
    SELECT p.*, s.name AS student_name, s.regno, c.name AS class_name, i.label AS installment_label
    FROM payments p
    JOIN enrollments e ON e.id = p.enrollment_id
    JOIN students s ON s.id = e.student_id
    JOIN classes c ON c.id = e.class_id
    JOIN installments i ON i.id = p.installment_id
    WHERE p.status = 'pending_approval'
    ORDER BY p.created_at ASC
");
$pending = $stmt->fetchAll();

adminHead('Proof Approvals');
adminSidebar('approvals');
adminTopbar('Pending Offline Approvals');
echo showFlash();
?>

<h2 class="page-title">Offline Payment Approvals</h2>
<p class="text-muted" style="margin-bottom:16px;font-size:14px">Review and approve bank transfers/offline payments uploaded by students.</p>

<div class="card">
  <?php if (empty($pending)): ?>
    <div class="alert alert-success">No pending approvals!</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Date Submitted</th><th>Student</th><th>Class & Installment</th><th>Amount</th><th>Proof</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($pending as $p): ?>
        <tr>
          <td><?= formatDateTime($p['created_at']) ?></td>
          <td><strong><?= sanitize($p['student_name']) ?></strong><br><small class="text-muted"><?= sanitize($p['regno']) ?></small></td>
          <td><?= sanitize($p['class_name']) ?><br><small class="text-muted"><?= sanitize($p['installment_label']) ?></small></td>
          <td><strong><?= formatCurrency($p['amount']) ?></strong></td>
          <td>
            <?php if ($p['proof_file_path']): ?>
              <a href="<?= BASE_URL ?>/uploads/proofs/<?= sanitize($p['proof_file_path']) ?>" target="_blank" class="btn btn-outline btn-sm">📄 View File</a>
            <?php else: ?>
              <span class="text-muted">None</span>
            <?php endif; ?>
          </td>
          <td>
            <form method="POST" style="display:inline-block">
              <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
              <button type="submit" name="action" value="approve" class="btn btn-success btn-sm" onclick="return confirm('Approve payment and send receipt?')">Approve</button>
              <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm" onclick="return confirm('Reject this proof?')">Reject</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
