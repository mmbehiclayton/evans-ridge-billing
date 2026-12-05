<div class="head"><h1>Clients</h1><a class="button gold" href="/clients/new">Add client</a></div>
<form method="get" class="toolbar" role="search">
  <input type="search" name="q" aria-label="Search clients" placeholder="Name or phone" value="<?= e($search) ?>">
  <button>Search</button>
  <?php if ($search !== ''): ?><a href="/clients">Clear</a><?php endif ?>
</form>
<?php if (!$clients): ?>
<p class="empty"><?= $search !== '' ? 'No client matches that search.' : 'No clients yet.' ?> <a href="/clients/new">Add a client</a></p>
<?php else: ?>
<table class="stack">
  <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th class="num">Balance</th></tr></thead>
  <tbody>
  <?php foreach ($clients as $c): ?>
  <tr>
    <td class="lead"><a href="/clients/<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?></a></td>
    <td data-label="Phone"><?= e($c['phone']) ?></td>
    <td data-label="Email"><?= e($c['email']) ?></td>
    <td data-label="Balance" class="num"><?= $c['sales'] ? ($c['balance'] > 0 ? e(money((int) $c['balance'])) : '<span class="tag good">Fully paid</span>') : '<span class="muted">No house yet</span>' ?></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
