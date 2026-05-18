<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/razorpay.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

requireStudent();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/student/dashboard.php');
}

$orderId   = trim($_POST['razorpay_order_id']   ?? '');
$paymentId = trim($_POST['razorpay_payment_id'] ?? '');
$signature = trim($_POST['razorpay_signature']  ?? '');

// Verify Razorpay signature
$expectedSig = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
if (!hash_equals($expectedSig, $signature)) {
    setFlash('error', 'Payment verification failed. Please contact admin.');
    redirect(BASE_URL . '/student/dashboard.php');
}

$db      = getDB();
$payment = getPaymentByOrderId($orderId);

if (!$payment) {
    setFlash('error', 'Payment record not found.');
    redirect(BASE_URL . '/student/dashboard.php');
}

if ($payment['status'] === 'paid') {
    setFlash('info', 'Payment already recorded.');
    redirect(BASE_URL . '/student/receipts.php');
}

$receiptNum = generateReceiptNumber();
$db->prepare("UPDATE payments SET status='paid', payment_mode='online',
              razorpay_payment_id=?, razorpay_signature=?, receipt_number=?, paid_at=NOW()
              WHERE razorpay_order_id=?")
   ->execute([$paymentId, $signature, $receiptNum, $orderId]);

// Send to BOTH student and admin
$fullPayment = getPaymentById((int)$payment['id']);
if ($fullPayment) {
    sendReceiptEmail($fullPayment);              // → student
    sendAdminPaymentNotification($fullPayment);  // → admin
}

setFlash('success', 'Payment successful! Receipt: ' . $receiptNum);
redirect(BASE_URL . '/student/receipts.php');
