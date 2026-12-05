<h1>Record payment</h1>
<p><strong><?= e($sale['full_name']) ?></strong>, <?= e($sale['code'] . ' ' . $sale['description']) ?><br>
Outstanding balance: <strong><?= e(money($balance)) ?></strong></p>
<?php if ($error): ?><p class="notice error"><?= e($error) ?></p><?php endif ?>

<?php if ($preview): ?>
<section class="card">
  <h2>Check before issuing</h2>
  <p>Amount: <strong><?= e(money($preview['amount'])) ?></strong><br>
     <?= e(amount_in_words($preview['amount'])) ?><br>
     Method: <?= e(METHODS[$preview['method']]) ?> <?= e($preview['reference']) ?><br>
     Paid on: <?= e($preview['paid_on']) ?><br>
     Balance after: <strong><?= e(money($preview['balance_after'])) ?></strong></p>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="step" value="confirm">
    <input type="hidden" name="nonce" value="<?= e($_SESSION['nonce']) ?>">
    <?php foreach ($form as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach ?>
    <button>Issue receipt</button>
  </form>
</section>
<h2>Or change the details</h2>
<?php endif ?>

<form method="post" class="grid card">
  <?= csrf_field() ?>
  <label>Amount (KES) <input name="amount" required inputmode="decimal" value="<?= e($form['amount']) ?>"></label>
  <label>Method
    <select name="method" required>
      <?php foreach (METHODS as $k => $label): ?><option value="<?= e($k) ?>" <?= $form['method'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?>
    </select>
  </label>
  <label>Reference (not needed for cash) <input name="reference" maxlength="60" value="<?= e($form['reference']) ?>"></label>
  <label>Date paid <input type="date" name="paid_on" required max="<?= date('Y-m-d') ?>" value="<?= e($form['paid_on']) ?>"></label>
  <button>Preview</button>
</form>
