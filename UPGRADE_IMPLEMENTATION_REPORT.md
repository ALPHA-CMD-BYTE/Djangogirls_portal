# Upgrade Implementation Report

## Project
**Django Girls Freetown — Girls' and Women's Learning, Mentorship and Community Portal**

## Existing application preserved
The supplied source is a PHP 8 + MySQL application. It was not rebuilt in Django or moved to a new framework. The existing logo, orange/beige palette, top navigation, routes, pages and original data model remain in place. Existing sign-up/login, member and mentor dashboards, profiles, events, resources, progress tracking, forum, mentorship and administrator tools were extended rather than replaced.

## Implemented upgrade areas

### User interface
- Retained the existing orange, beige and charcoal theme and existing logo.
- Improved the homepage hero/content presentation, cards, content spacing, responsive layouts and button/card interactions.
- Retained the top bar and added a responsive left-side navigation drawer with role-relevant destinations and unread indicators.
- Added styles for messaging, course cards, progress, threaded replies, approvals and certificate presentation.
- Added reduced-motion handling.

### Roles, ownership and permissions
- Added a Main Administrator owner flag and a protected owner-only management interface.
- Added delegated administrator roles and granular permission records.
- Added standard role templates and owner-defined custom roles.
- Added role editing, per-user permission overrides, role removal, promotion and demotion.
- Promotion stores whether the person was previously a member or mentor; demotion restores that role.
- Added backend permission checks to administrator routes and recorded administrative actions in an audit table.
- The owner is bootstrapped to the lowest-ID active administrator unless that rule is changed before the migration is run.

### Messaging and notifications
- Added private one-to-one conversations, participant rows, persistent messages, read timestamps, unread counts and in-app notifications.
- Conversation access and message-feed endpoints verify participant membership on the server.
- Message updates are refreshed by client polling (about every 9 seconds), not a WebSocket connection.

### Mentorship, content and community
- Added notifications for mentorship requests and responses.
- Accepted and administrator-assigned mentorships create the associated private conversation.
- Added mentor submission flows for resources, events and announcements with pending/approved/rejected states and review notes.
- Added a permission-gated review queue and approval notifications.
- Added threaded forum replies, direct reply context, owner editing/deletion and moderator locking/moderation.

### Learning academy
- Added free and paid course listings, course pages, course modules and lessons.
- Added written/video-link/external-link/file lesson types, preview controls and secure file download checks.
- Added course enrolments and lesson completion tracking.
- Added multiple-choice assessments scored on the server and final assessment pass checks.
- Added learner completion percentage and certificate eligibility checks.

### Payments and certificates
- Added payment reference records, unique internal references and duplicate provider-reference protection.
- Added finance review and manual payment verification, failure and refund recording.
- Paid courses remain locked until an authorised finance administrator verifies the payment.
- Added certificate issuance only after all course lessons and required final assessments pass.
- Added a downloadable PDF certificate and a public verification page that reveals limited learner information.
- No live Orange Money API checkout or webhook is connected in this version.

### Registration, safeguarding and timestamps
- Added an eligibility declaration and administrator review status.
- No minimum or maximum age restriction was introduced. No exact date of birth is collected.
- Added optional age group for safeguarding, with guardian-consent declaration and guardian contact required for under-18 registrants.
- New timestamps use UTC at the database connection and render in Africa/Freetown time.
- Existing accounts are set to approved during the upgrade to avoid unexpectedly locking out current members; new sign-ups are pending until reviewed.

## Database migration
`sql/migrations/2026_11_26_platform_upgrade.sql` is an additive one-time migration. It extends users, resources, events and forum replies and creates tables for permissions, administrator roles, audit logs, notifications, conversations, messages, announcements, courses, modules, lessons, enrolments, lesson progress, assessments, assessment attempts, payments and certificates. It does not drop or truncate existing application tables.

## Files added or materially extended
- Added PHP routes for messaging, notifications, mentor content submission, course catalogue/learning, course checkout, assessments, secure course downloads, certificates and public verification.
- Added administrator pages for delegated administrator management, approval reviews, mentorship assignment, eligibility review, courses/course builder, payment review, certificate management, announcements and audit history.
- Added `includes/platform.php` with platform-level permissions, messaging, notification, enrolment, certificate and timestamp helpers.
- Extended existing helpers, dashboard, page header/navigation, forum thread view, mentorship flow, member pages and resource/event queries.
- Added styles and JavaScript for the new interactions and `assets/uploads/learning/.htaccess` for upload execution protection.

## Validation
- PHP syntax lint: **56 PHP files passed** in the final release scan (`php -l`).
- JavaScript syntax check: **passed** with `node --check assets/js/app.js`.
- Static review: migration is additive and contains no `DROP TABLE` or `TRUNCATE TABLE` statements.
- Live integration tests: **not run** because this environment has PDO but no installed MySQL PDO driver (`pdo_mysql`) and no running MySQL/MariaDB service. The database migration and real account/role/payment/course flows must be tested in XAMPP before release.

## Remaining production integrations and operational work
- Live Orange Money Web Payment API flow, merchant credentials, callback/webhook signature verification, reconciliation and refund API.
- Transactional email and SMS/phone OTP providers.
- Stronger evidence-based identity and guardian-consent verification, approved safeguarding procedures and incident-reporting workflow.
- WebSocket/push messaging if true real-time delivery is required.
- QR-code image generation for certificates (verification by certificate ID is available).
- Production secrets management, HTTPS, secure database credentials, backup/restore, monitoring and security testing.
- Replace student footer placeholders in `config.php` and remove demo credentials/data before launch.

## Release status
This is a substantial code upgrade with successful static syntax checks, but it is **not certified production-ready** until the one-time migration and acceptance tests are completed against a backed-up MySQL database and the external services above are configured.


## Homepage visual refinement (27 November 2026)

The supplied Rent H&U screenshot was used only as a layout reference: a full-width photographic hero with left-aligned headline, an overlapping rounded quick-navigation panel, a centered section heading and three image-led cards. Real-estate wording and property imagery were not reused. The homepage now presents women learning together, with orange/beige brand accents, links to courses, mentorship and community, locally stored WebP imagery, responsive card layouts, hover transitions and scroll-reveal effects. Reduced-motion preferences are respected.
