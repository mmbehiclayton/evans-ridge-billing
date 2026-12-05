<div class="head"><h1>Receipts</h1></div>
<form method="get" class="toolbar" role="search">
  <input type="search" name="q" aria-label="Search receipts" placeholder="Receipt number, client, reference or unit" value="<?= e($search) ?>">
  <select name="status" aria-label="Status">
    <option value="">All</option>
    <option value="valid" <?= $status === 'valid' ? 'selected' : '' ?>>Valid</option>
    <option value="void" <?= $status === 'void' ? 'selected' : '' ?>>Void</option>
  </select>
  <button>Search</button>
  <?php if ($search !== '' || $status !== ''): ?><a href="/receipts">Clear</a><?php endif ?>
</form>
<?php $empty = ($search !== '' || $status !== '') ? 'No receipts match that search.' : 'No receipts yet. They appear here after the first payment.'; require __DIR__ . '/payments_table.php'; ?>
