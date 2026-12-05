<?php
$public = true;
// Show only enough of the name for the holder to recognise it
$masked = implode(' ', array_map(fn($w) => mb_substr($w, 0, 1) . str_repeat('*', max(mb_strlen($w) - 1, 0)), preg_split('/\s+/', $p['client_name'])));
?>
<section class="panel narrow">
  <h1><?= $p['voided_at'] ? 'This receipt has been VOIDED' : 'Valid receipt' ?></h1>
  <p class="notice <?= $p['voided_at'] ? 'error' : 'ok' ?>"><?= e($p['receipt_no']) ?></p>
  <dl class="review">
    <dt>Amount</dt><dd><?= e(money((int) $p['amount_cents'])) ?></dd>
    <dt>Date paid</dt><dd><?= e(nice_date($p['paid_on'])) ?></dd>
    <dt>Client</dt><dd><?= e($masked) ?></dd>
    <dt>Unit</dt><dd><?= e($p['unit_label']) ?></dd>
  </dl>
</section>
