# Django Girls Freetown - Community Management Platform
DCOMP207 Web Programming Final Project (PHP 8 + MySQL, runs on XAMPP)

## Run it locally
1. Install XAMPP. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder into `C:\xampp\htdocs\` (so the site is at `http://localhost/django-girls-portal/`).
3. Open `http://localhost/phpmyadmin` -> **Import** -> choose `sql/database.sql` -> **Go**. This creates the database `djangogirls_portal`, the tables and DEMO data.
4. Edit the footer details in `config.php` (names, program, semester, ID, year).
5. Open `http://localhost/django-girls-portal/`.

### Demo accounts (password for all: `Password@123`)
| Role | Email |
|------|-------|
| Administrator | admin@djangogirls.sl |
| Mentor | fatmata@djangogirls.sl , mariama@djangogirls.sl |
| Member | aminata@djangogirls.sl , isatu@djangogirls.sl |

Change or delete these accounts before putting the site online. New people who sign up are always created as **members**; only an administrator can promote someone to mentor or admin (Admin > Users).

## What each part of the brief maps to
| Brief requirement | Where it is |
|---|---|
| User registration | `signup.php` (validation, bcrypt hashing, interests) |
| Login / Logout | `login.php`, `logout.php` (sessions, CSRF, suspended accounts blocked) |
| Dashboard: resources, upcoming events, training progress, personalised content | `dashboard.php` |
| Member profiles + profile picture upload/display | `profile.php`, `member.php`, `members.php` |
| Events and workshops, register, track participation | `events.php`, `event.php`, admin attendance |
| Resources and learning materials library | `resources.php`, `resource.php` |
| Forum / discussion board | `forum.php`, `topic.php` |
| Mentorship connections | `mentorship.php` |
| Admin panel: users, content, events | `admin/users.php`, `events.php`, `resources.php`, `forum.php` |
| Admin reports and analytics | `admin/index.php` (charts), `admin/reports.php` (tables, CSV, print) |

## Folder structure
- `config.php` settings and constants | `includes/` functions, partials, header, footer, data
- root pages (member area) | `admin/` (administrator area) | `sql/database.sql`
- `assets/` css, js, images, `uploads/avatars/` (profile pictures)

## Security features
Password hashing (`password_hash`), PDO prepared statements, output escaping, CSRF tokens on every form, session ID regeneration, role checks on every page, image upload validation (type, size, random file names, no script execution in the uploads folder).

## Put it online (for the "live system link")
Use a PHP + MySQL host (for example a free host such as InfinityFree or your university server): upload the folder, create a database, import `sql/database.sql`, then edit `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` in `config.php`.

## Notes
- Demo events, resources, forum posts and quotes are SAMPLE content. Event dates are relative to the day you import the SQL.
- Requires PHP 8.0+ with the `pdo_mysql`, `mbstring` and `fileinfo`/`gd` defaults that XAMPP already enables.
