# HACK THE VAULT — Setup Guide
## Step-by-Step: Connect the Database & Go Live

---

## FILES IN THIS PROJECT

```
hack-the-vault/
├── index.html      ← The game UI (HTML + JS + Bootstrap)
├── api.php         ← All game logic (start / guess / leaderboard / reset)
├── db_config.php   ← Your database credentials (edit this!)
├── setup.sql       ← Run once to create the DB tables
└── SETUP.md        ← This file
```

---

## STEP 1 — Requirements

| Requirement | Version |
|-------------|---------|
| PHP         | 8.0+    |
| MySQL       | 5.7+ or MariaDB 10.3+ |
| Web Server  | Apache or Nginx (with PHP enabled) |

> **For local dev:** Install [XAMPP](https://apachefriends.org) (Windows/Mac/Linux) — it bundles Apache + MySQL + PHP in one click.

---

## STEP 2 — Create the Database

### Option A — using phpMyAdmin (XAMPP / cPanel)
1. Open your browser → go to `http://localhost/phpmyadmin`
2. Click **"New"** in the left sidebar
3. Type database name: `hack_the_vault` → click **Create**
4. Click the **SQL** tab at the top
5. Paste the entire contents of `setup.sql`
6. Click **Go** — tables and sample data are created ✅

### Option B — using the MySQL command line
```bash
mysql -u root -p
```
```sql
-- Inside MySQL shell:
source /full/path/to/setup.sql;
```

---

## STEP 3 — Edit db_config.php

Open `db_config.php` and fill in your credentials:

```php
define('DB_HOST', 'localhost');        // usually localhost
define('DB_USER', 'root');             // your MySQL username
define('DB_PASS', 'your_password');    // your MySQL password
define('DB_NAME', 'hack_the_vault');   // keep this as-is
```

**Common values by environment:**

| Environment | DB_HOST | DB_USER |
|-------------|---------|---------|
| XAMPP local | localhost | root |
| cPanel hosting | localhost | cpanel_username_dbuser |
| VPS / DigitalOcean | 127.0.0.1 | your_db_user |

---

## STEP 4 — Place Files on Your Server

### Local (XAMPP):
Copy the entire `hack-the-vault/` folder to:
```
C:\xampp\htdocs\hack-the-vault\      (Windows)
/Applications/XAMPP/htdocs/hack-the-vault/  (Mac)
```
Then visit: `http://localhost/hack-the-vault/`

### Live Hosting (cPanel / Shared Host):
1. Zip the folder and upload via **File Manager** → `public_html/hack-the-vault/`
   — or — use FTP (FileZilla etc.)
2. Visit: `https://yourdomain.com/hack-the-vault/`

### VPS (Apache):
```bash
sudo cp -r hack-the-vault/ /var/www/html/
sudo chown -R www-data:www-data /var/www/html/hack-the-vault/
```
Visit: `http://your-server-ip/hack-the-vault/`

---

## STEP 5 — Test the Connection

1. Open the game in your browser
2. Enter an agent name and click **INITIATE BREACH**
3. If you see the digit pad, the DB is connected ✅
4. If you see a red error, check:
   - DB credentials in `db_config.php`
   - MySQL service is running (`net start mysql` / `sudo service mysql start`)
   - The `hack_the_vault` database exists

---

## STEP 6 — How the Game Works (Architecture)

```
Browser (index.html)
  │
  │  POST /api.php?action=start       → creates session + generates secret code
  │  POST /api.php?action=guess       → compares guess, returns feedback
  │  GET  /api.php?action=leaderboard → returns top 10 fastest cracks
  │  POST /api.php?action=reset       → clears session, regenerates ID
  │
  └─► api.php
        └─► db_config.php (PDO connection)
              └─► MySQL
                    ├── game_sessions  (live game state)
                    └── leaderboard    (world records)
```

**Session flow:**
- PHP sessions track each player's secret code + attempts left (server-side, safe)
- The secret code is NEVER sent to the browser — only H/W/C feedback
- On win: attempts used + seconds taken are saved to the leaderboard

---

## STEP 7 — Optional: Secure for Production

```php
// In db_config.php — use environment variables instead of hardcoding:
define('DB_USER', getenv('DB_USER'));
define('DB_PASS', getenv('DB_PASS'));
```

```apache
# In .htaccess — block direct access to PHP config:
<Files "db_config.php">
    Order allow,deny
    Deny from all
</Files>
```

Also add to `php.ini` for production:
```ini
display_errors = Off
log_errors = On
```

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| "DB connection failed" | Check credentials in db_config.php; ensure MySQL is running |
| "No active game" on guess | PHP sessions not persisting; check session.save_path permissions |
| Blank page / 500 error | Enable PHP error display temporarily: add `ini_set('display_errors',1);` to api.php top |
| CORS / fetch error | Make sure index.html and api.php are on the **same domain** (not file://) |
| Leaderboard empty | Run setup.sql again to re-insert sample rows |
