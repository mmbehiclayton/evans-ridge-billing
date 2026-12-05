<div class="head"><h1>Record a payment</h1></div>
<form method="get" class="searchbar" role="search">
  <input type="search" name="q" aria-label="Search clients" placeholder="Search by client name, phone or unit…" value="<?= e($search) ?>" autofocus>
  <button class="gold">Search</button>
  <?php if ($search !== ''): ?><a href="/payments/new" class="button ghost">Clear</a><?php endif ?>
</form>
<?php if (!$list): ?>
  <p class="empty"><?= $search !== '' ? 'Nobody with a balance matches that search.' : 'No one owes anything yet. Add a client and the house they are buying first.' ?>
    <a href="/clients">Go to clients</a></p>
<?php else: ?>
<ul class="picker">
  <?php foreach ($list as $s): ?>
  <li><a href="/sales/<?= (int) $s['id'] ?>/pay">
    <span><strong><?= e($s['full_name']) ?></strong><small><?= e($s['code'] . ' ' . $s['description']) ?>, <?= e($s['phone']) ?></small></span>
    <span class="num"><strong><?= e(money((int) $s['agreed_price_cents'] - (int) $s['paid'])) ?></strong><small>left to pay</small></span>
  </a></li>
  <?php endforeach ?>
</ul>
<?php endif ?>
