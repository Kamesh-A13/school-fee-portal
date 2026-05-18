<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();

$id      = (int)($_GET['id'] ?? 0);
$student = getStudentById($id);
if (!$student) { setFlash('error', 'Student not found.'); redirect(BASE_URL . '/admin/students/index.php'); }

$db = getDB();
// Get enrollments with installment payment status
$enrollments = getStudentEnrollments($id);
$payments    = getStudentPaymentHistory($id);

// Offline mark handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_offline'])) {
    $enrollmentId  = (int)$_POST['enrollment_id'];
    $installmentId = (int)$_POST['installment_id'];
    $note          = trim($_POST['offline_note'] ?? 'Marked paid offline by admin');

    // Check not already paid
    $check = $db->prepare("SELECT id FROM payments WHERE enrollment_id=? AND installment_id=? AND status='paid'");
    $check->execute([$enrollmentId, $installmentId]);
    if ($check->fetch()) {
        setFlash('warning', 'This installment is already marked as paid.');
    } else {
        $inst        = getInstallmentById($installmentId);
        $receiptNum  = generateReceiptNumber();
        $db->prepare("INSERT INTO payments (enrollment_id, installment_id, amount, status, payment_mode, offline_note, marked_by_admin, receipt_number, paid_at)
                      VALUES (?,?,?,'paid','offline',?,?,?,NOW())")
           ->execute([$enrollmentId, $installmentId, $inst['amount'], $note, $_SESSION['admin_id'], $receiptNum]);
        setFlash('success', 'Installment marked as paid offline. Receipt: ' . $receiptNum);
    }
    redirect(BASE_URL . '/admin/students/view.php?id=' . $id);
}

adminHead('Student Detail');
adminSidebar('students');
adminTopbar('Student: ' . $student['name']);
echo showFlash();
?>

<div class="flex-between" style="margin-bottom:16px">
  <div></div>
  <a href="<?= BASE_URL ?>/admin/students/edit.php?id=<?= $student['id'] ?>" class="btn btn-warning btn-sm">✏ Edit Student / Change Class</a>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px">

  <!-- Student Info -->
  <div class="card">
    <h3 style="font-size:15px;font-weight:600;margin-bottom:14px">Student Info</h3>
    <table style="font-size:14px">
      <tr><td class="text-muted" style="padding:5px 0;width:90px">Reg No.</td><td><strong><?= sanitize($student['regno']) ?></strong></td></tr>
      <tr><td class="text-muted" style="padding:5px 0">Name</td><td><?= sanitize($student['name']) ?></td></tr>
      <tr><td class="text-muted" style="padding:5px 0">Phone</td><td><?= sanitize($student['phone']) ?></td></tr>
      <tr><td class="text-muted" style="padding:5px 0">Parent</td><td><?= sanitize($student['parent_name']) ?></td></tr>
      <tr><td class="text-muted" style="padding:5px 0">DOB</td><td><?= formatDate($student['dob']) ?></td></tr>
      <tr><td class="text-muted" style="padding:5px 0">Email</td><td><?= sanitize($student['email'] ?? '—') ?></td></tr>
      <tr><td class="text-muted" style="padding:5px 0">Joined</td><td><?= formatDate($student['created_at']) ?></td></tr>
    </table>
  </div>

  <!-- Enrollment & Installments -->
  <div>
    <?php foreach ($enrollments as $enrol): ?>
    <?php
      $installs    = getInstallmentsByClass($enrol['class_id']);
      $paidIds     = getPaidInstallmentIds($enrol['id']);
    ?>
    <div class="card" style="margin-bottom:16px">
      <div class="flex-between" style="margin-bottom:12px">
        <h3 style="font-size:15px;font-weight:600"><?= sanitize($enrol['class_name']) ?></h3>
        <span class="text-muted" style="font-size:13px">Total: <?= formatCurrency($enrol['total_fees']) ?></span>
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
            <td style="padding:8px;text-align:right;font-weight:600"><?= formatCurrency($inst['amount']) ?></td>
            <td style="padding:8px;text-align:center">
              <span class="badge badge-<?= $paid ? 'success' : 'warning' ?>">
                <?= $paid ? 'Paid' : 'Pending' ?>
              </span>
            </td>
            <td style="padding:8px;text-align:center">
              <?php if (!$paid): ?>
              <button class="btn btn-warning btn-sm" onclick="markOffline(<?= $enrol['id'] ?>, <?= $inst['id'] ?>)">
                Mark Offline Paid
              </button>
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

    <?php if (empty($enrollments)): ?>
      <div class="card">
        <p class="text-muted">Student is not assigned to any class yet.</p>
        <a href="<?= BASE_URL ?>/admin/students/edit.php?id=<?= $student['id'] ?>" class="btn btn-primary btn-sm" style="margin-top:10px">Assign a Class →</a>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Payment History -->
<div class="card mt-24">
  <h3 style="font-size:15px;font-weight:600;margin-bottom:14px">Payment History</h3>
  <?php if (empty($payments)): ?>
    <p class="text-muted">No payments recorded yet.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Receipt</th><th>Class</th><th>Installment</th><th>Amount</th><th>Mode</th><th>Date</th>
      </tr></thead>
      <tbody>
      <?php foreach ($payments as $pay): ?>
      <tr>
        <td><?= sanitize($pay['receipt_number']) ?></td>
        <td><?= sanitize($pay['class_name']) ?></td>
        <td><?= sanitize($pay['installment_label']) ?></td>
        <td><strong><?= formatCurrency($pay['amount']) ?></strong></td>
        <td><span class="badge badge-<?= $pay['payment_mode'] === 'online' ? 'info' : 'warning' ?>"><?= $pay['payment_mode'] ?></span></td>
        <td class="text-muted"><?= formatDateTime($pay['paid_at']) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- Offline Modal -->
<div id="offline-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:999;align-items:center;justify-content:center">
  <div class="card" style="width:400px;max-width:95vw">
    <h3 style="font-size:15px;font-weight:600;margin-bottom:14px">Mark as Paid Offline</h3>
    <form method="POST">
      <input type="hidden" name="mark_offline" value="1">
      <input type="hidden" name="enrollment_id" id="modal-enrollment">
      <input type="hidden" name="installment_id" id="modal-installment">
      <div class="form-group">
        <label>Note (optional)</label>
        <input type="text" name="offline_note" class="form-control" placeholder="e.g. Cash received at office" value="Cash collected by Admin">
      </div>
      <div class="flex gap-8">
        <button type="submit" class="btn btn-success">Confirm</button>
        <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function markOffline(enrollId, installId) {
  document.getElementById('modal-enrollment').value  = enrollId;
  document.getElementById('modal-installment').value = installId;
  document.getElementById('offline-modal').style.display = 'flex';
}
function closeModal() {
  document.getElementById('offline-modal').style.display = 'none';
}
</script>

<?php adminFooter(); ?>
