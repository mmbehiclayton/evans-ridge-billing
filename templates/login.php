<?php $lp = logo_path(); ?>
<section class="panel narrow">
  <div class="login-brand">
    <?php if ($lp !== ''): ?>
    <img src="/assets/<?= e(basename($lp)) ?>" alt="<?= e(config()['company']['name']) ?>">
    <?php else: ?>
    <span class="brand">Evans <b>Ridge</b><small>Real Estate</small></span>
    <?php endif ?>
  </div>
  <h1>Sign in</h1>
  <p class="muted">Receipts and installment records</p>
  <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" required autofocus autocomplete="username"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="wide">Sign in</button>
  </form>
</section>
