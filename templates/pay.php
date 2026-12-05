<?php
$crumbs = [['Record payment', '/payments/new'], [$sale['full_name'], '/clients/' . (int) $sale['client_id']]];
$method = $form['method'] ?: 'mpesa';
?>
<h1>Record payment</h1>
<ol class="steps">
  <li <?= $preview ? 'class="done"' : 'aria-current="step"' ?>>Payment details</li>
  <li <?= $preview ? 'aria-current="step"' : '' ?>>Confirm</li>
  <li>Receipt</li>
</ol>
<p class="who"><strong><?= e($sale['full_name']) ?></strong>, <?= e($sale['code'] . ' ' . $sale['description']) ?><br>
  <span class="muted">Outstanding balance <?= e(money($balance)) ?></span></p>
<?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif ?>

<?php if ($balance <= 0): ?>
<p class="empty">This house is fully paid. <a href="/clients/<?= (int) $sale['client_id'] ?>">Back to the client</a></p>
<?php elseif ($preview): ?>
<section class="panel form">
  <h2>Check before issuing</h2>
  <p class="big"><?= e(money($preview['amount'])) ?></p>
  <p class="muted"><?= e(amount_in_words($preview['amount'])) ?></p>
  <dl class="review">
    <dt>Method</dt><dd><?= e(METHODS[$preview['method']]) ?> <?= e($preview['reference']) ?></dd>
    <dt>Date paid</dt><dd><?= e(nice_date($preview['paid_on'])) ?></dd>
    <dt>Balance after</dt><dd><?= e(money($preview['balance_after'])) ?></dd>
  </dl>
  <p class="muted">A receipt cannot be edited once issued. It can only be voided.</p>
  <div class="actions">
    <form method="post" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="step" value="confirm">
      <input type="hidden" name="nonce" value="<?= e($_SESSION['nonce']) ?>">
      <?php foreach ($form as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach ?>
      <button class="gold">Issue receipt</button>
    </form>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="step" value="edit">
      <?php foreach ($form as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach ?>
      <button class="ghost">Back and edit</button>
    </form>
  </div>
</section>
<?php else: ?>
<form method="post" class="panel form" data-pay data-balance="<?= (int) $balance ?>">
  <?= csrf_field() ?>
  <label>Amount received (KES) <input class="big" name="amount" required inputmode="decimal" data-money autofocus value="<?= e($form['amount']) ?>"></label>
  <p class="hint"><button type="button" class="link" data-fill="<?= e(plain_amount($balance)) ?>">Use the full balance</button> <span data-after aria-live="polite"></span></p>
  <fieldset class="choices">
    <legend>Paid by</legend>
    <?php foreach (METHODS as $k => $label): ?>
    <label><input type="radio" name="method" value="<?= e($k) ?>" <?= $method === $k ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
    <?php endforeach ?>
  </fieldset>
  <label><span data-ref-label>Transaction or cheque reference</span> <input name="reference" maxlength="60" autocapitalize="characters" value="<?= e($form['reference']) ?>"></label>
  <label>Date paid <input type="date" name="paid_on" required max="<?= date('Y-m-d') ?>" value="<?= e($form['paid_on']) ?>"></label>
  <div class="actions"><button>Review payment</button><a href="/clients/<?= (int) $sale['client_id'] ?>">Cancel</a></div>
</form>
<?php endif ?>
