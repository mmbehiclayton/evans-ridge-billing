<div class="head"><h1>Audit log</h1></div>
<p class="muted">Last 500 events. Most recent first.</p>
<?php if (!$entries): ?>
<p class="empty">No audit events yet.</p>
<?php else: ?>
<table class="stack">
  <thead><tr><th>When</th><th>Who</th><th>IP</th><th>Action</th><th>Details</th></tr></thead>
  <tbody>
  <?php foreach ($entries as $e): ?>
  <tr>
    <td class="nowrap"><?= e(nice_date($e['at'])) ?> <small><?= e(substr($e['at'], 11, 5)) ?></small></td>
    <td><?= e($e['actor'] ?? '—') ?></td>
    <td class="muted"><small><?= e($e['ip'] ?? '—') ?></small></td>
    <td><span class="audit-action <?= e(audit_class($e['action'])) ?>"><?= e($e['action']) ?></span></td>
    <td class="muted"><?= e($e['details'] ?? '') ?></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
