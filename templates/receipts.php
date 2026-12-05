<?php
$exportQs = http_build_query(array_filter(['q' => $search, 'status' => $status, 'month' => $month]));
?>
<div class="head">
  <h1>Receipts</h1>
  <?php if ($list): ?><a class="button ghost small noprint" href="/receipts/export<?= $exportQs ? '?' . $exportQs : '' ?>">Download CSV</a><?php endif ?>
</div>
<form method="get" class="toolbar" role="search">
  <input type="search" name="q" aria-label="Search receipts" placeholder="Receipt number, client, reference or unit" value="<?= e($search) ?>">
  <select name="status" aria-label="Status">
    <option value="">All statuses</option>
    <option value="valid" <?= $status === 'valid' ? 'selected' : '' ?>>Valid</option>
    <option value="void" <?= $status === 'void' ? 'selected' : '' ?>>Void</option>
  </select>
  <input type="month" name="month" aria-label="Month" value="<?= e($month) ?>" style="width:auto;min-width:160px">
  <button>Search</button>
  <?php if ($search !== '' || $status !== '' || $month !== ''): ?><a href="/receipts">Clear</a><?php endif ?>
</form>
<?php $empty = ($search !== '' || $status !== '' || $month !== '') ? 'No receipts match that search.' : 'No receipts yet. They appear here after the first payment.'; require __DIR__ . '/payments_table.php'; ?>
