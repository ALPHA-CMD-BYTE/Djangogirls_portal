-- Django Girls Freetown additive upgrade migration.
-- IMPORTANT: Run this ONCE against the existing djangogirls_portal database.
-- This file does not drop, truncate, or replace existing project tables or records.
USE djangogirls_portal;

ALTER TABLE users
  ADD COLUMN is_platform_owner TINYINT(1) NOT NULL DEFAULT 0 AFTER role,
  ADD COLUMN admin_previous_role ENUM('member','mentor') NULL AFTER is_platform_owner,
  ADD COLUMN verification_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER status,
  ADD COLUMN verification_note VARCHAR(500) NULL AFTER verification_status,
  ADD COLUMN age_group ENUM('under_18','18_or_over','prefer_not_say') NOT NULL DEFAULT 'prefer_not_say' AFTER verification_note,
  ADD COLUMN guardian_consent TINYINT(1) NOT NULL DEFAULT 0 AFTER age_group,
  ADD COLUMN guardian_contact VARCHAR(160) NULL AFTER guardian_consent,
  ADD COLUMN eligibility_declared_at DATETIME NULL AFTER guardian_contact;

-- Preserve access for accounts that existed before this upgrade; all new sign-ups start pending.
UPDATE users SET verification_status='approved', eligibility_declared_at=created_at
WHERE eligibility_declared_at IS NULL;

