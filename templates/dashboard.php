<div class="head">
  <h1>Dashboard</h1>
  <a class="button gold" href="/payments/new">Record payment</a>
</div>
<?php if (!$steps['payments']):
  $todo = [['units', 'Add a house or unit', '/units'], ['clients', 'Add a client', '/clients/new'],
           ['sales', 'Link the client to their house', '/clients'], ['payments', 'Record the first payment', '/payments/new']]; ?>
<section class="panel">
  <h2>Get started</h2>
  <ol class="checklist">
    <?php foreach ($todo as [$key, $label, $url]): ?>
    <li class="<?= $steps[$key] ? 'done' : '' ?>"><a href="<?= $url ?>"><?= e($label) ?></a><?= $steps[$key] ? ' <span class="tag good">Done</span>' : '' ?></li>
    <?php endforeach ?>
  </ol>
</section>
<?php endif ?>
<dl class="figures">
  <div><dt>Received today</dt><dd><?= e(money($today)) ?></dd></div>
  <div><dt>Received this month</dt><dd><?= e(money($month)) ?></dd></div>
  <div><dt>Received this year</dt><dd><?= e(money($year)) ?></dd></div>
  <div><dt><a href="/receipts?month=<?= date('Y-m') ?>">Receipts this month</a></dt><dd><?= (int) $receipts_month ?></dd></div>
  <div><dt><a href="/balances">Still owed</a></dt><dd><?= e(money($outstanding)) ?></dd></div>
  <div><dt><a href="/units">Houses available</a></dt><dd><?= (int) $free ?></dd></div>
</dl>
<div class="head sub"><h2>Recent receipts</h2><a href="/receipts">See all receipts</a></div>
<?php $list = $recent; require __DIR__ . '/payments_table.php'; ?>
