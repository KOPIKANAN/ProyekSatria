<?php





$availableYears = $availableYears ?? [];
$selectedYear = $selectedYear ?? null;
$currentRoute = $_GET['route'] ?? 'dashboard';
?>
<?php if (!empty($availableYears)): ?>
<div class="d-flex justify-content-end align-items-center gap-2 mb-3">
  <span class="small text-muted">Tahun Data Cepat:</span>
  <form method="get" action="index.php" class="d-inline-block">
    <input type="hidden" name="route" value="<?php echo htmlspecialchars($currentRoute); ?>">
    <select name="year" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
      <?php foreach ($availableYears as $y): ?>
        <option value="<?php echo intval($y); ?>" <?php echo ($selectedYear === $y) ? 'selected' : ''; ?>><?php echo intval($y); ?></option>
      <?php endforeach; ?>
      <option value="all" <?php echo ($selectedYear === null) ? 'selected' : ''; ?>>Gabungan Semua Tahun</option>
    </select>
  </form>
</div>
<?php endif; ?>