ALTER TABLE events
  ADD COLUMN moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved' AFTER capacity,
  ADD COLUMN moderation_note VARCHAR(500) NULL AFTER moderation_status,
  ADD COLUMN approved_by INT UNSIGNED NULL AFTER moderation_note,
  ADD COLUMN approved_at DATETIME NULL AFTER approved_by,
  ADD CONSTRAINT fk_events_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE resources
  ADD COLUMN moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved' AFTER track,
  ADD COLUMN moderation_note VARCHAR(500) NULL AFTER moderation_status,
  ADD COLUMN approved_by INT UNSIGNED NULL AFTER moderation_note,
  ADD COLUMN approved_at DATETIME NULL AFTER approved_by,
  ADD COLUMN file_path VARCHAR(190) NULL AFTER approved_at,
  ADD CONSTRAINT fk_resources_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE forum_replies
  ADD COLUMN parent_reply_id INT UNSIGNED NULL AFTER topic_id,
  ADD COLUMN reply_to_user_id INT UNSIGNED NULL AFTER parent_reply_id,
  ADD INDEX idx_forum_parent (parent_reply_id),
  ADD CONSTRAINT fk_forum_parent_reply FOREIGN KEY (parent_reply_id) REFERENCES forum_replies(id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_forum_reply_to_user FOREIGN KEY (reply_to_user_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE permissions (
  permission_key VARCHAR(80) PRIMARY KEY,
  description VARCHAR(190) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE admin_roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE admin_role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_key VARCHAR(80) NOT NULL,
  PRIMARY KEY (role_id, permission_key),
  FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_key) REFERENCES permissions(permission_key) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_admin_roles (
  user_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  assigned_by INT UNSIGNED NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE user_permission_overrides (
  user_id INT UNSIGNED NOT NULL,
  permission_key VARCHAR(80) NOT NULL,
  allowed TINYINT(1) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, permission_key),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_key) REFERENCES permissions(permission_key) ON DELETE CASCADE,
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id INT UNSIGNED NULL,
  action_key VARCHAR(100) NOT NULL,
  target_type VARCHAR(80) NOT NULL,
  target_id BIGINT UNSIGNED NULL,
  before_data LONGTEXT NULL,
  after_data LONGTEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_created (created_at),
  INDEX idx_audit_actor (actor_id),
  FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recipient_id INT UNSIGNED NOT NULL,
  actor_id INT UNSIGNED NULL,
  notification_type VARCHAR(60) NOT NULL,
  title VARCHAR(160) NOT NULL,
  body VARCHAR(500) NOT NULL,
  target_url VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_recipient (recipient_id, is_read, created_at),
  FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pair_key CHAR(64) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_message_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE conversation_participants (
  conversation_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  last_read_at DATETIME NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (conversation_id, user_id),
  INDEX idx_conversation_user (user_id, conversation_id),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_id INT UNSIGNED NOT NULL,
  message_body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_messages_conversation (conversation_id, id),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  moderation_note VARCHAR(500) NULL,
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_announcement_status (moderation_status, created_at),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(170) NOT NULL UNIQUE,
  title VARCHAR(180) NOT NULL,
  short_description VARCHAR(255) NOT NULL,
  overview LONGTEXT NULL,
  category VARCHAR(80) NOT NULL DEFAULT 'General',
  level ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  access_type ENUM('free','paid') NOT NULL DEFAULT 'free',
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'SLE',
  duration_label VARCHAR(80) NULL,
  status ENUM('draft','pending','published','rejected') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NULL,
  instructor_id INT UNSIGNED NULL,
  passing_score TINYINT UNSIGNED NOT NULL DEFAULT 70,
  certificate_enabled TINYINT(1) NOT NULL DEFAULT 1,
  approval_note VARCHAR(500) NULL,
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_courses_catalogue (status, access_type, category),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE course_modules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  INDEX idx_module_order (course_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE course_lessons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  content_type ENUM('text','video','file','link') NOT NULL DEFAULT 'text',
  content LONGTEXT NULL,
  media_url VARCHAR(500) NULL,
  file_path VARCHAR(190) NULL,
  duration_minutes SMALLINT UNSIGNED NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  is_preview TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (module_id) REFERENCES course_modules(id) ON DELETE CASCADE,
  INDEX idx_lesson_order (module_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE course_enrolments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  status ENUM('enrolled','pending_payment','paid','completed','cancelled') NOT NULL DEFAULT 'enrolled',
  enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_user_course (user_id, course_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE course_lesson_progress (
  user_id INT UNSIGNED NOT NULL,
  lesson_id INT UNSIGNED NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES course_lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE course_assessments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  instructions TEXT NULL,
  passing_score TINYINT UNSIGNED NOT NULL DEFAULT 70,
  is_final TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE assessment_questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id INT UNSIGNED NOT NULL,
  question_text TEXT NOT NULL,
  options_json LONGTEXT NOT NULL,
  correct_option VARCHAR(20) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (assessment_id) REFERENCES course_assessments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE assessment_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  score DECIMAL(5,2) NOT NULL DEFAULT 0,
  passed TINYINT(1) NOT NULL DEFAULT 0,
  answers_json LONGTEXT NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt_user (user_id, assessment_id, submitted_at),
  FOREIGN KEY (assessment_id) REFERENCES course_assessments(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE course_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  payment_reference VARCHAR(80) NOT NULL UNIQUE,
  provider VARCHAR(60) NOT NULL,
  provider_reference VARCHAR(120) NULL,
  amount DECIMAL(10,2) NOT NULL,
  currency CHAR(3) NOT NULL,
  status ENUM('pending','verified','failed','refunded') NOT NULL DEFAULT 'pending',
  verified_by INT UNSIGNED NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_provider_transaction (provider, provider_reference),
  INDEX idx_user_course_payment (user_id, course_id, status),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE certificates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  certificate_code VARCHAR(40) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL,
  revoked_by INT UNSIGNED NULL,
  revocation_reason VARCHAR(500) NULL,
  UNIQUE KEY uq_certificate_student_course (user_id, course_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (revoked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO permissions (permission_key, description) VALUES
('admin.access','Open the administration area'),
('users.manage','Manage member and mentor accounts'),
('administrators.manage','Promote administrators and manage roles and permissions'),
('verifications.review','Review eligibility declarations'),
('content.review','Approve or reject mentor content'),
('resources.manage','Manage learning resources'),
('events.manage','Manage events and workshops'),
('events.attendance','Record event attendance'),
('community.moderate','Moderate discussions and replies'),
('mentorship.manage','Manage mentor assignments'),
('courses.manage','Create and manage courses, modules and lessons'),
('enrolments.manage','Review course enrolments and learning activity'),
('payments.manage','Review payments and financial records'),
('certificates.manage','Manage, issue and revoke certificates'),
('reports.view','View platform reports'),
('notifications.manage','Manage platform announcements and notifications'),
('audit.view','View administrative audit history'),
('settings.manage','Manage platform configuration');

INSERT IGNORE INTO admin_roles (role_name, description) VALUES
('Course Administrator','Manages course catalogue, modules, lessons and learner progress.'),
('Financial Administrator','Reviews payment records and financial reports.'),
('Content Approval Administrator','Reviews mentor-submitted learning resources, events and announcements.'),
('Mentorship Administrator','Manages mentor applications and mentoring relationships.'),
('Community Administrator','Moderates community discussions and reported content.'),
('Certificate Administrator','Reviews certificate issues, verification and revocation.'),
('Verification Administrator','Reviews account eligibility declarations.');

INSERT IGNORE INTO admin_role_permissions (role_id, permission_key)
SELECT r.id, p.permission_key FROM admin_roles r JOIN permissions p
WHERE (r.role_name='Course Administrator' AND p.permission_key IN ('admin.access','courses.manage','enrolments.manage'))
   OR (r.role_name='Financial Administrator' AND p.permission_key IN ('admin.access','payments.manage','reports.view'))
   OR (r.role_name='Content Approval Administrator' AND p.permission_key IN ('admin.access','content.review','resources.manage','events.manage','notifications.manage'))
   OR (r.role_name='Mentorship Administrator' AND p.permission_key IN ('admin.access','mentorship.manage'))
   OR (r.role_name='Community Administrator' AND p.permission_key IN ('admin.access','community.moderate'))
   OR (r.role_name='Certificate Administrator' AND p.permission_key IN ('admin.access','certificates.manage'))
   OR (r.role_name='Verification Administrator' AND p.permission_key IN ('admin.access','verifications.review'));

-- Bootstrap only the first existing administrator as the initial owner if no owner exists yet.
-- Once this is run, ownership is changed only through a deliberately restricted owner-transfer process.
SET @dgp_existing_owner_count := (SELECT COUNT(*) FROM users WHERE is_platform_owner = 1);
SET @dgp_bootstrap_owner_id := (SELECT MIN(id) FROM users WHERE role = 'admin' AND status = 'active');
UPDATE users SET is_platform_owner = 1
WHERE id = @dgp_bootstrap_owner_id AND @dgp_existing_owner_count = 0;

-- Existing content stays visible: only newly submitted mentor content is pending moderation.
UPDATE resources SET moderation_status='approved', approved_at=created_at WHERE moderation_status='pending' AND created_by IS NOT NULL;
UPDATE events SET moderation_status='approved', approved_at=created_at WHERE moderation_status='pending' AND created_by IS NOT NULL;
