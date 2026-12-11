<?php if (!$list): ?>
<p class="empty"><?= e($empty ?? 'No payments yet.') ?></p>
<?php else: ?>
<table class="stack">
  <thead><tr><th>Receipt</th><th>Paid on</th><?php if (empty($hideClient)): ?><th>Client</th><?php endif ?><th>Method</th><th class="num">Amount</th><th>Status</th><?php if (empty($hideDelete)): ?><th class="noprint"><span class="sr">Actions</span></th><?php endif ?></tr></thead>
  <tbody>
  <?php foreach ($list as $p): $isVoid = (bool) $p['voided_at']; ?>
  <tr class="<?= $isVoid ? 'void noprint' : '' ?>">
    <td class="lead"><a href="/receipts/<?= (int) $p['id'] ?>"><?= e($p['receipt_no']) ?></a></td>
    <td data-label="Paid on" class="nowrap"><?= e(nice_date($p['paid_on'])) ?></td>
    <?php if (empty($hideClient)): ?><td data-label="Client"><?= e($p['client_name']) ?></td><?php endif ?>
    <td data-label="Method"><?= e(METHODS[$p['method']]) ?> <?= e($p['reference']) ?></td>
    <td data-label="Amount" class="num strike"><?= e(money((int) $p['amount_cents'])) ?></td>
    <td data-label="Status"><span class="tag <?= $isVoid ? 'bad' : 'good' ?>"><?= $isVoid ? 'Void' : 'Valid' ?></span></td>
    <?php if (empty($hideDelete)): ?>
    <td class="noprint">
      <?php if ($isVoid): ?>
      <form method="post" action="/receipts/<?= (int) $p['id'] ?>/delete"
            data-confirm="Delete <?= e($p['receipt_no']) ?>? This cannot be undone.">
        <?= csrf_field() ?>
        <button class="ghost danger small">Delete</button>
      </form>
      <?php endif ?>
    </td>
    <?php endif ?>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
