<?php
declare(strict_types=1);

final class Receipts
{
    /** Total of non-voided payments on a sale. */
    public static function paid(int $saleId): int
    {
        return (int) q('SELECT COALESCE(SUM(amount_cents),0) FROM payments WHERE sale_id = ? AND voided_at IS NULL', [$saleId])->fetchColumn();
    }

    public static function sale(int $saleId): ?array
    {
        return row('SELECT s.*, c.full_name, c.email, c.phone, u.code, u.description
                    FROM sales s JOIN clients c ON c.id = s.client_id JOIN units u ON u.id = s.unit_id
                    WHERE s.id = ?', [$saleId]);
    }

    /** Validate input without writing anything. Used for preview and again inside issue(). */
    public static function check(int $saleId, string $amount, string $method, string $reference, string $paidOn): array
    {
        $sale = self::sale($saleId) ?? throw new UserError('Sale not found.');
        if ($sale['status'] !== 'active') {
            throw new UserError('This sale is cancelled.');
        }
        $cents = parse_money($amount);
        if (!isset(METHODS[$method])) {
            throw new UserError('Choose a payment method.');
        }
        $reference = strtoupper(trim($reference));
        if ($reference === '' && $method !== 'cash') {
            throw new UserError('Enter the transaction or cheque reference.');
        }
        $paidOn = valid_date($paidOn);
        $paid = self::paid($saleId);
        $balance = (int) $sale['agreed_price_cents'] - $paid;
        if ($cents > $balance) {
            throw new UserError('This is more than the outstanding balance of ' . money($balance) . '.');
        }
        if ($reference !== '') {
            $dup = row('SELECT receipt_no FROM payments WHERE method = ? AND reference = ? AND voided_at IS NULL', [$method, $reference]);
            if ($dup) {
                throw new UserError("Reference $reference is already on receipt {$dup['receipt_no']}.");
            }
        }
        return [
            'sale' => $sale, 'amount' => $cents, 'method' => $method,
            'reference' => $reference === '' ? null : $reference, 'paid_on' => $paidOn,
            'paid_to_date' => $paid + $cents, 'balance_after' => $balance - $cents,
        ];
    }

    /** Create a receipt atomically and return its id. */
    public static function issue(int $saleId, string $amount, string $method, string $reference, string $paidOn, string $issuedBy): int
    {
        $db = db();
        // IMMEDIATE takes the write lock first, so numbering and balance cannot race.
        $db->exec('BEGIN IMMEDIATE');
        try {
            $p = self::check($saleId, $amount, $method, $reference, $paidOn);
            $year = (int) date('Y');
            q('INSERT INTO receipt_counter (year, last_no) VALUES (?, 1)
               ON CONFLICT(year) DO UPDATE SET last_no = last_no + 1', [$year]);
            $no = (int) q('SELECT last_no FROM receipt_counter WHERE year = ?', [$year])->fetchColumn();
            $receiptNo = sprintf('ER-%d-%06d', $year, $no);
            $unit = $p['sale']['code'] . ($p['sale']['description'] ? ' - ' . $p['sale']['description'] : '');

            q('INSERT INTO payments (receipt_no, sale_id, amount_cents, method, reference, paid_on, client_name, unit_label,
                 agreed_price_cents, paid_to_date_cents, balance_after_cents, verify_token, issued_by, issued_at)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $receiptNo, $saleId, $p['amount'], $p['method'], $p['reference'], $p['paid_on'],
                $p['sale']['full_name'], $unit, $p['sale']['agreed_price_cents'], $p['paid_to_date'],
                $p['balance_after'], bin2hex(random_bytes(16)), $issuedBy, date('Y-m-d H:i:s'),
            ]);
            $id = (int) $db->lastInsertId();
            audit('receipt.issued', "$receiptNo " . money($p['amount']));
            $db->exec('COMMIT');
            return $id;
        } catch (Throwable $ex) {
            $db->exec('ROLLBACK');
            throw $ex;
        }
    }

    public static function void(int $id, string $reason): void
    {
        if (mb_strlen(trim($reason)) < 5) {
            throw new UserError('Give a reason for voiding (at least 5 characters).');
        }
        $done = q('UPDATE payments SET voided_at = ?, void_reason = ? WHERE id = ? AND voided_at IS NULL',
            [date('Y-m-d H:i:s'), trim($reason), $id])->rowCount();
        if (!$done) {
            throw new UserError('This receipt is already voided or does not exist.');
        }
        audit('receipt.voided', "payment $id: " . trim($reason));
    }
}
