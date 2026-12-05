<div class="head"><h1>Account</h1></div>
<p class="muted">Signed in as <?= e($_SESSION['user']['email']) ?></p>

<section class="panel">
  <h2>Change password</h2>
  <form method="post" action="/account/password" class="form">
    <?= csrf_field() ?>
    <input type="email" value="<?= e($_SESSION['user']['email']) ?>" autocomplete="username" hidden readonly>
    <label>Current password <input type="password" name="current_password" required autocomplete="current-password"></label>
    <label>New password <span class="muted">(at least 10 characters)</span> <input type="password" name="new_password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
    <label>Repeat the new password <input type="password" name="confirm_password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
    <div class="actions"><button>Change password</button></div>
  </form>
</section>

<section class="panel">
  <h2>Download a backup</h2>
  <p>Saves a copy of all clients, sales and receipts to this device. Do this at least once a week.</p>
  <p class="muted">The file contains personal and payment details. Keep it somewhere private and do not send it by chat or email.</p>
  <form method="post" action="/account/backup" class="form">
    <?= csrf_field() ?>
    <label>Current password <input type="password" name="current_password" required autocomplete="current-password"></label>
    <div class="actions"><button class="gold">Download backup</button></div>
  </form>
</section>
