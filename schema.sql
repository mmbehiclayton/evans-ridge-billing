CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  password_hash TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
  ip TEXT NOT NULL,
  at INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS clients (
  id INTEGER PRIMARY KEY,
  full_name TEXT NOT NULL,
  phone TEXT NOT NULL,
  email TEXT,
  id_or_pin TEXT,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS units (
  id INTEGER PRIMARY KEY,
  code TEXT NOT NULL UNIQUE COLLATE NOCASE,
  description TEXT,
  list_price_cents INTEGER CHECK (list_price_cents > 0),
  tag TEXT CHECK (tag IN ('not_available','show','club'))
);

CREATE TABLE IF NOT EXISTS sales (
  id INTEGER PRIMARY KEY,
  client_id INTEGER NOT NULL REFERENCES clients(id),
  unit_id INTEGER NOT NULL REFERENCES units(id),
  agreed_price_cents INTEGER NOT NULL CHECK (agreed_price_cents > 0),
  agreement_date TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','cancelled'))
);
-- A house can only be on one active sale at a time
CREATE UNIQUE INDEX IF NOT EXISTS uq_active_unit ON sales(unit_id) WHERE status = 'active';

-- One payment = one receipt. Client and unit details are copied in so that a
-- reprint matches what was originally issued.
CREATE TABLE IF NOT EXISTS payments (
  id INTEGER PRIMARY KEY,
  receipt_no TEXT NOT NULL UNIQUE,
  sale_id INTEGER NOT NULL REFERENCES sales(id),
  amount_cents INTEGER NOT NULL CHECK (amount_cents > 0),
  method TEXT NOT NULL CHECK (method IN ('mpesa','bank','cheque','cash')),
  reference TEXT,
  paid_on TEXT NOT NULL,
  client_name TEXT NOT NULL,
  unit_label TEXT NOT NULL,
  agreed_price_cents INTEGER NOT NULL,
  paid_to_date_cents INTEGER NOT NULL,
  balance_after_cents INTEGER NOT NULL CHECK (balance_after_cents >= 0),
  verify_token TEXT NOT NULL UNIQUE,
  etims_no TEXT,
  issued_by TEXT NOT NULL,
  issued_at TEXT NOT NULL,
  voided_at TEXT,
  void_reason TEXT
);
CREATE UNIQUE INDEX IF NOT EXISTS uq_payment_ref ON payments(method, reference)
  WHERE voided_at IS NULL AND reference IS NOT NULL;

CREATE TRIGGER IF NOT EXISTS payments_no_delete BEFORE DELETE ON payments
WHEN OLD.voided_at IS NULL
BEGIN SELECT RAISE(ABORT, 'Receipts cannot be deleted'); END;

CREATE TRIGGER IF NOT EXISTS payments_no_edit BEFORE UPDATE OF
  receipt_no, sale_id, amount_cents, method, reference, paid_on, client_name,
  unit_label, agreed_price_cents, paid_to_date_cents, balance_after_cents,
  verify_token, issued_by, issued_at ON payments
BEGIN SELECT RAISE(ABORT, 'Receipts cannot be edited'); END;

CREATE TRIGGER IF NOT EXISTS payments_no_unvoid BEFORE UPDATE OF voided_at, void_reason ON payments
WHEN OLD.voided_at IS NOT NULL
BEGIN SELECT RAISE(ABORT, 'A voided receipt cannot be changed'); END;

CREATE TABLE IF NOT EXISTS receipt_counter (
  year INTEGER PRIMARY KEY,
  last_no INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS audit_log (
  id INTEGER PRIMARY KEY,
  actor TEXT,
  ip TEXT,
  action TEXT NOT NULL,
  details TEXT,
  at TEXT NOT NULL
);
