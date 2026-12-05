<?php $primary = brand('primary', '#061539'); $accent = brand('accent', '#cf9724'); ?>
<div class="receipt">
  <?php if ($p['voided_at']): ?><div class="stamp">VOID</div><?php endif ?>
  <div class="band" style="background-color: <?= e($primary) ?>; border-bottom: 4px solid <?= e($accent) ?>">
    <?php if ($logo): ?><img class="logo" src="<?= e($logo) ?>" alt="<?= e($company['name']) ?>">
    <?php else: ?><h2><?= e($company['name']) ?></h2><?php endif ?>
    <div class="contact"><?= e($company['address']) ?><br><?= e($company['phone']) ?> &nbsp; <?= e($company['email']) ?>
      <?php if ($company['kra_pin']): ?><br>KRA PIN: <?= e($company['kra_pin']) ?><?php endif ?></div>
  </div>
  <table class="title"><tr>
    <td><h3 style="color: <?= e($primary) ?>">Payment receipt</h3><?= e($p['receipt_no']) ?></td>
    <td class="right">Date paid<br><strong><?= e(nice_date($p['paid_on'])) ?></strong></td>
  </tr></table>
  <div class="amount" style="border-left: 4px solid <?= e($accent) ?>">
    <strong><?= e(money((int) $p['amount_cents'])) ?></strong><br><?= e(amount_in_words((int) $p['amount_cents'])) ?>
  </div>
  <table class="lines">
    <tr><th>Received from</th><td><?= e($p['client_name']) ?></td></tr>
    <tr><th>For</th><td><?= e($p['unit_label']) ?></td></tr>
    <tr><th>Paid by</th><td><?= e(METHODS[$p['method']]) ?> <?= e($p['reference']) ?></td></tr>
    <?php if ($p['etims_no']): ?><tr><th>eTIMS invoice</th><td><?= e($p['etims_no']) ?></td></tr><?php endif ?>
  </table>
  <table class="lines money">
    <tr><th>Purchase price</th><td><?= e(money((int) $p['agreed_price_cents'])) ?></td></tr>
    <tr><th>Paid to date</th><td><?= e(money((int) $p['paid_to_date_cents'])) ?></td></tr>
    <tr class="total"><th>Balance</th><td><?= e(money((int) $p['balance_after_cents'])) ?></td></tr>
  </table>
  <table class="foot"><tr>
    <td class="qrcell"><img class="qr" src="<?= e($qr) ?>" alt="Verification QR code"></td>
    <td>Scan to verify this receipt.<br>Issued by <?= e($p['issued_by']) ?> on <?= e(nice_date($p['issued_at'])) ?> at <?= e(date('H:i', strtotime($p['issued_at']))) ?>.<br>
      Figures are as at the time of issue.<br><?= e($company['receipt_note']) ?></td>
  </tr></table>
</div>
