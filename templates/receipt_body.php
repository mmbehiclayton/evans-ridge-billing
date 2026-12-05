<?php $primary = brand('primary', '#061539'); $accent = brand('accent', '#cf9724'); ?>
<div class="receipt">
  <?php if ($p['voided_at']): ?><div class="stamp">VOID</div><?php endif ?>
  <div class="band" style="background-color: <?= e($primary) ?>; border-bottom: 4px solid <?= e($accent) ?>">
    <?php if ($logo): ?><img class="logo" src="<?= e($logo) ?>" alt="<?= e($company['name']) ?>">
    <?php else: ?><h2><?= e($company['name']) ?></h2><?php endif ?>
  </div>
  <p class="small"><?= e($company['address']) ?><br><?= e($company['phone']) ?> | <?= e($company['email']) ?>
    <?php if ($company['kra_pin']): ?><br>KRA PIN: <?= e($company['kra_pin']) ?><?php endif ?></p>
  <h3 style="color: <?= e($primary) ?>">PAYMENT RECEIPT <?= e($p['receipt_no']) ?></h3>
  <table>
    <tr><th>Received from</th><td><?= e($p['client_name']) ?></td></tr>
    <tr><th>For</th><td><?= e($p['unit_label']) ?></td></tr>
    <tr><th>Date paid</th><td><?= e($p['paid_on']) ?></td></tr>
    <tr><th>Method</th><td><?= e(METHODS[$p['method']]) ?> <?= e($p['reference']) ?></td></tr>
    <tr class="total"><th>Amount received</th><td><?= e(money((int) $p['amount_cents'])) ?></td></tr>
    <tr><th>In words</th><td><?= e(amount_in_words((int) $p['amount_cents'])) ?></td></tr>
    <tr><th>Agreed price</th><td><?= e(money((int) $p['agreed_price_cents'])) ?></td></tr>
    <tr><th>Paid to date</th><td><?= e(money((int) $p['paid_to_date_cents'])) ?></td></tr>
    <tr><th>Balance</th><td><?= e(money((int) $p['balance_after_cents'])) ?></td></tr>
    <?php if ($p['etims_no']): ?><tr><th>eTIMS invoice</th><td><?= e($p['etims_no']) ?></td></tr><?php endif ?>
  </table>
  <p class="small">Issued by <?= e($p['issued_by']) ?> on <?= e($p['issued_at']) ?>. Figures are as at the time of issue.</p>
  <img class="qr" src="<?= e($qr) ?>" alt="Verification QR code">
  <p class="small">Scan to verify this receipt.<br><?= e($company['receipt_note']) ?></p>
</div>
