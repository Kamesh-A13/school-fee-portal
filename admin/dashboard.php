<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_layout.php';

requireAdmin();
$db      = getDB();
$stats   = getAdminStats();
$recent  = getRecentPayments(8);

// Fetch Revenue over last 6 months
$revStmt = $db->query("
    SELECT DATE_FORMAT(paid_at, '%b %Y') AS month_name, SUM(amount) AS total
    FROM payments
    WHERE status = 'paid' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(paid_at, '%Y-%m'), month_name
    ORDER BY DATE_FORMAT(paid_at, '%Y-%m') ASC
");
$revenueData = $revStmt->fetchAll();
$revLabels = json_encode(array_column($revenueData, 'month_name'));
$revTotals = json_encode(array_column($revenueData, 'total'));

// Fetch Pie Chart Data (Global Collection Overview)
$pieData = ['collected' => 0, 'pending' => 0];

// Expected = sum of total_fees for all enrollments
$expected = (float)$db->query("
    SELECT SUM(c.total_fees) 
    FROM enrollments e 
    JOIN classes c ON c.id = e.class_id
")->fetchColumn();

// Collected = sum of paid payments
$collected = (float)$db->query("
    SELECT SUM(amount) 
    FROM payments 
    WHERE status = 'paid'
")->fetchColumn();

$pieData['collected'] = $collected;
$pieData['pending']   = max(0.0, $expected - $collected);

adminHead('Dashboard');
adminSidebar('dashboard');
adminTopbar('Dashboard');
echo showFlash();
?>

<div class="stats-grid">
  <div class="stat-card">
    <span class="stat-icon">👥</span>
    <div class="stat-label">Total Students</div>
    <div class="stat-value"><?= $stats['total_students'] ?></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon">📚</span>
    <div class="stat-label">Active Classes</div>
    <div class="stat-value"><?= $stats['total_classes'] ?></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon">₹</span>
    <div class="stat-label">Total Revenue</div>
    <div class="stat-value"><?= formatCurrency($stats['total_revenue']) ?></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon">⏳</span>
    <div class="stat-label">Pending Payments</div>
    <div class="stat-value"><?= $stats['pending_count'] ?></div>
  </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px">
  <div class="card">
    <h3 style="font-size:16px;font-weight:600;margin-bottom:16px">Revenue (Last 6 Months)</h3>
    <canvas id="revenueChart" style="width:100%;max-height:300px"></canvas>
  </div>
  <div class="card">
    <h3 style="font-size:16px;font-weight:600;margin-bottom:16px">Collection Overview <br><small class="text-muted" style="font-weight:normal">All Sessions</small></h3>
    <canvas id="collectionChart" style="width:100%;max-height:300px"></canvas>
  </div>
</div>

<div class="card">
  <div class="flex-between" style="margin-bottom:16px">
    <h2 class="page-title" style="margin:0">Recent Payments</h2>
    <a href="<?= BASE_URL ?>/admin/payments/index.php" class="btn btn-outline btn-sm">View All</a>
  </div>
  <?php if (empty($recent)): ?>
    <p class="text-muted">No payments yet.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Receipt</th><th>Student</th><th>Class</th><th>Installment</th><th>Amount</th><th>Mode</th><th>Date</th>
      </tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr>
          <td><?= sanitize($r['receipt_number']) ?></td>
          <td><?= sanitize($r['student_name']) ?> <span class="text-muted">(<?= sanitize($r['regno']) ?>)</span></td>
          <td><?= sanitize($r['class_name']) ?></td>
          <td><?= sanitize($r['installment_label']) ?></td>
          <td><strong><?= formatCurrency($r['amount']) ?></strong></td>
          <td><span class="badge badge-<?= $r['payment_mode'] === 'online' ? 'info' : 'warning' ?>"><?= $r['payment_mode'] ?></span></td>
          <td class="text-muted"><?= formatDateTime($r['paid_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Revenue Line Chart
const revCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revCtx, {
    type: 'line',
    data: {
        labels: <?= $revLabels ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?= $revTotals ?>,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});

// Collection Pie Chart
const colCtx = document.getElementById('collectionChart').getContext('2d');
new Chart(colCtx, {
    type: 'doughnut',
    data: {
        labels: ['Collected', 'Pending'],
        datasets: [{
            data: [<?= $pieData['collected'] ?>, <?= $pieData['pending'] ?>],
            backgroundColor: ['#10b981', '#f59e0b'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        cutout: '60%',
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>

<?php adminFooter(); ?>
