<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_layout.php';

requireAdmin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $total_fees  = (float)($_POST['total_fees'] ?? 0);
    $duration    = trim($_POST['duration'] ?? '');
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    $labels  = $_POST['labels']  ?? [];
    $amounts = $_POST['amounts'] ?? [];

    if (!$name || !$duration || $total_fees <= 0) {
        $error = 'Please fill in all required fields.';
    } else {
        $db = getDB();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('INSERT INTO classes (name, description, total_fees, duration, is_active) VALUES (?,?,?,?,?)');
            $stmt->execute([$name, $description, $total_fees, $duration, $is_active]);
            $classId = $db->lastInsertId();

            $ins = $db->prepare('INSERT INTO installments (class_id, installment_number, label, amount, due_date) VALUES (?,?,?,?,?)');
            foreach ($labels as $i => $label) {
                $label  = trim($label);
                $amount = (float)($amounts[$i] ?? 0);
                $due    = !empty($_POST['due_dates'][$i]) ? $_POST['due_dates'][$i] : null;
                if ($label && $amount > 0) {
                    $ins->execute([$classId, $i + 1, $label, $amount, $due]);
                }
            }
            $db->commit();
            setFlash('success', 'Class "' . $name . '" created successfully.');
            redirect(BASE_URL . '/admin/classes/index.php');
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Error saving class: ' . $e->getMessage();
        }
    }
}

adminHead('Create Class');
adminSidebar('classes');
adminTopbar('Create New Class');
?>

<?php if ($error): ?>
  <div class="alert alert-error">✕ <?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width:700px">
  <form method="POST">
    <div class="form-group">
      <label>Class Name *</label>
      <input type="text" name="name" class="form-control" required placeholder="e.g. Class 10 - Science">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group">
        <label>Total Fees (₹) *</label>
        <input type="number" name="total_fees" class="form-control" step="0.01" min="0" required placeholder="45000">
      </div>
      <div class="form-group">
        <label>Duration *</label>
        <input type="text" name="duration" class="form-control" required placeholder="e.g. 1 Year">
      </div>
    </div>
    <div class="form-group">
      <label>Description</label>
      <textarea name="description" class="form-control" rows="2" placeholder="Optional description..."></textarea>
    </div>
    <div class="form-group">
      <label><input type="checkbox" name="is_active" checked> Active (visible to students)</label>
    </div>

    <hr style="margin:20px 0;border:none;border-top:1px solid #e2e8f0">
    <div class="flex-between" style="margin-bottom:12px">
      <h3 style="font-size:15px;font-weight:600">Installments</h3>
      <button type="button" class="btn btn-outline btn-sm" onclick="addRow()">+ Add Row</button>
    </div>
    <p class="text-muted" style="margin-bottom:12px;font-size:13px">Define up to 3 installments. Admin sets amounts manually.</p>

    <div id="install-rows">
      <?php for ($i = 0; $i < 3; $i++): $n = $i + 1; ?>
      <div class="install-row-form" style="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:8px;margin-bottom:8px;align-items:end">
        <div class="form-group" style="margin:0">
          <?php if ($i === 0): ?><label>Label</label><?php endif; ?>
          <input type="text" name="labels[]" class="form-control" placeholder="Installment <?= $n ?>" value="Installment <?= $n ?>">
        </div>
        <div class="form-group" style="margin:0">
          <?php if ($i === 0): ?><label>Amount (₹)</label><?php endif; ?>
          <input type="number" name="amounts[]" class="form-control" step="0.01" min="0" placeholder="0.00">
        </div>
        <div class="form-group" style="margin:0">
          <?php if ($i === 0): ?><label>Due Date</label><?php endif; ?>
          <input type="date" name="due_dates[]" class="form-control">
        </div>
        <?php if ($i > 0): ?>
        <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.install-row-form').remove()">✕</button>
        <?php else: ?>
        <div></div>
        <?php endif; ?>
      </div>
      <?php endfor; ?>
    </div>

    <div class="flex gap-8 mt-24">
      <button type="submit" class="btn btn-primary">Save Class</button>
      <a href="<?= BASE_URL ?>/admin/classes/index.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<script>
let rowCount = 3;
function addRow() {
  rowCount++;
  const div = document.createElement('div');
  div.className = 'install-row-form';
  div.style = 'display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:8px;margin-bottom:8px;align-items:end';
  div.innerHTML = `
    <input type="text" name="labels[]" class="form-control" placeholder="Installment ${rowCount}">
    <input type="number" name="amounts[]" class="form-control" step="0.01" min="0" placeholder="0.00">
    <input type="date" name="due_dates[]" class="form-control">
    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.install-row-form').remove()">✕</button>`;
  document.getElementById('install-rows').appendChild(div);
}
</script>

<?php adminFooter(); ?>
