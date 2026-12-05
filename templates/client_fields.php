<label>Full name <input name="full_name" required maxlength="120" value="<?= e($c['full_name'] ?? '') ?>"></label>
<label>Phone <input name="phone" required maxlength="30" value="<?= e($c['phone'] ?? '') ?>"></label>
<label>Email <input type="email" name="email" maxlength="120" value="<?= e($c['email'] ?? '') ?>"></label>
<label>ID number or KRA PIN <input name="id_or_pin" maxlength="30" value="<?= e($c['id_or_pin'] ?? '') ?>"></label>
