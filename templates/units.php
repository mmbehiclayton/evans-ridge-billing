<h1>Houses and units</h1>
<div class="scroll"><table>
  <tr><th>Code</th><th>Description</th><th>List price (KES)</th><th>Buyer</th></tr>
  <?php foreach ($units as $u): ?>
  <tr>
    <td><?= e($u['code']) ?></td>
    <td><?= e($u['description']) ?></td>
    <td>
      <form method="post" action="/units/<?= (int) $u['id'] ?>/price" class="inline">
        <?= csrf_field() ?>
        <input name="list_price" inputmode="decimal" aria-label="List price for <?= e($u['code']) ?>" value="<?= e(plain_amount((int) $u['list_price_cents'])) ?>">
        <button>Save</button>
      </form>
    </td>
    <td><?= e($u['buyer'] ?? 'Available') ?></td>
  </tr>
  <?php endforeach ?>
  <?php if (!$units): ?><tr><td colspan="4">No units yet.</td></tr><?php endif ?>
</table></div>
<section class="card">
  <h2>Add unit</h2>
  <form method="post" class="grid">
    <?= csrf_field() ?>
    <label>Code <input name="code" required maxlength="40" placeholder="VILLA-01"></label>
    <label>Description <input name="description" maxlength="120" placeholder="3 bedroom villa"></label>
    <label>List price (KES, optional) <input name="list_price" inputmode="decimal"></label>
    <button>Add unit</button>
  </form>
</section>
