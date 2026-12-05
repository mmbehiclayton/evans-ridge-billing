<?php
$price = array_sum(array_column($list, 'agreed_price_cents'));
$paid = array_sum(array_column($list, 'paid'));
?>
<div class="head"><h1>Balances</h1><?php if ($list): ?><button type="button" class="ghost noprint" data-print>Print</button><?php endif ?></div>
<dl class="figures">
  <div><dt>Still owed</dt><dd><?= e(money($price - $paid)) ?></dd></div>
  <div><dt>Paid on these sales</dt><dd><?= e(money($paid)) ?></dd></div>
</dl>
<?php if (!$list): ?>
<p class="empty">No outstanding balances.</p>
<?php else: ?>
<table class="stack">
  <thead><tr><th>Client</th><th>Unit</th><th class="num">Balance</th><th>Progress</th><th>Last payment</th><th class="noprint"><span class="sr">Action</span></th></tr></thead>
  <tbody>
  <?php foreach ($list as $s): $pct = percent_paid((int) $s['paid'], (int) $s['agreed_price_cents']); ?>
  <tr>
    <td class="lead"><a href="/clients/<?= (int) $s['client_id'] ?>"><?= e($s['full_name']) ?></a><small><?= e($s['phone']) ?></small></td>
    <td data-label="Unit"><?= e($s['code']) ?></td>
    <td data-label="Balance" class="num"><strong><?= e(money((int) $s['agreed_price_cents'] - (int) $s['paid'])) ?></strong><small>of <?= e(money((int) $s['agreed_price_cents'])) ?></small></td>
    <td data-label="Progress"><progress max="100" value="<?= $pct ?>"></progress><small><?= $pct ?>% paid</small></td>
    <td data-label="Last payment" class="nowrap"><?= $s['last_paid'] ? e(nice_date($s['last_paid'])) : 'None yet' ?></td>
    <td class="noprint"><a href="/sales/<?= (int) $s['id'] ?>/pay">Record payment</a></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
