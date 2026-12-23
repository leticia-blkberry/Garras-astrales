# Garras Astrales admin area: SiteGround setup

The admin area lives at `https://YOUR-DOMAIN/admin/`. It is private: every page and photo needs a volunteer sign-in, and search engines are told not to index it.

## 1. Create the database (SiteGround Site Tools)

1. Open **Site Tools → Site → MySQL**.
2. Under **Databases**, click **Create Database**. Note the database name.
3. Under **Users**, click **Create User**. Note the username and the generated password.
4. Back under **Databases**, use **Manage Access** on the new database to give that user **All privileges**.

## 2. Create the private photo folder

Photos are stored outside the public website folder, so nobody can open them without signing in.

1. Open **Site Tools → Site → File Manager**.
2. Go to the folder that contains `public_html` (one level up from it).
3. Create a folder called `garras-private`, and inside it a folder called `uploads`.

## 3. Add the settings file

1. In File Manager, open `public_html/admin/`.
2. Copy `config.sample.php` to a new file named `config.php`.
3. Edit `config.php` and fill in:
   - `YOUR_DATABASE` → the database name
   - `YOUR_DATABASE_USER` → the database username
   - `YOUR_DATABASE_PASSWORD` → the database password
4. Leave the `uploads` line as it is. It points at `garras-private/uploads` from step 2.

Never commit `config.php` to GitHub. It is already listed in `.gitignore`.

## 4. Run setup once

1. Visit `https://YOUR-DOMAIN/admin/`. You will be sent to the setup page.
2. Create the first administrator account (use a password of at least 12 characters).
3. Setup then locks itself: it cannot be run again while an account exists.

## 5. Add volunteers

Sign in, open **Team**, and add each volunteer with a temporary password. Share it privately and ask them to change it under **My account**.

- **Volunteers** can add and edit cats, photos, adopters and adoptions.
- **Administrators** can also manage the team, download the spreadsheet and delete records.

## 6. Turn on extra protection (recommended)

- Make sure HTTPS is on: **Site Tools → Security → SSL Manager** and **HTTPS Enforce**.
- **Site Tools → Security → Protected URLs** can add a second password in front of `/admin/`.
- Daily backups are on by default at SiteGround. Check **Site Tools → Security → Backups**.

## Backups and keeping data

- **Download spreadsheet** (administrators, on the Cats page) gives a CSV of every cat with adoption and adopter details. Store it somewhere private.
- Photos are in `garras-private/uploads`. Include that folder if you copy the site elsewhere.
