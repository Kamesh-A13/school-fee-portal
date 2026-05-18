<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();
$db = getDB();

// Filters
$classFilter = (int)($_GET['class_id'] ?? 0);
$dateFrom    = $_GET['from']   ?? date('Y-m-01');
$dateTo      = $_GET['to']     ?? date('Y-m-d');
$format      = $_GET['format'] ?? 'html';

// Build query
$where  = ["p.status = 'paid'", "DATE(p.paid_at) BETWEEN ? AND ?"];
$params = [$dateFrom, $dateTo];
if ($classFilter) {
    $where[]  = 'e.class_id = ?';
    $params[] = $classFilter;
}

$sql = "
    SELECT p.receipt_number, s.regno, s.name AS student_name, s.phone,
           c.name AS class_name, i.label AS installment,
           p.amount, p.payment_mode, p.paid_at
    FROM payments p
    JOIN enrollments e  ON e.id = p.enrollment_id
    JOIN students s     ON s.id = e.student_id
    JOIN classes c      ON c.id = e.class_id
    JOIN installments i ON i.id = p.installment_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY c.name ASC, p.paid_at DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$allClasses = getAllClasses();

// ── CSV Export ─────────────────────────────────────────────────
if ($format === 'csv') {
    if (ob_get_level()) ob_end_clean();
    $className   = $classFilter ? ($db->prepare('SELECT name FROM classes WHERE id=?') ?: null) : null;
    $fileLabel   = $classFilter ? 'class_' . $classFilter : 'all_classes';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="report_' . $fileLabel . '_' . $dateFrom . '_to_' . $dateTo . '.csv"');
    header('Cache-Control: no-cache');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Receipt No', 'Reg No', 'Student Name', 'Phone', 'Class', 'Installment', 'Amount (INR)', 'Mode', 'Paid At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['receipt_number'], $r['regno'], $r['student_name'], $r['phone'],
            $r['class_name'], $r['installment'],
            number_format((float)$r['amount'], 2), $r['payment_mode'],
            $r['paid_at'] ? date('d M Y H:i', strtotime($r['paid_at'])) : '',
        ]);
    }
    fclose($out);
    exit;
}

// ── HTML Report ────────────────────────────────────────────────
$total = array_sum(array_column($rows, 'amount'));

adminHead('Payment Report');
adminSidebar('report');
adminTopbar('Payment Report');
echo showFlash();
?>

<!-- Filter bar -->
<div class="card" style="margin-bottom:16px">
  <form method="GET" class="filter-bar" style="align-items:flex-end;flex-wrap:wrap">
    <div class="form-group" style="margin:0">
      <label style="font-size:12px">Class</label>
      <select name="class_id" class="form-control">
        <option value="">All Classes</option>
        <?php foreach ($allClasses as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $classFilter == $c['id'] ? 'selected' : '' ?>>
            <?= sanitize($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0">
      <label style="font-size:12px">From</label>
      <input type="date" name="from" class="form-control" value="<?= sanitize($dateFrom) ?>">
    </div>
    <div class="form-group" style="margin:0">
      <label style="font-size:12px">To</label>
      <input type="date" name="to" class="form-control" value="<?= sanitize($dateTo) ?>">
    </div>
    <div class="flex gap-8">
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <a href="?class_id=<?= $classFilter ?>&from=<?= urlencode($dateFrom) ?>&to=<?= urlencode($dateTo) ?>&format=csv"
         class="btn btn-success btn-sm">⬇ Export CSV</a>
      <a href="?" class="btn btn-outline btn-sm">Reset</a>
    </div>
  </form>
</div>

<!-- Summary cards -->
<?php
// Group by class for summary
$byClass = [];
foreach ($rows as $r) {
    $cn = $r['class_name'];
    if (!isset($byClass[$cn])) $byClass[$cn] = ['count' => 0, 'total' => 0];
    $byClass[$cn]['count']++;
    $byClass[$cn]['total'] += $r['amount'];
}
if (count($byClass) > 1): ?>
<div class="stats-grid" style="margin-bottom:16px">
  <?php foreach ($byClass as $cn => $d): ?>
  <div class="stat-card">
    <div class="stat-label"><?= sanitize($cn) ?></div>
    <div class="stat-value" style="font-size:20px"><?= formatCurrency($d['total']) ?></div>
    <div class="text-muted" style="font-size:12px;margin-top:4px"><?= $d['count'] ?> payment(s)</div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Table -->
<div class="card">
  <div class="flex-between" style="margin-bottom:14px">
    <h3 style="font-size:15px;font-weight:600">
      <?= $classFilter ? sanitize($allClasses[array_search($classFilter, array_column($allClasses,'id'))]['name'] ?? 'Class') : 'All Classes' ?>
      &nbsp;·&nbsp; <?= date('d M Y', strtotime($dateFrom)) ?> — <?= date('d M Y', strtotime($dateTo)) ?>
    </h3>
    <strong>Total: <?= formatCurrency($total) ?> &nbsp;|&nbsp; <?= count($rows) ?> payment(s)</strong>
  </div>

  <?php if (empty($rows)): ?>
    <p class="text-muted">No paid payments found for the selected filters.</p>
    <p class="text-muted" style="font-size:13px;margin-top:4px">Try a wider date range or select a different class.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Receipt No.</th><th>Reg No.</th><th>Student</th>
        <th>Class</th><th>Installment</th><th>Amount</th><th>Mode</th><th>Paid At</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td style="font-size:12px;color:#64748b"><?= sanitize($r['receipt_number']) ?></td>
          <td><strong><?= sanitize($r['regno']) ?></strong></td>
          <td><?= sanitize($r['student_name']) ?></td>
          <td><?= sanitize($r['class_name']) ?></td>
          <td><?= sanitize($r['installment']) ?></td>
          <td><strong><?= formatCurrency($r['amount']) ?></strong></td>
          <td><span class="badge badge-<?= $r['payment_mode']==='online'?'info':'warning' ?>"><?= ucfirst($r['payment_mode']) ?></span></td>
          <td class="text-muted" style="font-size:13px"><?= formatDateTime($r['paid_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="background:#f8fafc;font-weight:700">
          <td colspan="5" style="padding:10px 14px;text-align:right;color:#64748b">Grand Total</td>
          <td style="padding:10px 14px"><?= formatCurrency($total) ?></td>
          <td colspan="2"></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
