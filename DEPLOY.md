# Deploying to cPanel

## 1. Subdomain
Domains (or Subdomains): create `receipts.evans-ridge.com` with document root
`receipts-app/public`. The rest of `receipts-app` must stay outside `public_html`.
If DNS is managed outside cPanel, add an A record for `receipts`.

## 2. PHP
In MultiPHP Manager / Select PHP Version choose 8.2 or newer and enable
`pdo_sqlite`, `sqlite3`, `mbstring`, `dom`, `gd`.

## 3. Upload
Put the project in `/home/<user>/receipts-app` (Git Version Control or zip upload).
Install libraries with `composer install --no-dev` in cPanel Terminal. Without
Terminal, run that on your computer and upload the `vendor` folder too.

## 4. Configure
Copy `config.example.php` to `config.php`. Set company details and SMTP
(create the mailbox under Email Accounts). Make `storage/` writable by your
cPanel user (700 or 755), and set `config.php` to 600.

## 5. Create the admin
    php bin/setup.php
Without Terminal: run it on your computer with a local `config.php`, then upload
`storage/app.sqlite` once, before any real data exists. Never overwrite the live
database afterwards.

`bin/setup.php` can stay on the server: it only runs from the command line and is
outside the web folder. Change the password in the app under **Account**. If it
is forgotten, run `setup.php` again to reset it.

## 6. HTTPS
Run AutoSSL under SSL/TLS Status. `public/.htaccess` redirects HTTP to HTTPS.

## 7. Backups
Cron Jobs, daily (check the PHP path with your host):

    15 2 * * * /usr/local/bin/php /home/<user>/receipts-app/bin/backup.php

Backups land in `storage/backups` (newest 30). They share the hosting account, so
also use **Account > Download a backup** at least weekly and keep the file
somewhere private.

To restore: take the app offline, replace `storage/app.sqlite` with the backup,
delete `app.sqlite-wal` and `app.sqlite-shm` if present, then bring it back.
Receipts issued after that backup will be missing.

## 8. Email
In cPanel **Email Deliverability**, check that SPF and DKIM are valid for the
domain, then email a test receipt to an outside address and check spam.

## Updating
Pull or upload the new code. Do not touch `config.php` or `storage/`.

## Check after deploying
- `https://receipts.evans-ridge.com/` shows the sign-in page.
- `https://receipts.evans-ridge.com/config.php` and `/storage/app.sqlite` show "Not found".
- Issue a test receipt, scan its QR code, email it, then void it.
  The receipt number stays used; that is intended.
