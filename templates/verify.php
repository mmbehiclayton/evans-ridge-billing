<?php
// Show only enough of the name for the holder to recognise it
$masked = implode(' ', array_map(fn($w) => mb_substr($w, 0, 1) . str_repeat('*', max(mb_strlen($w) - 1, 0)), preg_split('/\s+/', $p['client_name'])));
?>
<section class="card narrow">
  <h1><?= $p['voided_at'] ? 'This receipt has been VOIDED' : 'Valid receipt' ?></h1>
  <p class="notice <?= $p['voided_at'] ? 'error' : 'ok' ?>"><?= e($p['receipt_no']) ?></p>
  <p>Amount: <strong><?= e(money((int) $p['amount_cents'])) ?></strong><br>
     Date paid: <?= e($p['paid_on']) ?><br>
     Client: <?= e($masked) ?><br>
     Unit: <?= e($p['unit_label']) ?></p>
</section>
