<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="page-title">Perencanaan <?php echo (int)$p['tahun']; ?> &ndash; <?php echo $h($p['dataset_title']); ?></div>
    <div class="page-subtitle"><?php echo $h($p['category']); ?> &middot; <?php echo $h($p['jenis']); ?> &middot; oleh <?php echo $h($p['user_name'] ?? '-'); ?> &middot; <?php echo Plan::statusLabel($p['status']); ?></div>
  </div>
  <a class="btn btn-secondary" href="<?php echo $canVerify ? 'index.php?route=plan&action=list' : 'index.php?route=dataset'; ?>"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>
<?php if ($p['revision_note']): ?><div class="alert alert-danger"><b>Catatan revisi:</b> <?php echo nl2br($h($p['revision_note'])); ?></div><?php endif; ?>
<?php $cur = null; foreach ($answers as $k => $v): list($sec, $label) = array_pad(explode('|', $k, 2), 2, ''); ?>
  <?php if ($sec !== $cur): ?><?php if ($cur !== null) echo '</tbody></table></div>'; $cur = $sec; ?>
    <div class="card mb-3"><div class="card-header fw-bold"><?php echo $h($sec); ?></div><table class="table table-sm mb-0"><tbody>
  <?php endif; ?>
  <tr><th class="w-25 small"><?php echo $h($label); ?></th><td class="small"><?php echo nl2br($h($v)); ?></td></tr>
<?php endforeach; if ($cur !== null) echo '</tbody></table></div>'; ?>
<?php if ($canVerify && $p['status'] === 'waiting_for_verification'): ?>
  <div class="card card-body mb-4">
    <form method="post" action="index.php?route=plan&action=revise" class="mb-2">
      <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
      <textarea name="note" class="form-control mb-2" rows="2" placeholder="Catatan revisi (wajib jika minta revisi)"></textarea>
      <button class="btn btn-outline-danger"><i class="bi bi-arrow-repeat me-1"></i>Minta Revisi</button>
    </form>
    <form method="post" action="index.php?route=plan&action=approve" onsubmit="return confirm('Setujui perencanaan ini?')">
      <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
      <button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Setujui</button>
    </form>
  </div>
<?php endif; ?>
