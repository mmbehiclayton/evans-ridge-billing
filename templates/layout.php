<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Receipts') ?> | <?= e(config()['company']['name']) ?></title>
  <link rel="stylesheet" href="/assets/app.css">
  <link rel="stylesheet" href="/assets/receipt.css">
</head>
<body>
<header>
  <strong><?= e(config()['company']['name']) ?></strong>
  <?php if (!empty($_SESSION['user'])): ?>
  <nav>
    <a href="/">Dashboard</a>
    <a href="/clients">Clients</a>
    <a href="/units">Units</a>
    <form method="post" action="/logout"><?= csrf_field() ?><button class="link">Sign out</button></form>
  </nav>
  <?php endif ?>
</header>
<main>
  <?php if (!empty($_SESSION['flash'])): [$msg, $type] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <p class="notice <?= e($type) ?>"><?= e($msg) ?></p>
  <?php endif ?>
  <?= $content ?>
</main>
</body>
</html>
