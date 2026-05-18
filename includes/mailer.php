<?php
/**
 * PHPMailer Wrapper
 * Handles all transactional emails
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

function createMailer(): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = MAIL_ENCRYPTION === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
    $mail->CharSet = 'UTF-8';
    return $mail;
}

/**
 * Send payment receipt email to student
 */
function sendReceiptEmail(array $payment): bool {
    if (empty($payment['student_email'])) return false;
    try {
        $mail = createMailer();
        $mail->addAddress($payment['student_email'], $payment['student_name']);
        $mail->isHTML(true);
        $mail->Subject = APP_FULL_NAME . ' — Payment Receipt #' . $payment['receipt_number'];
        $mail->Body    = buildReceiptEmailBody($payment);
        $mail->AltBody = strip_tags($mail->Body);
        return $mail->send();
    } catch (MailException $e) {
        error_log('Receipt email failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send notification email to admin after a payment
 */
function sendAdminPaymentNotification(array $payment): bool {
    try {
        $mail = createMailer();
        $mail->addAddress(ADMIN_EMAIL, 'Admin');
        $mail->isHTML(true);
        $mail->Subject = 'New Payment Received — ' . $payment['student_name'];
        $mail->Body    = buildAdminNotificationBody($payment);
        $mail->AltBody = strip_tags($mail->Body);
        return $mail->send();
    } catch (MailException $e) {
        error_log('Admin notification email failed: ' . $e->getMessage());
        return false;
    }
}

function buildReceiptEmailBody(array $p): string {
    $amount = CURRENCY_SYMBOL . number_format($p['amount'], 2);
    $date   = date('d M Y, h:i A', strtotime($p['paid_at']));
    $mode   = ucfirst($p['payment_mode']);
    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>
  body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:0}
  .wrap{max-width:600px;margin:30px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1)}
  .header{background:linear-gradient(135deg,#6c63ff,#48c774);padding:30px;text-align:center;color:#fff}
  .header h1{margin:0;font-size:24px}
  .body{padding:30px}
  .row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f0f0f0}
  .label{color:#888;font-size:13px}
  .value{font-weight:bold;color:#333}
  .amount{font-size:28px;color:#6c63ff;text-align:center;padding:20px 0}
  .footer{background:#f9f9f9;text-align:center;padding:20px;font-size:12px;color:#aaa}
</style></head>
<body>
<div class="wrap">
  <div class="header"><h1>✓ Payment Successful</h1><p>{$p['receipt_number']}</p></div>
  <div class="body">
    <p>Dear <strong>{$p['student_name']}</strong>,</p>
    <p>Your payment has been received. Here are the details:</p>
    <div class="amount">{$amount}</div>
    <div class="row"><span class="label">Class</span><span class="value">{$p['class_name']}</span></div>
    <div class="row"><span class="label">Installment</span><span class="value">{$p['installment_label']}</span></div>
    <div class="row"><span class="label">Payment Mode</span><span class="value">{$mode}</span></div>
    <div class="row"><span class="label">Date & Time</span><span class="value">{$date}</span></div>
    <div class="row"><span class="label">Receipt No.</span><span class="value">{$p['receipt_number']}</span></div>
    <p style="margin-top:20px;color:#666">Please login to your portal to download the PDF receipt.</p>
  </div>
  <div class="footer">&copy; " . date('Y') . " " . APP_FULL_NAME . " | This is an automated email.</div>
</div>
</body></html>
HTML;
}

function buildAdminNotificationBody(array $p): string {
    $amount = CURRENCY_SYMBOL . number_format($p['amount'], 2);
    $mode   = ucfirst($p['payment_mode']);
    $time   = date('d M Y, h:i A', strtotime($p['paid_at']));
    return <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:0}
.wrap{max-width:600px;margin:30px auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.1)}
.header{background:#1e293b;padding:24px;text-align:center;color:#fff}
.body{padding:24px}
.row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f0f0f0;font-size:14px}
.label{color:#64748b}.value{font-weight:bold;color:#1e293b}
.amt{font-size:22px;color:#4f46e5;font-weight:bold;text-align:center;padding:16px 0}
</style></head><body>
<div class="wrap">
  <div class="header"><h2 style="margin:0">💳 New Payment Received</h2></div>
  <div class="body">
    <div class="amt">{$amount}</div>
    <div class="row"><span class="label">Student</span><span class="value">{$p['student_name']} ({$p['regno']})</span></div>
    <div class="row"><span class="label">Class</span><span class="value">{$p['class_name']}</span></div>
    <div class="row"><span class="label">Installment</span><span class="value">{$p['installment_label']}</span></div>
    <div class="row"><span class="label">Mode</span><span class="value">{$mode}</span></div>
    <div class="row"><span class="label">Receipt No.</span><span class="value">{$p['receipt_number']}</span></div>
    <div class="row"><span class="label">Time</span><span class="value">{$time}</span></div>
  </div>
</div></body></html>
HTML;
}

/**
 * Send fee reminder email to a student listing their pending installments
 */
function sendReminderEmail(array $student, array $pendingInstallments): bool {
    if (empty($student['email'])) return false;
    try {
        $mail = createMailer();
        $mail->addAddress($student['email'], $student['name']);
        $mail->isHTML(true);
        $mail->Subject = APP_FULL_NAME . ' — Fee Payment Reminder';
        $mail->Body    = buildReminderEmailBody($student, $pendingInstallments);
        $mail->AltBody = strip_tags($mail->Body);
        return $mail->send();
    } catch (MailException $e) {
        error_log('Reminder email failed for ' . $student['email'] . ': ' . $e->getMessage());
        return false;
    }
}

function buildReminderEmailBody(array $s, array $insts): string {
    $rows = '';
    $total = 0;
    foreach ($insts as $i) {
        $amt    = CURRENCY_SYMBOL . number_format($i['amount'], 2);
        $total += $i['amount'];
        $rows  .= "<tr><td style='padding:8px 12px;border-bottom:1px solid #f0f0f0'>{$i['label']}</td><td style='padding:8px 12px;border-bottom:1px solid #f0f0f0;text-align:right;font-weight:bold;color:#dc2626'>{$amt}</td></tr>";
    }
    $totalFmt = CURRENCY_SYMBOL . number_format($total, 2);
    $loginUrl = BASE_URL . '/student/index.php';
    return <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:0}
.wrap{max-width:600px;margin:30px auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.1)}
.header{background:linear-gradient(135deg,#dc2626,#f59e0b);padding:28px;text-align:center;color:#fff}
.header h1{margin:0;font-size:22px}
.body{padding:28px}
table{width:100%;border-collapse:collapse}
.footer{background:#f8fafc;text-align:center;padding:16px;font-size:12px;color:#94a3b8}
.btn{display:inline-block;background:#4f46e5;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:bold;margin-top:20px}
</style></head><body>
<div class="wrap">
  <div class="header"><h1>⚠ Fee Payment Reminder</h1></div>
  <div class="body">
    <p>Dear <strong>{$s['name']}</strong>,</p>
    <p>This is a reminder that the following fee installments are <strong style="color:#dc2626">pending</strong> for <strong>{$s['class_name']}</strong>:</p>
    <table style="margin:16px 0;border:1px solid #e2e8f0;border-radius:6px;overflow:hidden">
      <thead><tr style="background:#f8fafc"><th style="padding:10px 12px;text-align:left;font-size:13px;color:#64748b">Installment</th><th style="padding:10px 12px;text-align:right;font-size:13px;color:#64748b">Amount</th></tr></thead>
      <tbody>{$rows}</tbody>
      <tfoot><tr style="background:#fef3c7"><td style="padding:10px 12px;font-weight:bold">Total Pending</td><td style="padding:10px 12px;text-align:right;font-weight:bold;color:#dc2626">{$totalFmt}</td></tr></tfoot>
    </table>
    <p style="color:#64748b;font-size:14px">Please login to the portal to pay your fees online.</p>
    <p style="color:#64748b;font-size:13px"><strong>Login:</strong> Reg No: <strong>{$s['regno']}</strong> + Your Date of Birth</p>
    <div style="text-align:center"><a href="{$loginUrl}" class="btn">Pay Now →</a></div>
  </div>
  <div class="footer">&copy; {$s['class_name']} | {$_ENV['APP_FULL_NAME']} | Automated reminder</div>
</div></body></html>
HTML;
}
