<div class="scroll"><table>
  <tr><th>Receipt</th><th>Paid on</th><th>Client</th><th>Method</th><th class="num">Amount</th><th>Status</th></tr>
  <?php foreach ($list as $p): ?>
  <tr class="<?= $p['voided_at'] ? 'void' : '' ?>">
    <td><a href="/receipts/<?= (int) $p['id'] ?>"><?= e($p['receipt_no']) ?></a></td>
    <td class="num"><?= e($p['paid_on']) ?></td>
    <td><?= e($p['client_name']) ?></td>
    <td><?= e(METHODS[$p['method']]) ?> <?= e($p['reference']) ?></td>
    <td class="num"><?= e(money((int) $p['amount_cents'])) ?></td>
    <td><?= $p['voided_at'] ? 'Void' : 'Valid' ?></td>
  </tr>
  <?php endforeach ?>
  <?php if (!$list): ?><tr><td colspan="6">No payments yet.</td></tr><?php endif ?>
</table></div>
