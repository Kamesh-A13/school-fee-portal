<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin('super_admin');
$classes = getDB()->query("SELECT * FROM classes ORDER BY name ASC")->fetchAll();

$results = null;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_FILES['csvfile']['tmp_name'])) {
        $error = 'Please upload a CSV file.';
    } else {
        $parsed   = parseStudentCsv($_FILES['csvfile']['tmp_name']);
        $rows     = $parsed['rows'];
        $csvErrs  = $parsed['errors'];
        $classId  = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

        $inserted = 0; $skipped = 0; $skipList = [];
        $db = getDB();

        foreach ($rows as $row) {
            $cid = $classId; // default to dropdown selection
            if (!empty($row['class_name'])) {
                // Find class by name
                $stmt = $db->prepare('
                    SELECT id FROM classes 
                    WHERE name = ? 
                    LIMIT 1
                ');
                $stmt->execute([$row['class_name']]);
                $found = $stmt->fetchColumn();
                if ($found) {
                    $cid = (int)$found;
                } else {
                    $csvErrs[] = "Regno {$row['regno']}: Class '{$row['class_name']}' not found.";
                    $skipped++; $skipList[] = $row['regno']; 
                    continue;
                }
            }

            // Check duplicate
            $chk = $db->prepare('SELECT id FROM students WHERE regno = ?');
            $chk->execute([$row['regno']]);
            if ($chk->fetch()) { $skipped++; $skipList[] = $row['regno']; continue; }

            $db->prepare('INSERT INTO students (regno, name, email, phone, parent_name, dob, class_id) VALUES (?,?,?,?,?,?,?)')
               ->execute([$row['regno'], $row['name'], $row['email'] ?: null, $row['phone'], $row['parent_name'], $row['dob'], $cid ?: null]);
            $sid = $db->lastInsertId();
            if ($cid) {
                ensureEnrollment((int)$sid, $cid);  // fees auto-assigned from class
            }
            $inserted++;
        }
        $results = compact('inserted', 'skipped', 'skipList', 'csvErrs');
    }
}

adminHead('Import Students');
adminSidebar('import');
adminTopbar('Import Students via CSV');
echo showFlash();
?>

<?php if ($error): ?>
  <div class="alert alert-error">✕ <?= sanitize($error) ?></div>
<?php endif; ?>

<?php if ($results): ?>
  <div class="alert alert-success">✓ Import complete: <strong><?= $results['inserted'] ?></strong> added, <?= $results['skipped'] ?> skipped (duplicate reg no).</div>
  <?php if (!empty($results['skipList'])): ?>
    <div class="alert alert-warning">⚠ Skipped reg nos: <?= implode(', ', array_map('sanitize', $results['skipList'])) ?></div>
  <?php endif; ?>
  <?php if (!empty($results['csvErrs'])): ?>
    <div class="alert alert-warning">⚠ CSV errors: <?= implode('; ', array_map('sanitize', $results['csvErrs'])) ?></div>
  <?php endif; ?>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

  <!-- Upload form -->
  <div class="card">
    <h3 style="font-size:15px;font-weight:600;margin-bottom:14px">Upload CSV File</h3>
    <form method="POST" enctype="multipart/form-data">
      <div class="form-group">
        <label>CSV File *</label>
        <input type="file" name="csvfile" class="form-control" accept=".csv" required>
      </div>
      <div class="form-group">
        <label>Assign All to Class <small class="text-muted">(override CSV column)</small></label>
        <select name="class_id" class="form-control">
          <option value="">— Use class_id from CSV —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Upload & Import</button>
    </form>
  </div>

  <!-- CSV Format guide -->
  <div class="card">
    <h3 style="font-size:15px;font-weight:600;margin-bottom:14px">CSV Format</h3>
    <p class="text-muted" style="font-size:13px;margin-bottom:12px">
      First row must be a header row. Supported columns:
    </p>
    <table style="font-size:13px">
      <thead><tr>
        <th>Column</th><th>Required?</th><th>Example</th>
      </tr></thead>
      <tbody>
        <tr><td><code>regno</code></td><td>✓ Yes</td><td>STU001</td></tr>
        <tr><td><code>name</code></td><td>✓ Yes</td><td>Ravi Kumar</td></tr>
        <tr><td><code>dob</code></td><td>✓ Yes</td><td>2008-06-15</td></tr>
        <tr><td><code>phone</code></td><td>✓ Yes</td><td>9876543210</td></tr>
        <tr><td><code>parent_name</code></td><td>✓ Yes</td><td>Suresh Kumar</td></tr>
        <tr><td><code>email</code></td><td>No</td><td>ravi@mail.com</td></tr>
        <tr><td><code>class_name</code></td><td>No</td><td>Class 1</td></tr>
      </tbody>
    </table>

    <div style="margin-top:16px">
      <a href="<?= BASE_URL ?>/admin/students/sample.csv" class="btn btn-outline btn-sm">⬇ Download Sample CSV</a>
    </div>
  </div>
</div>

<?php adminFooter(); ?>
