<h1>Houses and units</h1>
<div class="scroll"><table>
  <tr><th>Code</th><th>Description</th><th>Buyer</th></tr>
  <?php foreach ($units as $u): ?>
  <tr><td><?= e($u['code']) ?></td><td><?= e($u['description']) ?></td><td><?= e($u['buyer'] ?? 'Available') ?></td></tr>
  <?php endforeach ?>
</table></div>
<section class="card">
  <h2>Add unit</h2>
  <form method="post" class="grid">
    <?= csrf_field() ?>
    <label>Code <input name="code" required maxlength="40" placeholder="VILLA-01"></label>
    <label>Description <input name="description" maxlength="120" placeholder="3 bedroom villa"></label>
    <button>Add unit</button>
  </form>
</section>
