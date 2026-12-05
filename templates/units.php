<?php
$tagLabels = ['' => 'Available', 'not_available' => 'Not available', 'show' => 'Show House', 'club' => 'Club House'];
if ($forClient) $crumbs = [['Back to client', "/clients/$forClient"]];
$open = !$units || $forClient || old('code') !== '';
?>
<div class="head"><h1>Houses and units</h1></div>
<details class="panel" <?= $open ? 'open' : '' ?>>
  <summary>Add a unit</summary>
  <form method="post" action="/units" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="client_id" value="<?= (int) $forClient ?>">
    <label>Unit code <input name="code" required maxlength="40" placeholder="VILLA-01" value="<?= e(old('code')) ?>"></label>
    <label>Description <input name="description" maxlength="120" placeholder="4-Bedroom Villa" value="<?= e(old('description')) ?>"></label>
    <label>List price in KES <span class="muted">(optional)</span> <input name="list_price" inputmode="decimal" data-money value="<?= e(old('code') !== '' ? old('list_price') : '') ?>"></label>
    <div class="actions"><button>Add unit</button></div>
  </form>
</details>
<?php if (!$units): ?>
<p class="empty">No units yet.</p>
<?php else: ?>
<table class="stack">
  <thead><tr><th>Unit</th><th>Description</th><th>Status / Label</th><th>List price (KES)</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($units as $u):
    $unitTag = $u['tag'] ?? '';
    $canDelete = (int) ($u['sale_count'] ?? 0) === 0;
    if ($u['buyer']) {
        $statusHtml = '<span class="tag">Sold to ' . e($u['buyer']) . '</span>';
    } elseif ($unitTag === 'not_available') {
        $statusHtml = '<span class="tag warn">Not available</span>';
    } elseif ($unitTag === 'show') {
        $statusHtml = '<span class="tag muted">Show House</span>';
    } elseif ($unitTag === 'club') {
        $statusHtml = '<span class="tag muted">Club House</span>';
    } else {
        $statusHtml = '<span class="tag good">Available</span>';
    }
  ?>
  <tr>
    <td class="lead"><strong><?= e($u['code']) ?></strong></td>
    <td data-label="Description"><?= e($u['description']) ?></td>
    <td data-label="Status / Label">
      <?= $statusHtml ?>
      <?php if (!$u['buyer']): ?>
      <form method="post" action="/units/<?= (int) $u['id'] ?>/tag" class="inline-tag">
        <?= csrf_field() ?>
        <select name="tag" aria-label="Label for <?= e($u['code']) ?>" onchange="this.form.submit()">
          <?php foreach ($tagLabels as $val => $lbl): ?>
          <option value="<?= e($val) ?>"<?= $unitTag === $val ? ' selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach ?>
        </select>
      </form>
      <?php endif ?>
    </td>
    <td data-label="List price (KES)">
      <form method="post" action="/units/<?= (int) $u['id'] ?>/price" class="price">
        <?= csrf_field() ?>
        <input name="list_price" inputmode="decimal" data-money aria-label="List price for <?= e($u['code']) ?>" value="<?= e(plain_amount((int) $u['list_price_cents'])) ?>">
        <button class="ghost small">Save</button>
      </form>
    </td>
    <td class="actions-cell noprint">
      <a class="button ghost small" href="/units/<?= (int) $u['id'] ?>/edit">Edit</a>
      <?php if ($canDelete): ?>
      <form method="post" action="/units/<?= (int) $u['id'] ?>/delete"
            data-confirm="Delete <?= e($u['code']) ?>? This cannot be undone.">
        <?= csrf_field() ?>
        <button class="small danger">Delete</button>
      </form>
      <?php endif ?>
    </td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
