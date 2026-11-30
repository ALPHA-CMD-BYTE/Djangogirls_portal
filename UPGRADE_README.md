# Django Girls Freetown — Upgrade Guide

This package is an upgrade of the existing **PHP 8 + MySQL** Django Girls Freetown community portal. The original project structure, orange/beige identity, logo, existing pages and working features have been retained. The original uploaded ZIP was not modified; this is a separate working copy containing the upgrade.

## 1. Before installing

1. Make a full copy of the current website folder.
2. Export the existing `djangogirls_portal` database from phpMyAdmin as an SQL backup.
3. Keep the backup outside `htdocs` and verify that the SQL export has a non-zero file size.
4. Confirm which existing active administrator account should become the Main Administrator. The migration assigns platform ownership to the **lowest-ID active administrator** as a bootstrap rule. For the supplied demo database this is the original administrator account. Adjust the owner assignment before running the migration if the intended owner is a different account.

Do not run the upgrade against a live database without a verified backup.

## 2. Local XAMPP requirements

- PHP 8.0 or newer
- MySQL / MariaDB with InnoDB and foreign-key support
- PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`; `gd` is recommended for image handling
- Apache with `.htaccess` overrides enabled for the upload protection rules
- PHP upload limits set to allow files up to 20 MB (`upload_max_filesize` and `post_max_size`)

The existing project uses no added Composer or npm dependency.

## 3. Install the update

1. Copy the upgraded `django-girls-portal` folder into `C:\xampp\htdocs\` (or your existing hosting document root).
2. Edit `config.php` and set the correct `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` values. Do not use a blank database password on a public server.
3. In phpMyAdmin, select the existing `djangogirls_portal` database.
4. Open the **Import** tab and import `sql/migrations/2026_11_26_platform_upgrade.sql` once.
5. Confirm that the migration completes without an SQL error. It adds tables and columns; it does not drop, truncate or replace the old project tables.
6. Confirm that exactly the intended account has `is_platform_owner = 1` in the `users` table.
7. Sign in as the Main Administrator and open **Administrator Management**. Assign a role and permissions to every other existing administrator before expecting them to access admin features. Existing non-owner administrator accounts are intentionally not granted broad access automatically.
8. Test a fresh member registration. New accounts are set to `Pending` verification until an authorised administrator reviews them.
9. Test one free course, one paid course payment-reference submission, a mentor content submission, a mentorship request and a private conversation before publishing the update.

**Important:** `sql/database.sql` is the original fresh/demo database installer. It contains `DROP TABLE` statements and must not be imported over an existing website database. Use only the additive migration above for an existing installation.

## 4. Main Administrator and role management

The first active administrator by ID is bootstrapped as Main Administrator unless you change that rule before migration. The Main Administrator has owner-level access and cannot be demoted or removed through the delegated-administrator interface.

Other administrator accounts have no unrestricted access by default. Use **Administrator Management** to promote a member or mentor, assign at least one role, create or edit custom roles, grant/revoke individual permissions, remove role assignments, suspend the account through Manage Users, or remove administrator status. Removing administrator status restores the role the person had before promotion (`member` or `mentor`).

## 5. New learning academy and payments

- Course administrators create courses, modules, lessons, assessments and course materials.
- Only published courses appear in the catalogue.
- Free course enrolments unlock lessons immediately after enrolment.
- Paid course enrolments remain locked until a finance administrator checks the transaction against the provider's merchant records and verifies the reference.
- The current checkout is a **payment-reference reconciliation workflow**. It is not a live Orange Money API checkout and does not receive payment webhooks.
- Do not ask learners to enter an Orange Money PIN, OTP, bank password or card details into this website.

For live Orange Money Web Payment, the organisation must complete merchant onboarding, obtain the applicable merchant credentials and integration documentation, configure secure server-side secrets, and implement provider callback/webhook validation and reconciliation. Until then, finance staff must verify payments independently in the merchant portal before clicking **Verify & unlock**.

## 6. Verification and safeguarding

Registration has no age ceiling and does not request an exact date of birth. A registrant makes an eligibility declaration and may select an age group for safeguarding only. Under-18 registrations require a guardian-consent declaration and a guardian contact for follow-up. New accounts remain pending until an administrator with verification permission approves them.

This is an initial, privacy-conscious workflow, not a complete identity-verification or child-safeguarding service. Email/phone OTP, guardian identity confirmation, a formal safeguarding policy, incident escalation and consent withdrawal workflows still require an organisation-approved implementation and operational process. Do not treat the declaration alone as proof of identity or guardian consent.

## 7. Messaging and timestamps

Private conversations are one-to-one and every message read/send endpoint checks participant membership. Administrators can initiate conversations with active platform users; members and mentors can message peers and each other. The application refreshes open conversations by polling about every 9 seconds; it is not a WebSocket/push service. Notifications and unread counts are stored in the database.

New timestamps are stored using UTC database sessions and rendered in `Africa/Freetown`. In-app relative labels include `Just now` for recent activity.

## 8. Uploads and production hardening

Learning resources are stored under `assets/uploads/learning/` using generated filenames and an allow-list. The directory contains an `.htaccess` rule to prevent uploaded files from being executed by Apache. The download route also checks course access and approved content. Confirm that your hosting server honours `.htaccess`; configure equivalent deny-execution rules at the web-server level if it does not.

Before deployment:

- Serve the site over HTTPS.
- Change all demo/default passwords and remove sample data/accounts.
- Use a least-privilege MySQL account instead of `root`.
- Move secrets outside the public web root or into environment variables.
- Configure SMTP or a transactional email provider and a supported SMS/OTP provider.
- Configure Orange Money Web Payment only after merchant onboarding.
- Review retention periods and access controls for guardian contacts, profile images and learning uploads.
- Set backups, logs, alerting, malware scanning and a security incident response process.
- Test on the actual production PHP and MySQL/MariaDB versions.

## 9. Verification performed in this build environment

- All PHP source files pass `php -l` syntax checks.
- `assets/js/app.js` passes `node --check`.
- The migration was reviewed as an additive schema change and contains no `DROP TABLE` or `TRUNCATE` command.
- Responsive styling includes a mobile layout and `prefers-reduced-motion` handling.

A live database and a PHP `pdo_mysql` driver were not available in the build environment. Therefore, database migrations, logins, permissions, private-message flows, uploads, assessments, payment verification and certificates have **not** been integration-tested against a running MySQL database here. Apply the migration to a backed-up local XAMPP database and run the acceptance checks before going live.

## 10. Student footer details

The original `config.php` still contains the project's existing student/footer placeholders (`YourLastName` and `YourStudentID`). Replace these with the correct values or remove the student footer before public production deployment.
