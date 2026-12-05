<?php
$back = $client ? '/clients/' . (int) $client['id'] : '/clients';
$crumbs = [['Clients', '/clients']];
if ($client) $crumbs[] = [$client['full_name'], $back];
?>
<h1><?= $client ? 'Edit client' : 'Add client' ?></h1>
<form method="post" action="<?= $client ? $back : '/clients' ?>" class="panel form">
  <?= csrf_field() ?>
  <label>Full name <input name="full_name" required maxlength="120" autocomplete="off" autofocus value="<?= e(old('full_name', $client['full_name'] ?? '')) ?>"></label>
  <label>Phone <input type="tel" name="phone" required maxlength="30" placeholder="07XX XXX XXX" value="<?= e(old('phone', $client['phone'] ?? '')) ?>"></label>
  <label>Email <span class="muted">(optional, needed to email receipts)</span> <input type="email" name="email" maxlength="120" value="<?= e(old('email', $client['email'] ?? '')) ?>"></label>
  <label>ID number or KRA PIN <span class="muted">(optional)</span> <input name="id_or_pin" maxlength="30" value="<?= e(old('id_or_pin', $client['id_or_pin'] ?? '')) ?>"></label>
  <div class="actions"><button><?= $client ? 'Save changes' : 'Add client' ?></button><a href="<?= $back ?>">Cancel</a></div>
</form>
