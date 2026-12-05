<?php
$crumbs = [['Receipts', '/receipts'], [$p['client_name'], '/clients/' . (int) $p['client_id']]];
$wa = wa_number((string) $p['client_phone']);
$text = "Dear {$p['client_name']}, we have received " . money((int) $p['amount_cents']) . ". Receipt {$p['receipt_no']}. Balance "
      . money((int) $p['balance_after_cents']) . '. Verify: ' . verify_url($p);
?>
<div class="head">
  <h1><?= e($p['receipt_no']) ?></h1>
  <span class="tag <?= $p['voided_at'] ? 'bad' : 'good' ?>"><?= $p['voided_at'] ? 'Void' : 'Valid' ?></span>
</div>
<?php if ($p['voided_at']): ?><p class="notice error">Voided on <?= e(nice_date($p['voided_at'])) ?>: <?= e($p['void_reason']) ?></p><?php endif ?>
<div class="split">
  <aside class="noprint">
    <section class="panel stackbtns">
      <h2>Share with the client</h2>
      <a class="button gold" href="/receipts/<?= (int) $p['id'] ?>/pdf">Download PDF</a>
      <?php if (!$p['voided_at']): ?>
        <?php if ($p['client_email']): ?>
        <form method="post" action="/receipts/<?= (int) $p['id'] ?>/email" data-once><?= csrf_field() ?><button>Email to client</button></form>
        <?php else: ?><p class="muted">To email it, <a href="/clients/<?= (int) $p['client_id'] ?>/edit">add the client's email</a>.</p><?php endif ?>
        <?php if ($wa): ?><a class="button ghost" target="_blank" rel="noopener noreferrer" href="https://wa.me/<?= e($wa) ?>?text=<?= e(rawurlencode($text)) ?>">Send details on WhatsApp</a><?php endif ?>
      <?php endif ?>
      <button type="button" class="ghost" data-print>Print</button>
      <a href="<?= e(verify_url($p)) ?>" target="_blank" rel="noopener noreferrer">Open verification page</a>
    </section>
    <section class="panel stackbtns">
      <h2>Next</h2>
      <a href="/payments/new">Record another payment</a>
      <a href="/clients/<?= (int) $p['client_id'] ?>">View client statement</a>
    </section>
    <details class="panel">
      <summary>eTIMS invoice number</summary>
      <form method="post" action="/receipts/<?= (int) $p['id'] ?>/etims">
        <?= csrf_field() ?>
        <label>Number from KRA eTIMS <input name="etims_no" maxlength="60" value="<?= e($p['etims_no']) ?>"></label>
        <button class="ghost">Save</button>
      </form>
    </details>
    <?php if (!$p['voided_at']): ?>
    <details class="panel" <?= old('reason') !== '' ? 'open' : '' ?>>
      <summary class="danger">Void this receipt</summary>
      <p class="muted">This cannot be undone. Later receipts keep the balance printed on them. The client statement shows the corrected balance.</p>
      <form method="post" action="/receipts/<?= (int) $p['id'] ?>/void" data-confirm="Void <?= e($p['receipt_no']) ?>? This cannot be undone.">
        <?= csrf_field() ?>
        <label>Reason <input name="reason" required minlength="5" maxlength="200" value="<?= e(old('reason')) ?>"></label>
        <button class="danger">Void receipt</button>
      </form>
    </details>
    <?php endif ?>
  </aside>
  <div class="paper"><?= receipt_html($p) ?></div>
</div>
