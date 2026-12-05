<?php $crumbs = [['Units', '/units']]; ?>
<h1>Edit unit</h1>
<form method="post" action="/units/<?= (int) $unit['id'] ?>/edit" class="panel form">
  <?= csrf_field() ?>
  <label>Unit code <input name="code" required maxlength="40" value="<?= e(old('code', $unit['code'])) ?>"></label>
  <label>Description <input name="description" maxlength="120" placeholder="4-Bedroom Villa" value="<?= e(old('description', $unit['description'] ?? '')) ?>"></label>
  <label>List price in KES <span class="muted">(optional)</span>
    <input name="list_price" inputmode="decimal" data-money value="<?= e(old('list_price', plain_amount((int) $unit['list_price_cents']))) ?>">
  </label>
  <div class="actions">
    <button>Save changes</button>
    <a href="/units">Cancel</a>
  </div>
</form>
