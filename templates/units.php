<?php if ($forClient) $crumbs = [['Back to client', "/clients/$forClient"]]; $open = !$units || $forClient || old('code') !== ''; ?>
<div class="head"><h1>Houses and units</h1></div>
<details class="panel" <?= $open ? 'open' : '' ?>>
  <summary>Add a unit</summary>
  <form method="post" action="/units" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="client_id" value="<?= (int) $forClient ?>">
    <label>Unit code <input name="code" required maxlength="40" placeholder="VILLA-01" value="<?= e(old('code')) ?>"></label>
    <label>Description <input name="description" maxlength="120" placeholder="3 bedroom villa" value="<?= e(old('description')) ?>"></label>
    <label>List price in KES <span class="muted">(optional)</span> <input name="list_price" inputmode="decimal" data-money value="<?= e(old('code') !== '' ? old('list_price') : '') ?>"></label>
    <div class="actions"><button>Add unit</button></div>
  </form>
</details>
<?php if (!$units): ?>
<p class="empty">No units yet.</p>
<?php else: ?>
<table class="stack">
  <thead><tr><th>Unit</th><th>Description</th><th>Status</th><th>List price (KES)</th></tr></thead>
  <tbody>
  <?php foreach ($units as $u): ?>
  <tr>
    <td class="lead"><strong><?= e($u['code']) ?></strong></td>
    <td data-label="Description"><?= e($u['description']) ?></td>
    <td data-label="Status"><?= $u['buyer'] ? '<span class="tag">Sold to ' . e($u['buyer']) . '</span>' : '<span class="tag good">Available</span>' ?></td>
    <td data-label="List price (KES)">
      <form method="post" action="/units/<?= (int) $u['id'] ?>/price" class="price">
        <?= csrf_field() ?>
        <input name="list_price" inputmode="decimal" data-money aria-label="List price for <?= e($u['code']) ?>" value="<?= e(plain_amount((int) $u['list_price_cents'])) ?>">
        <button class="ghost">Save</button>
      </form>
    </td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
