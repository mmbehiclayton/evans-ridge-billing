<?php
$price = array_sum(array_column($list, 'agreed_price_cents'));
$paid = array_sum(array_column($list, 'paid'));
$lp = logo_path();
$cfg = config()['company'];
?>
<div class="print-header" style="display:none">
  <?php if ($lp !== ''): ?><img src="/assets/<?= e(basename($lp)) ?>" alt="<?= e($cfg['name']) ?>">
  <?php else: ?><strong><?= e($cfg['name']) ?></strong><?php endif ?>
  <div class="print-company"><?= e($cfg['address']) ?><br>Printed <?= date('j M Y') ?></div>
</div>
<div class="head"><h1>Balances</h1><?php if ($list): ?><button type="button" class="ghost noprint" data-print>Print</button><?php endif ?></div>
<form method="get" class="toolbar noprint" role="search">
  <input type="search" name="q" aria-label="Search balances" placeholder="Client name, phone or unit" value="<?= e($search) ?>">
  <button>Search</button>
  <?php if ($search !== ''): ?><a href="/balances">Clear</a><?php endif ?>
</form>
<dl class="figures">
  <div><dt>Total sales value</dt><dd><?= e(money($price)) ?></dd></div>
  <div><dt>Collected</dt><dd><?= e(money($paid)) ?></dd></div>
  <div><dt>Still owed</dt><dd><?= e(money($price - $paid)) ?></dd></div>
</dl>
<?php if (!$list): ?>
<p class="empty">No outstanding balances.</p>
<?php else: ?>
<table class="stack">
  <thead><tr><th>Client</th><th>Unit</th><th class="num">Balance</th><th>Progress</th><th>Last payment</th><th class="noprint"><span class="sr">Actions</span></th></tr></thead>
  <tbody>
  <?php foreach ($list as $s): $pct = percent_paid((int) $s['paid'], (int) $s['agreed_price_cents']);
    $daysSince = $s['last_paid'] ? (int) floor((time() - strtotime($s['last_paid'])) / 86400) : null;
    $stale = $daysSince === null || $daysSince >= 90;
  ?>
  <tr class="<?= $stale ? 'stale' : '' ?>">
    <td class="lead"><a href="/clients/<?= (int) $s['client_id'] ?>"><?= e($s['full_name']) ?></a><small><?= e($s['phone']) ?></small></td>
    <td data-label="Unit"><?= e($s['code']) ?></td>
    <td data-label="Balance" class="num"><strong><?= e(money((int) $s['agreed_price_cents'] - (int) $s['paid'])) ?></strong><small>of <?= e(money((int) $s['agreed_price_cents'])) ?></small></td>
    <td data-label="Progress"><progress max="100" value="<?= $pct ?>"></progress><small><?= $pct ?>% paid</small></td>
    <td data-label="Last payment" class="nowrap">
      <?php if ($s['last_paid']): ?>
        <?= e(nice_date($s['last_paid'])) ?><small><?= $daysSince ?> days ago<?= $stale ? ' ⚠' : '' ?></small>
      <?php else: ?><span class="tag bad">No payment</span><?php endif ?>
    </td>
    <td class="noprint actions-cell">
      <a class="button ghost small" href="/sales/<?= (int) $s['id'] ?>/pay">Record payment</a>
      <?php $wa = wa_number((string) $s['phone']); $bal = money((int) $s['agreed_price_cents'] - (int) $s['paid']);
            $msg = "Dear {$s['full_name']}, your balance for {$s['code']} is $bal. Please make your next payment at your earliest convenience. — " . config()['company']['name'];
            if ($wa): ?><a class="button ghost small" target="_blank" rel="noopener noreferrer" href="https://wa.me/<?= e($wa) ?>?text=<?= e(rawurlencode($msg)) ?>">WhatsApp</a><?php endif ?>
    </td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
