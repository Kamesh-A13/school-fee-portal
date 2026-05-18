<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/razorpay.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_layout.php';
require_once __DIR__ . '/../includes/mailer.php';

requireStudent();
$sid = $_SESSION['student_id'];

$enrollmentId  = (int)($_GET['enrollment']  ?? 0);
$installmentId = (int)($_GET['installment'] ?? 0);

$enrollment  = getEnrollmentById($enrollmentId);
$installment = getInstallmentById($installmentId);

// Validate ownership
if (!$enrollment || $enrollment['student_id'] != $sid || !$installment || $installment['class_id'] != $enrollment['class_id']) {
    setFlash('error', 'Invalid payment request.');
    redirect(BASE_URL . '/student/dashboard.php');
}

// Already paid?
if (in_array($installmentId, getPaidInstallmentIds($enrollmentId))) {
    setFlash('warning', 'This installment is already paid.');
    redirect(BASE_URL . '/student/dashboard.php');
}

$class   = getClassById($enrollment['class_id']);
$student = getStudentById($sid);
$db      = getDB();

// ── OFFLINE PROOF UPLOAD ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['proof_file'])) {
    $file = $_FILES['proof_file'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/proofs/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','pdf'];
        if (in_array($ext, $allowed)) {
            $filename = uniqid('proof_') . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                $db->prepare("INSERT INTO payments (enrollment_id, installment_id, amount, status, payment_mode, proof_file_path) VALUES (?, ?, ?, 'pending_approval', 'offline', ?)")
                   ->execute([$enrollmentId, $installmentId, $installment['amount'], $filename]);
                setFlash('success', 'Offline payment proof uploaded! It is pending admin approval.');
                redirect(BASE_URL . '/student/dashboard.php');
            } else {
                setFlash('error', 'Failed to save uploaded file.');
            }
        } else {
            setFlash('error', 'Invalid file type. Only JPG, PNG, and PDF allowed.');
        }
    } else {
        setFlash('error', 'Error uploading file.');
    }
}

