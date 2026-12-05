<?php
$signedIn = !empty($_SESSION['user']) && empty($public);
$here = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$section = str_starts_with($here, '/sales') ? '/payments/new' : '/' . (explode('/', trim($here, '/'))[0] ?? '');
if ($section === '/payments') $section = '/payments/new';
$nav = [
    '/'             => ['Dashboard',      'home'],
    '/payments/new' => ['Record payment', 'pay'],
    '/receipts'     => ['Receipts',       'receipt'],
    '/clients'      => ['Clients',        'clients'],
    '/balances'     => ['Balances',       'balances'],
    '/units'        => ['Units',          'units'],
    '/occupancy'    => ['Occupancy',      'occupancy'],
    '/audit'        => ['Audit',          'audit'],
];
$lp = logo_path();
$brand = $lp !== ''
    ? '<img src="/assets/' . e(basename($lp)) . '" alt="' . e(config()['company']['name']) . '">'
    : '<span>Evans <b>Ridge</b></span><small>Real Estate</small>';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="<?= e(brand('primary', '#061539')) ?>">
  <title><?= e($title ?? 'Receipts') ?> | <?= e(config()['company']['name']) ?></title>
  <link rel="stylesheet" href="<?= asset('app.css') ?>">
  <link rel="stylesheet" href="<?= asset('receipt.css') ?>">
  <style>:root { --brand: <?= e(brand('primary', '#061539')) ?>; --accent: <?= e(brand('accent', '#cf9724')) ?>; }</style>
  <script src="<?= asset('app.js') ?>" defer></script>
</head>
<body class="<?= $signedIn ? 'app' : 'bare' ?>">
<a class="skip" href="#main">Skip to content</a>

<?php if ($signedIn): ?>
<!-- Mobile-only top bar -->
<div class="topbar" aria-hidden="true">
  <a class="brand" href="/" tabindex="-1"><?= $brand ?></a>
  <button class="nav-toggle" id="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="sidebar">
    <span></span><span></span><span></span>
  </button>
</div>
<!-- Overlay backdrop (mobile) -->
<div class="nav-overlay" id="nav-overlay" aria-hidden="true"></div>
<?php endif ?>

<header class="side" id="sidebar">
  <?php if ($signedIn): ?><a class="brand" href="/"><?= $brand ?></a><?php else: ?><span class="brand"><?= $brand ?></span><?php endif ?>
  <?php if ($signedIn): ?>
  <nav aria-label="Main">
    <?php foreach ($nav as $url => [$label, $ic]): ?>
    <a href="<?= $url ?>" <?= $section === $url ? 'aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
    <?php endforeach ?>
  </nav>
  <div class="signout">
    <a href="/account" <?= $section === '/account' ? 'aria-current="page"' : '' ?>>Account</a>
    <form method="post" action="/logout"><?= csrf_field() ?><button class="link">Sign out</button></form>
  </div>
  <?php endif ?>
</header>

<main id="main">
  <?php if (!empty($crumbs)): ?>
  <nav class="crumbs noprint" aria-label="Breadcrumb">
    <?php foreach ($crumbs as [$label, $url]): ?><a href="<?= e($url) ?>"><?= e($label) ?></a><?php endforeach ?>
  </nav>
  <?php endif ?>
  <?php if (!empty($_SESSION['flash']) && empty($public)): [$msg, $type] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <p class="notice <?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></p>
  <?php endif ?>
  <?= $content ?>
</main>
</body>
</html>
