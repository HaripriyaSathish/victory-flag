# Victory Flag Brokers FZ LLC – landing page

React + Vite website, core PHP backend with an admin panel, and a MySQL database.

| Folder | What it holds |
| --- | --- |
| `frontend/` | The React website |
| `backend/public/` | The web root: website, API (`api/`), admin panel (`admin/`), pictures (`uploads/`) |
| `backend/src/` | PHP code that is not reachable from the web |
| `database/victory_flag.sql` | Tables and starting content |

## You need

- Node.js 20.19 or newer
- PHP 8.1 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` and `gd` (XAMPP works: add `C:\xampp\php` to PATH)
- MySQL 8 (MySQL Workbench)

## First-time setup

Open PowerShell in the project folder:

```powershell
cd "C:\Victory Flag Landing Page"
```

**1. Create the database.** The command asks for your MySQL password:

```powershell
& "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p -e "source database/victory_flag.sql"
```

Or in MySQL Workbench: *File → Open SQL Script*, choose `database/victory_flag.sql`, and click the lightning button.
It is safe to run again: your edited content is kept, but starting items you deleted come back.

**2. Create the settings file**, then put your MySQL password in `DB_PASS`:

```powershell
if (-not (Test-Path backend\.env)) { Copy-Item backend\.env.example backend\.env }
notepad backend\.env
```

**3. Install the website packages:**

```powershell
npm --prefix frontend install
```

## Run it

Use two terminals, both in the project folder.

Terminal 1 – PHP backend and admin panel:

```powershell
php -S localhost:8000 -t backend/public backend/router.php
```

Terminal 2 – React website:

```powershell
npm --prefix frontend run dev
```

| Page | Address |
| --- | --- |
| Website | http://localhost:5173 |
| Admin panel | http://localhost:8000/admin/ |

First login: `admin` / `admin123`. Change it in **My account** before going live.

## Build the finished website

```powershell
npm --prefix frontend run build
```

The backend then serves everything at http://localhost:8000, with the full text already in the HTML for search engines and AI crawlers.
Run the build again after changing React code. Content edits in the admin panel need no build.

## Admin panel

- **Page sections** – text, pictures, cards, order, and a show/hide switch for each section and item
- **Links & icons** – menu, social links, floating icons (add as many as you like)
- **Settings** – logo, favicon, SEO, contact details, form labels, phone digit limits, footer, colours, email
- **Messages** – every enquiry from the contact form
- **My account** – username, password and optional two-step login

### Email

Enquiries are always saved under **Messages**. To also receive them by email, open **Settings → Email** and follow the steps: choose the email service, sign in, turn it on and save. Then use **Send test**.

| Service | Password to use | Filled in for you |
| --- | --- | --- |
| Hostinger | The mailbox password | smtp.hostinger.com, 465, SSL |
| Gmail | A 16-letter App password | smtp.gmail.com, 587, TLS |
| Microsoft 365 | The mailbox password, with "Authenticated SMTP" allowed | smtp.office365.com, 587, TLS |
| Other | Ask your email company | Nothing |

This is for your computer and normal hosting. The Render site always uses Brevo instead (see below).

The SMTP password is stored encrypted with `backend/storage/app.key`. If that file is lost, enter the password again.

## Search engines and AI crawlers

`backend/public/robots.txt` and `backend/public/sitemap.xml` are normal files for `https://victorycommercialbrokers.com`. If the domain changes, edit the address in both.

These are created from the database: `/llms.txt`, `/.well-known/security.txt`.

## Put it online

1. Run the build, then upload the `backend` folder.
2. Set the web root to `backend/public`. Apache needs `mod_rewrite`, `mod_headers` and `AllowOverride All`.
3. Import `database/victory_flag.sql`, and create a MySQL user that can only use this database.
4. In `backend/.env`, enter the live database login and `SITE_URL="https://your-domain.com"`.
5. Make `backend/storage` and `backend/public/uploads` writable by PHP.
6. Use HTTPS, change the admin password and turn on two-step login.

## Test site on Render (with Neon)

Your computer uses MySQL. The Render test site uses Neon (PostgreSQL), because `DATABASE_URL` is set there. The code is the same.

1. In Render, choose **New → Web Service** and connect the GitHub repository.
2. Use these settings:

   | Setting | Value |
   | --- | --- |
   | Language | Docker |
   | Branch | main |
   | Region | Ohio (US East), close to the Neon database |
   | Root Directory | leave empty |
   | Instance Type | Free |

3. Under **Environment Variables**, add `DATABASE_URL` with the Neon connection string.
4. Click **Deploy Web Service**. The admin panel is at `/admin/`. Change the admin password straight away.

### Email on Render (Brevo)

Render's free plan blocks normal email ports, so the Render site sends email with Brevo.

1. In Brevo, add and verify the address you want to send from (**Senders**).
2. In Brevo, create an API key (**API keys**).
3. In Render, open the website, then **Environment**. Add `BREVO_API_KEY` with that key and save. Never put the key in the code.
4. In the Render site's admin panel, open **Settings → Email**, fill in the steps, turn it on, save and use **Send test**.

If Brevo refuses the website's IP address, turn off "Block unknown IP addresses" in Brevo under **Security → Authorized IPs**.

To copy your local content to Neon again, put `DATABASE_URL="postgresql://..."` in `backend/.env.render` (never uploaded to GitHub) and run:

```powershell
php -d extension=pdo_pgsql database/copy-to-neon.php
```

This replaces the page content and settings in Neon, and turns email off there, so check **Settings → Email** on the Render site afterwards. The Neon admin login and messages are kept. Pictures come from GitHub, so push new ones too.

Limits of the free plan: the site sleeps after 15 minutes without visitors and takes about a minute to wake, pictures uploaded in its admin panel disappear when it restarts, and it cannot send email by SMTP (Brevo works).

## If something goes wrong

| Problem | Fix |
| --- | --- |
| "The website could not be loaded" | Start terminal 1, and check that MySQL is running and `backend/.env` is correct |
| `could not find driver` | Turn on `extension=pdo_mysql` in `php.ini` |
| Port already in use | Close the other terminal that is running it |
| Too many wrong logins | Wait 15 minutes |
| Lost two-step phone | Run `DELETE FROM victory_flag.admin_totp;` in Workbench |
