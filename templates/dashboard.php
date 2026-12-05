<h1>Dashboard</h1>
<div class="stats">
  <div class="card"><small>Paid today</small><strong><?= e(money($today)) ?></strong></div>
  <div class="card"><small>Paid this month</small><strong><?= e(money($month)) ?></strong></div>
</div>
<p>To record a payment, <a href="/clients">open the client</a> and choose their house.</p>
<h2>Recent receipts</h2>
<?php $list = $recent; require __DIR__ . '/payments_table.php'; ?>
