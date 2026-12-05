<h1>Outstanding balances</h1>
<?php
$price = array_sum(array_column($list, 'agreed_price_cents'));
$paid = array_sum(array_column($list, 'paid'));
?>
<div class="stats">
  <div class="card"><small>Total outstanding</small><strong><?= e(money($price - $paid)) ?></strong></div>
  <div class="card"><small>Paid on these sales</small><strong><?= e(money($paid)) ?></strong></div>
</div>
<p class="noprint"><a href="#" data-print>Print</a></p>
<div class="scroll"><table>
  <tr><th>Client</th><th>Unit</th><th class="num">Agreed price</th><th class="num">Paid</th><th class="num">Balance</th><th>Progress</th><th>Last payment</th></tr>
  <?php foreach ($list as $s): $pct = percent_paid((int) $s['paid'], (int) $s['agreed_price_cents']); ?>
  <tr>
    <td><a href="/clients/<?= (int) $s['client_id'] ?>"><?= e($s['full_name']) ?></a><br><small><?= e($s['phone']) ?></small></td>
    <td><?= e($s['code']) ?></td>
    <td class="num"><?= e(money((int) $s['agreed_price_cents'])) ?></td>
    <td class="num"><?= e(money((int) $s['paid'])) ?></td>
    <td class="num"><?= e(money((int) $s['agreed_price_cents'] - (int) $s['paid'])) ?></td>
    <td><progress max="100" value="<?= $pct ?>"></progress><small><?= $pct ?>%</small></td>
    <td class="num"><?= e($s['last_paid'] ?? 'None yet') ?></td>
  </tr>
  <?php endforeach ?>
  <?php if (!$list): ?><tr><td colspan="7">No outstanding balances.</td></tr><?php endif ?>
</table></div>
<script src="/assets/app.js"></script>
