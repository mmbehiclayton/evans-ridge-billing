<h1><?= e($client['full_name']) ?></h1>
<p><?= e($client['phone']) ?> <?= e($client['email']) ?></p>
<p class="noprint"><a href="#" data-print>Print statement</a></p>

<?php foreach ($sales as $s): $balance = (int) $s['agreed_price_cents'] - $s['paid']; ?>
<section class="card">
  <h2><?= e($s['code']) ?> <?= e($s['description']) ?><?= $s['status'] === 'cancelled' ? ' (cancelled)' : '' ?></h2>
  <p>Agreed price <strong><?= e(money((int) $s['agreed_price_cents'])) ?></strong> on <?= e($s['agreement_date']) ?><br>
     Paid <strong><?= e(money($s['paid'])) ?></strong>
     <?php if ($s['status'] === 'active'): ?><br>Balance <strong><?= e(money($balance)) ?></strong><?php endif ?></p>
  <?php if ($s['status'] === 'active'): $pct = percent_paid($s['paid'], (int) $s['agreed_price_cents']); ?>
    <progress max="100" value="<?= $pct ?>"></progress>
    <small><?= $pct ?>% paid</small>
    <div class="inline noprint">
      <?php if ($balance > 0): ?><a class="button" href="/sales/<?= (int) $s['id'] ?>/pay">Record payment</a><?php else: ?><strong>Fully paid</strong><?php endif ?>
      <?php if ($s['paid'] === 0): ?>
        <form method="post" action="/sales/<?= (int) $s['id'] ?>/cancel"><?= csrf_field() ?><button class="link">Cancel sale (entered by mistake)</button></form>
      <?php endif ?>
    </div>
  <?php endif ?>
  <?php $list = $s['payments']; require __DIR__ . '/payments_table.php'; ?>
</section>
<?php endforeach ?>

<section class="card noprint">
  <h2>New sale</h2>
  <?php if (!$units): ?>
    <p>No free units. <a href="/units">Add a unit</a> first.</p>
  <?php else: ?>
  <form method="post" action="/sales" class="grid">
    <?= csrf_field() ?>
    <input type="hidden" name="client_id" value="<?= (int) $client['id'] ?>">
    <label>House / unit
      <select name="unit_id" required data-prices>
        <?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>" data-price="<?= e(plain_amount((int) $u['list_price_cents'])) ?>"><?= e($u['code'] . ' ' . $u['description']) ?></option><?php endforeach ?>
      </select>
    </label>
    <label>Agreed price (KES) <input name="price" inputmode="decimal" value="<?= e(plain_amount((int) $units[0]['list_price_cents'])) ?>"></label>
    <label>Agreement date <input type="date" name="agreement_date" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></label>
    <button>Create sale</button>
  </form>
  <?php endif ?>
</section>

<details class="card noprint">
  <summary>Edit client details</summary>
  <form method="post" class="grid"><?= csrf_field() ?><?php $c = $client; require __DIR__ . '/client_fields.php'; ?><button>Save</button></form>
</details>
<script src="/assets/app.js"></script>
