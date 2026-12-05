<h1>Clients</h1>
<form method="get" class="inline">
  <input name="q" placeholder="Search name or phone" value="<?= e($search) ?>">
  <button>Search</button>
</form>
<div class="scroll"><table>
  <tr><th>Name</th><th>Phone</th><th>Email</th></tr>
  <?php foreach ($clients as $c): ?>
  <tr><td><a href="/clients/<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?></a></td><td><?= e($c['phone']) ?></td><td><?= e($c['email']) ?></td></tr>
  <?php endforeach ?>
  <?php if (!$clients): ?><tr><td colspan="3">No clients found.</td></tr><?php endif ?>
</table></div>
<section class="card">
  <h2>Add client</h2>
  <form method="post" class="grid"><?= csrf_field() ?><?php $c = []; require __DIR__ . '/client_fields.php'; ?><button>Add client</button></form>
</section>