// ── TEST MODE: bypass gateway, mark paid instantly ────────────
if (TEST_MODE && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['test_pay'] ?? '') === '1') {
    $receiptNum = generateReceiptNumber();
    $fakePayId  = 'TEST_' . strtoupper(uniqid());

    $db->prepare("INSERT INTO payments
                  (enrollment_id, installment_id, razorpay_payment_id, amount, status, payment_mode, receipt_number, paid_at)
                  VALUES (?,?,?,?,'paid','online',?,NOW())")
       ->execute([$enrollmentId, $installmentId, $fakePayId, $installment['amount'], $receiptNum]);

    $payId      = $db->lastInsertId();
    $fullPayment = getPaymentById((int)$payId);

    if ($fullPayment) {
        sendReceiptEmail($fullPayment);           // → student
        sendAdminPaymentNotification($fullPayment); // → admin
    }

    setFlash('success', '✓ Payment recorded (Test Mode). Receipt: ' . $receiptNum);
    redirect(BASE_URL . '/student/receipts.php');
}

// ── LIVE MODE: create Razorpay order ─────────────────────────
$order    = null;
$payError = '';

if (!TEST_MODE) {
    $amountPaise = (int)($installment['amount'] * 100);
    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode(['amount' => $amountPaise, 'currency' => RAZORPAY_CURRENCY, 'receipt' => 'RCPT_' . time(), 'payment_capture' => 1]),
        CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $order = json_decode($response, true);

    if ($httpCode !== 200 || empty($order['id'])) {
        $payError = 'Could not create payment order. Check Razorpay credentials in .env';
    } else {
        // Save pending record
        $db->prepare("INSERT INTO payments (enrollment_id, installment_id, razorpay_order_id, amount, status, payment_mode) VALUES (?,?,?,?,'pending','online')")
           ->execute([$enrollmentId, $installmentId, $order['id'], $installment['amount']]);
    }
}

$amountPaise = (int)($installment['amount'] * 100);

studentHead('Pay Now');
studentHeader('dashboard');
?>

<h2 class="page-title">Pay Installment</h2>

<?php if ($payError): ?>
  <div class="alert alert-error">✕ <?= sanitize($payError) ?></div>
  <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-outline">← Back</a>
<?php else: ?>

<?php if (TEST_MODE): ?>
  <div class="alert alert-warning">
    ⚠ <strong>Test Mode Active</strong> — Clicking "Pay Now" will instantly mark the installment as paid without going through any payment gateway.
  </div>
<?php endif; ?>

<div class="card" style="max-width:480px">
  <table style="width:100%;font-size:14px;margin-bottom:20px">
    <tr><td class="text-muted" style="padding:6px 0;width:130px">Class</td><td><strong><?= sanitize($class['name']) ?></strong></td></tr>
    <tr><td class="text-muted" style="padding:6px 0">Installment</td><td><?= sanitize($installment['label']) ?></td></tr>
    <tr><td class="text-muted" style="padding:6px 0">Amount</td><td><strong style="font-size:22px;color:#4f46e5"><?= formatCurrency($installment['amount']) ?></strong></td></tr>
    <tr><td class="text-muted" style="padding:6px 0">Student</td><td><?= sanitize($student['name']) ?> (<?= sanitize($student['regno']) ?>)</td></tr>
  </table>

  <?php if (TEST_MODE): ?>
    <!-- TEST MODE: direct form submit, no gateway -->
    <form method="POST">
      <input type="hidden" name="test_pay" value="1">
      <button type="submit" class="btn btn-success" style="width:100%;justify-content:center;font-size:15px;padding:12px">
        ✓ Pay <?= formatCurrency($installment['amount']) ?> (Test — No Gateway)
      </button>
    </form>
  <?php else: ?>
    <!-- LIVE MODE: Razorpay checkout -->
    <button id="rzp-btn" class="btn btn-primary" style="width:100%;justify-content:center;font-size:15px;padding:12px">
      Pay <?= formatCurrency($installment['amount']) ?> →
    </button>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
    document.getElementById('rzp-btn').onclick = function() {
      var rzp = new Razorpay({
        key:         '<?= RAZORPAY_KEY_ID ?>',
        amount:      <?= $amountPaise ?>,
        currency:    '<?= RAZORPAY_CURRENCY ?>',
        name:        '<?= APP_FULL_NAME ?>',
        description: '<?= sanitize($installment['label']) ?> — <?= sanitize($class['name']) ?>',
        order_id:    '<?= $order['id'] ?? '' ?>',
        prefill:     { name:'<?= sanitize($student['name']) ?>', email:'<?= sanitize($student['email']??'') ?>', contact:'<?= sanitize($student['phone']) ?>' },
        handler: function(response) {
          var form = document.createElement('form');
          form.method = 'POST';
          form.action = '<?= BASE_URL ?>/student/payment-callback.php';
          ['razorpay_order_id','razorpay_payment_id','razorpay_signature'].forEach(function(k){
            var i = document.createElement('input'); i.type='hidden'; i.name=k; i.value=response[k]; form.appendChild(i);
          });
          document.body.appendChild(form); form.submit();
        }
      });
      rzp.open();
    };
    </script>
  <?php endif; ?>

  <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-outline" style="width:100%;justify-content:center;margin-top:8px">Cancel</a>
</div>

<div class="card" style="max-width:480px; margin-top:20px;">
  <h3 style="font-size:16px;font-weight:600;margin-bottom:12px">Paid Offline?</h3>
  <p class="text-muted" style="font-size:13px;margin-bottom:16px">If you paid via Bank Transfer, NEFT, or Cash, upload your receipt/screenshot here for verification.</p>
  <form method="POST" enctype="multipart/form-data">
    <div class="form-group">
      <input type="file" name="proof_file" class="form-control" required accept=".jpg,.jpeg,.png,.pdf">
    </div>
    <button type="submit" class="btn btn-outline" style="width:100%;justify-content:center">📤 Upload Proof</button>
  </form>
</div>

<?php endif; ?>

<?php studentFooter(); ?>
