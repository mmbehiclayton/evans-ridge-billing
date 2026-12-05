<div class="inline noprint">
  <button type="button" data-print>Print</button>
  <a class="button" href="/receipts/<?= (int) $p['id'] ?>/pdf">Download PDF</a>
  <?php if (!$p['voided_at'] && $p['client_email']): ?>
    <form method="post" action="/receipts/<?= (int) $p['id'] ?>/email"><?= csrf_field() ?><button>Email to client</button></form>
  <?php endif ?>
  <a href="/clients/<?= (int) $p['client_id'] ?>">Client statement</a>
</div>
<?php if ($p['voided_at']): ?><p class="notice error noprint">Voided on <?= e($p['voided_at']) ?>: <?= e($p['void_reason']) ?></p><?php endif ?>

<?= receipt_html($p) ?>

<section class="card noprint">
  <form method="post" action="/receipts/<?= (int) $p['id'] ?>/etims" class="inline">
    <?= csrf_field() ?>
    <label>eTIMS invoice number (optional) <input name="etims_no" maxlength="60" value="<?= e($p['etims_no']) ?>"></label>
    <button>Save</button>
  </form>
</section>
<?php if (!$p['voided_at']): ?>
<details class="card noprint">
  <summary>Void this receipt</summary>
  <p>This cannot be undone. Later receipts keep the balance printed when they were issued; the client statement shows the corrected balance.</p>
  <form method="post" action="/receipts/<?= (int) $p['id'] ?>/void">
    <?= csrf_field() ?>
    <label>Reason <input name="reason" required minlength="5" maxlength="200"></label>
    <button class="danger">Void receipt</button>
  </form>
</details>
<?php endif ?>
<script src="/assets/app.js"></script>
