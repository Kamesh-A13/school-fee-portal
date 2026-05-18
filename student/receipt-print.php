<?php
/**
 * Printable HTML Receipt — opens in new tab, user clicks Print / Save as PDF
 * Simple, no FPDF dependency needed.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();
$sid = $_SESSION['student_id'];
$id  = (int)($_GET['id'] ?? 0);

$p = getPaymentById($id);
if (!$p) { die('Receipt not found.'); }

// Verify ownership via enrollment
$enrol = getEnrollmentById($p['enrollment_id']);
if (!$enrol || $enrol['student_id'] != $sid) { die('Access denied.'); }

$paidAt = $p['paid_at'] ? date('d M Y, h:i A', strtotime($p['paid_at'])) : '—';
$mode   = ucfirst($p['payment_mode']);
$txn    = $p['razorpay_payment_id'] ?: ($p['offline_note'] ?: 'Offline Payment');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt <?= sanitize($p['receipt_number']) ?></title>
<style>
  body { font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; color: #1e293b; }
  .header { background: #4f46e5; color: white; padding: 24px; border-radius: 8px 8px 0 0; text-align: center; }
  .header h1 { margin: 0; font-size: 22px; }
  .header p  { margin: 4px 0 0; font-size: 13px; opacity: .85; }
  .body { border: 1px solid #e2e8f0; border-top: none; padding: 24px; border-radius: 0 0 8px 8px; }
  .receipt-num { text-align: center; font-size: 13px; color: #64748b; margin-bottom: 20px; }
  .row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
  .row:last-child { border-bottom: none; }
  .label { color: #64748b; }
  .amount-box { background: #4f46e5; color: white; text-align: center; padding: 16px; border-radius: 8px; margin: 20px 0; font-size: 22px; font-weight: bold; }
  .footer { text-align: center; font-size: 11px; color: #94a3b8; margin-top: 20px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none; }
  }
</style>
</head>
<body>
<div class="header">
  <h1><?= APP_FULL_NAME ?></h1>
  <p>Payment Receipt</p>
</div>
<div class="body">
  <div class="receipt-num">Receipt No: <strong><?= sanitize($p['receipt_number']) ?></strong></div>
  <div class="amount-box"><?= CURRENCY_SYMBOL . number_format($p['amount'], 2) ?></div>
  <div class="row"><span class="label">Student Name</span><span><?= sanitize($p['student_name']) ?></span></div>
  <div class="row"><span class="label">Reg. Number</span><span><?= sanitize($p['regno']) ?></span></div>
  <div class="row"><span class="label">Class</span><span><?= sanitize($p['class_name']) ?></span></div>
  <div class="row"><span class="label">Installment</span><span><?= sanitize($p['installment_label']) ?></span></div>
  <div class="row"><span class="label">Payment Mode</span><span><?= sanitize($mode) ?></span></div>
  <div class="row"><span class="label">Transaction ID</span><span><?= sanitize($txn) ?></span></div>
  <div class="row"><span class="label">Payment Date</span><span><?= sanitize($paidAt) ?></span></div>
  <div class="row"><span class="label">Status</span><span style="color:#16a34a;font-weight:bold">✓ PAID</span></div>
</div>
<div class="footer">This is a computer-generated receipt. No signature required.</div>

<div class="no-print" style="text-align:center;margin-top:20px">
  <button onclick="window.print()" style="padding:10px 24px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px">
    🖨 Print / Save as PDF
  </button>
  <a href="<?= BASE_URL ?>/student/receipts.php" style="margin-left:12px;font-size:14px">← Back</a>
</div>
</body>
</html>
