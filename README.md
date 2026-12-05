# evans-ridge-billing

Installment payment receipts for Evans Ridge. Plain PHP 8.2+ and SQLite, built for cPanel.

## Features
- Single admin login, password change and backup download
- Clients, houses/units and sales at a purchase price
- Payments with preview, sequential receipt numbers and balances
- Receipt print, PDF and email; QR code verification
- Void with reason (receipts are never edited or deleted)
- Responsive layout (sidebar on desktop, bottom tabs on phones), receipt search and WhatsApp sharing
- Client statement, daily and monthly totals, audit log
- Optional list price per unit, payment progress bars and an outstanding balances page
- Evans Ridge brand colours (override with `primary` and `accent` in `config.php`)
- Logo shown automatically when saved as `public/assets/logo.png`

## Run locally
    composer install
    cp config.example.php config.php   # set base_url to http://localhost:8000, force_https to false
    php bin/setup.php
    php -S localhost:8000 -t public public/index.php

## Test
    php tests/run.php

## Deploy
See [DEPLOY.md](DEPLOY.md).

## Notes
- The receipt is not a KRA eTIMS tax invoice. Confirm the eTIMS requirement with the accountant.
- A receipt shows figures as at issue. After voiding an earlier payment, the client statement
  shows the corrected balance.

## Not in version 1
Payment schedules, penalties, extra staff roles, 2FA, client portal, data import,
M-Pesa auto-capture, eTIMS integration.
