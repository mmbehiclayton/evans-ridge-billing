# Evans Ridge Billing — Deployment Guide

## First-time setup

### 1. Subdomain
In cPanel > Domains (or Subdomains): create `receipts.evans-ridge.com` with
document root set to `receipts-app/public`.  
The rest of `receipts-app` must sit **outside** `public_html`.  
If DNS is managed outside cPanel, add an A record for `receipts`.

### 2. PHP version
In MultiPHP Manager / Select PHP Version choose **PHP 8.2 or newer** and enable:
`pdo_sqlite`, `sqlite3`, `mbstring`, `dom`, `gd`

### 3. Upload for the first time
Create the ZIP on your computer following the **What to include** list below,
then upload and extract it to `/home/<user>/receipts-app/`.

### 4. Configure
Copy `config.example.php` → `config.php` on the server.  
Fill in company details and SMTP credentials.  
Set the `storage/` folder permission to **755** and `config.php` to **600**.

### 5. Create the admin account
Because there is no terminal, do this on your computer:

1. Have a local `config.php` pointing at `storage/app.sqlite` (the local dev copy).
2. The first time you visit the local app it creates the database automatically.
3. Upload **only** `storage/app.sqlite` to the server — once, before any real data exists.
4. Log in with the credentials you set up locally, then change the password under **Account**.

### 6. HTTPS
Run AutoSSL under SSL/TLS Status. The `.htaccess` redirects HTTP → HTTPS.

### 7. Backups
No cPanel terminal access, so use the in-app backup instead:  
Sign in → **Account** → **Download a backup** — do this at least once a week  
and store the file somewhere safe (email it to yourself, save to Google Drive, etc.).

---

## Updating the app (zip deploy)

Follow these steps every time you deploy a new version.

### What to include in the ZIP

Include every folder and file **except** the ones in the "Never upload" list.

```
receipts-app/
├── bin/                    ✅ include
├── public/                 ✅ include
│   ├── assets/             ✅ include
│   ├── .htaccess           ✅ include
│   ├── index.php           ✅ include
│   └── robots.txt          ✅ include
├── src/                    ✅ include
├── templates/              ✅ include
├── vendor/                 ✅ include
├── .htaccess               ✅ include (if present at root)
├── composer.json           ✅ include
├── composer.lock           ✅ include
├── schema.sql              ✅ include
├── config.example.php      ✅ include
│
├── storage/                ❌ NEVER upload — this is the live database
├── config.php              ❌ NEVER upload — this has live passwords
├── seed_units.php          ❌ skip (one-time use, already ran)
├── config.setup.php        ❌ skip (server already configured)
├── .git/                   ❌ skip (not needed on server)
└── tests/                  ❌ skip (not needed on server)
```

### Step-by-step

1. **Download a fresh backup first.**  
   Sign in to the live site → Account → Download a backup.  
   Save it. If the update goes wrong you can restore from this.

2. **Build the ZIP on your computer.**  
   Select the folders and files from the ✅ list above.  
   Do **not** include `storage/`, `config.php`, or any `.sqlite` files.  
   Name it something like `evans-ridge-billing-2026-12-05.zip`.

3. **Upload the ZIP via cPanel File Manager.**  
   Navigate to `/home/<user>/receipts-app/` (the folder that already exists).  
   Upload the ZIP there, then click **Extract**.  
   When prompted to overwrite, choose **Yes** — this only overwrites code files.  
   The `storage/` folder and `config.php` are not in the ZIP so they are untouched.

4. **Delete the ZIP after extracting.**  
   In File Manager, select the `.zip` file and click Delete.

5. **Test the live site.**  
   Open `https://receipts.evans-ridge.com/` — the sign-in page should load.  
   Sign in, check the dashboard, open a receipt and verify it looks correct.

### Safety checks

After every deployment confirm these URLs show **"Not found"** (not a file download):

- `https://receipts.evans-ridge.com/config.php`
- `https://receipts.evans-ridge.com/storage/app.sqlite`

If either one downloads a file, something is wrong with the folder structure —
the `storage/` and root files must be outside `public_html`.

---

## Restoring from a backup

1. Download a backup from Account → Download a backup (or use a previously saved one).
2. In cPanel File Manager, navigate to `receipts-app/storage/`.
3. Delete `app.sqlite` (and `app.sqlite-wal`, `app.sqlite-shm` if present).
4. Upload the backup `.sqlite` file and rename it to `app.sqlite`.
5. Visit the site — all data up to that backup will be there.

Receipts issued after the backup date will be missing; this is expected.

---

## Check after deploying

- Sign-in page loads at `https://receipts.evans-ridge.com/`
- Dashboard shows correct totals
- `/config.php` and `/storage/app.sqlite` return "Not found"
- Open one receipt and confirm the logo and company name are correct
