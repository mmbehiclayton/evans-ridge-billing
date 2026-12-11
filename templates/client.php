<?php
$crumbs = [['Clients', '/clients']];
$active = array_filter($sales, fn($s) => $s['status'] === 'active');
$open = !$active || isset($_GET['sell']) || old('unit_id') !== '';
$totalPrice = array_sum(array_map(fn($s) => (int) $s['agreed_price_cents'], $active));
$totalPaid  = array_sum(array_map(fn($s) => (int) $s['paid'],               $active));
$totalBal   = $totalPrice - $totalPaid;
$lp = logo_path(); $cfg = config()['company'];
?>
<div class="print-header" style="display:none">
  <?php if ($lp !== ''): ?><img src="/assets/<?= e(basename($lp)) ?>" alt="<?= e($cfg['name']) ?>">
  <?php else: ?><strong><?= e($cfg['name']) ?></strong><?php endif ?>
  <div class="print-company"><?= e($cfg['address']) ?><br>Printed <?= date('j M Y') ?></div>
</div>
<div class="head">
  <div>
    <h1><?= e($client['full_name']) ?></h1>
    <p class="muted"><a href="tel:<?= e($client['phone']) ?>"><?= e($client['phone']) ?></a>
      <?php if ($client['email']): ?><br><a href="mailto:<?= e($client['email']) ?>"><?= e($client['email']) ?></a><?php endif ?></p>
  </div>
  <div class="actions noprint">
    <a class="button ghost" href="/clients/<?= (int) $client['id'] ?>/edit">Edit details</a>
    <?php if ($sales): ?><button type="button" class="ghost" data-print>Print statement</button><?php endif ?>
    <?php if (!$sales): ?>
    <form method="post" action="/clients/<?= (int) $client['id'] ?>/delete"
          data-confirm="Delete <?= e($client['full_name']) ?>? This cannot be undone.">
      <?= csrf_field() ?>
      <button class="ghost danger small">Delete client</button>
    </form>
    <?php endif ?>
  </div>
</div>

<?php if (count($active) > 1): ?>
<dl class="figures" style="margin-bottom:20px">
  <div><dt>Total purchase price</dt><dd><?= e(money($totalPrice)) ?></dd></div>
  <div><dt>Total collected</dt><dd><?= e(money($totalPaid)) ?></dd></div>
  <div><dt>Total outstanding</dt><dd><?= e(money($totalBal)) ?></dd></div>
  <div><dt>Units</dt><dd><?= count($active) ?></dd></div>
</dl>
<?php endif ?>

<?php foreach ($sales as $s):
  $price = (int) $s['agreed_price_cents']; $balance = $price - $s['paid'];
  $valid = array_map(fn($p) => (int) $p['amount_cents'], array_filter($s['payments'], fn($p) => !$p['voided_at']));
?>
<section class="panel sale">
  <div class="head sub">
    <h2><?= e($s['code']) ?> <span class="muted"><?= e($s['description']) ?></span></h2>
    <?php if ($s['status'] === 'cancelled'): ?><span class="tag bad">Cancelled</span>
    <?php elseif ($balance <= 0): ?><span class="tag good">Fully paid</span>
    <?php else: ?><a class="button gold noprint" href="/sales/<?= (int) $s['id'] ?>/pay">Record payment</a><?php endif ?>
  </div>
  <?php if ($s['status'] === 'active'): ?>
  <dl class="figures compact">
    <div><dt>Paid</dt><dd><?= e(money($s['paid'])) ?></dd></div>
    <div><dt>Balance</dt><dd><?= e(money($balance)) ?></dd></div>
    <div><dt>Purchase price</dt><dd><?= e(money($price)) ?></dd></div>
  </dl>
  <?= payment_bar($valid, $price) ?>
  <p class="muted"><?= percent_paid($s['paid'], $price) ?>% paid in <?= count($valid) ?> <?= count($valid) === 1 ? 'installment' : 'installments' ?>. Agreed on <?= e(nice_date($s['agreement_date'])) ?>.</p>
  <?php endif ?>
  <?php $list = $s['payments']; $hideClient = true; require __DIR__ . '/payments_table.php'; ?>
  <?php if ($s['status'] === 'active' && $s['paid'] === 0): ?>
  <form method="post" action="/sales/<?= (int) $s['id'] ?>/cancel" class="noprint" data-confirm="Cancel this sale? Use this only if it was entered by mistake.">
    <?= csrf_field() ?><button class="link danger">Cancel this sale</button>
  </form>
  <?php endif ?>
</section>
<?php endforeach ?>

<details class="panel noprint" <?= $open ? 'open' : '' ?>>
  <summary><?= $active ? 'Add another house' : 'Add the house they are buying' ?></summary>
  <?php if (!$units): ?>
    <p>There are no houses available. <a href="/units?client=<?= (int) $client['id'] ?>">Add a unit</a>, and you will come back here.</p>
  <?php else: ?>
  <form method="post" action="/sales" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="client_id" value="<?= (int) $client['id'] ?>">
    <label>House or unit
      <select name="unit_id" required data-prices>
        <?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>" data-price="<?= e(plain_amount((int) $u['list_price_cents'])) ?>" <?= old('unit_id') === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['code'] . ' ' . $u['description']) ?></option><?php endforeach ?>
      </select>
    </label>
    <label>Purchase price (KES) <input name="price" inputmode="decimal" data-money value="<?= e(old('price', plain_amount((int) $units[0]['list_price_cents']))) ?>"></label>
    <label>Agreement date <input type="date" name="agreement_date" required max="<?= date('Y-m-d') ?>" value="<?= e(old('agreement_date', date('Y-m-d'))) ?>"></label>
    <div class="actions"><button>Create sale</button></div>
  </form>
  <?php endif ?>
</details>
