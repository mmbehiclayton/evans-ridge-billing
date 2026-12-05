<section class="card narrow">
  <h1>Sign in</h1>
  <?php if ($error): ?><p class="notice error"><?= e($error) ?></p><?php endif ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" required autofocus></label>
    <label>Password <input type="password" name="password" required></label>
    <button>Sign in</button>
  </form>
</section>
