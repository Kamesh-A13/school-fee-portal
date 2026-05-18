<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

$sid      = $_SESSION['student_id'];
$student  = getStudentById($sid);
$payments = getStudentPaymentHistory($sid);

$db = getDB();
$stmt = $db->prepare("
    SELECT p.*, c.name AS class_name, i.label
    FROM payments p
    JOIN enrollments e ON e.id = p.enrollment_id
    JOIN classes c ON c.id = e.class_id
    JOIN installments i ON i.id = p.installment_id
    WHERE e.student_id = ? AND p.status = 'paid'
    ORDER BY p.paid_at ASC
");
$stmt->execute([$sid]);
$rows = $stmt->fetchAll();

if (empty($rows)) {
    die("No paid fees found to generate a certificate.");
}

// Generate HTML
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Annual Fee Certificate — <?= sanitize($student['name']) ?></title>
<style>
  body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; margin: 0; padding: 0; background: #f4f4f5; }
  .cert-container { max-width: 800px; margin: 40px auto; background: #fff; padding: 40px 50px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: 1px solid #ccc; position: relative; }
  .header { text-align: center; margin-bottom: 40px; border-bottom: 2px solid #1e293b; padding-bottom: 20px; }
  .header h1 { margin: 0; color: #1e293b; font-size: 28px; text-transform: uppercase; letter-spacing: 1px; }
  .header p { margin: 5px 0 0; color: #64748b; font-size: 14px; }
  
  .student-info { margin-bottom: 30px; line-height: 1.6; }
  .student-info table { width: 100%; border-collapse: collapse; }
  .student-info td { padding: 4px 0; }
  .student-info td:first-child { font-weight: bold; width: 150px; color: #475569; }

  .year-section { margin-bottom: 40px; }
  .year-title { font-size: 18px; color: #4f46e5; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 16px; font-weight: bold; }
  
  .payment-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 14px; }
  .payment-table th, .payment-table td { border: 1px solid #cbd5e1; padding: 10px 12px; text-align: left; }
  .payment-table th { background: #f8fafc; color: #475569; font-weight: 600; }
  .payment-table td.amount { text-align: right; font-weight: bold; }
  .payment-table th.amount { text-align: right; }
  .total-row td { background: #f1f5f9; font-weight: bold; font-size: 15px; color: #1e293b; }

  .footer { margin-top: 60px; display: flex; justify-content: space-between; align-items: flex-end; }
  .signature { border-top: 1px solid #000; width: 200px; text-align: center; padding-top: 8px; font-size: 14px; }

  @media print {
    body { background: #fff; }
    .cert-container { box-shadow: none; border: none; margin: 0; padding: 20px; }
    button.print-btn { display: none; }
  }
  .print-btn { position: fixed; bottom: 30px; right: 30px; background: #4f46e5; color: #fff; border: none; padding: 12px 24px; border-radius: 50px; font-size: 16px; cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.2); transition: 0.2s; }
  .print-btn:hover { background: #4338ca; }
</style>
</head>
<body>

<div class="cert-container">
  <div class="header">
    <h1><?= APP_NAME ?></h1>
    <p>Annual Fee Payment Certificate for Tax & Academic Purposes</p>
  </div>

  <p>To Whom It May Concern,</p>
  <p>This is to certify that the following fee payments have been received from the student detailed below:</p>

  <div class="student-info">
    <table>
      <tr><td>Student Name:</td><td><?= sanitize($student['name']) ?></td></tr>
      <tr><td>Registration No:</td><td><?= sanitize($student['regno']) ?></td></tr>
      <tr><td>Parent/Guardian:</td><td><?= sanitize($student['parent_name'] ?? '—') ?></td></tr>
      <tr><td>Date of Issue:</td><td><?= date('d F Y') ?></td></tr>
    </table>
  </div>

  <div class="year-section">
    <table class="payment-table">
      <thead>
        <tr>
          <th>Date Paid</th>
          <th>Receipt No.</th>
          <th>Class</th>
          <th>Particulars</th>
          <th class="amount">Amount (INR)</th>
        </tr>
      </thead>
      <tbody>
        <?php $grandTotal = 0; foreach ($rows as $p): $grandTotal += $p['amount']; ?>
        <tr>
          <td><?= date('d M Y', strtotime($p['paid_at'])) ?></td>
          <td><?= sanitize($p['receipt_number']) ?></td>
          <td><?= sanitize($p['class_name']) ?></td>
          <td><?= sanitize($p['label']) ?></td>
          <td class="amount"><?= number_format($p['amount'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="total-row">
          <td colspan="4" style="text-align:right">Total Paid:</td>
          <td class="amount"><?= number_format($grandTotal, 2) ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <p style="margin-top:40px; font-size:14px; color:#64748b;">This is a computer-generated document and does not require a physical signature.</p>

  <div class="footer">
    <div></div>
    <div class="signature">Authorized Signatory</div>
  </div>
</div>

<button class="print-btn" onclick="window.print()">🖨 Print Certificate</button>

</body>
</html>
