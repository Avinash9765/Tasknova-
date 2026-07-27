-- ------------------------------------------------------------
-- Clean slate: drop existing tables so this file can be re-imported safely.
-- (FK checks disabled during drop so order doesn't matter.)
-- ------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS goals, sticky_notes, app_settings, announcements,
  task_comments, activity_logs, notifications, tasks, project_members,
  projects, user_sessions, password_resets, otp_verifications, users, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- ROLES (role-based access control)
-- ------------------------------------------------------------
CREATE TABLE roles (
  role_id     TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name   VARCHAR(30) NOT NULL UNIQUE       -- admin, manager, member
) ENGINE=InnoDB;

INSERT INTO roles (role_name) VALUES ('admin'), ('manager'), ('member');

-- ------------------------------------------------------------
-- USERS
-- ------------------------------------------------------------
CREATE TABLE users (
  user_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name       VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NOT NULL,
  role_id         TINYINT UNSIGNED NOT NULL DEFAULT 3,
  avatar          VARCHAR(255) DEFAULT 'assets/img/default-avatar.png',
  phone           VARCHAR(20)  DEFAULT NULL,
  is_verified     TINYINT(1) NOT NULL DEFAULT 0,
  status          ENUM('active','suspended') NOT NULL DEFAULT 'active',
  theme_pref      ENUM('light','dark','bright') NOT NULL DEFAULT 'light',
  locale          VARCHAR(5) NOT NULL DEFAULT 'en',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- OTP VERIFICATION (registration + password reset)
-- ------------------------------------------------------------
CREATE TABLE otp_verifications (
  otp_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  otp_code    VARCHAR(6) NOT NULL,
  purpose     ENUM('registration','password_reset') NOT NULL,
  expires_at  DATETIME NOT NULL,
  is_used     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_user_purpose (user_id, purpose)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PASSWORD RESET TOKENS (link-based reset, alternative to OTP)
-- ------------------------------------------------------------
CREATE TABLE password_resets (
  reset_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  VARCHAR(255) NOT NULL,
  expires_at  DATETIME NOT NULL,
  used        TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- SESSIONS (DB-backed session tracking for security/audit)
-- ------------------------------------------------------------
CREATE TABLE user_sessions (
  session_id   VARCHAR(128) PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  ip_address   VARCHAR(45),
  user_agent   VARCHAR(255),
  last_active  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PROJECTS
-- ------------------------------------------------------------
CREATE TABLE projects (
  project_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_name  VARCHAR(150) NOT NULL,
  description   TEXT,
  owner_id      INT UNSIGNED NOT NULL,
  status        ENUM('active','on_hold','completed','archived') NOT NULL DEFAULT 'active',
  start_date    DATE,
  due_date      DATE,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PROJECT MEMBERS (many-to-many)
-- ------------------------------------------------------------
CREATE TABLE project_members (
  project_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  added_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (project_id, user_id),
  FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TASKS
-- ------------------------------------------------------------
CREATE TABLE tasks (
  task_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id    INT UNSIGNED NOT NULL,
  title         VARCHAR(200) NOT NULL,
  description   TEXT,
  assigned_to   INT UNSIGNED DEFAULT NULL,
  created_by    INT UNSIGNED NOT NULL,
  priority      ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  status        ENUM('todo','in_progress','review','done') NOT NULL DEFAULT 'todo',
  due_date      DATE,
  attachment    VARCHAR(255) DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (project_id)  REFERENCES projects(project_id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_to) REFERENCES users(user_id) ON DELETE SET NULL,
  FOREIGN KEY (created_by)  REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_status (status),
  INDEX idx_priority (priority),
  FULLTEXT INDEX ft_title_desc (title, description)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- NOTIFICATIONS
-- ------------------------------------------------------------
CREATE TABLE notifications (
  notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  title            VARCHAR(150) NOT NULL,
  message          VARCHAR(255) NOT NULL,
  link             VARCHAR(255) DEFAULT NULL,
  is_read          TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ACTIVITY LOG (audit trail — good for a "security-minded" story)
-- ------------------------------------------------------------
CREATE TABLE activity_logs (
  log_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED,
  action      VARCHAR(100) NOT NULL,
  details     VARCHAR(255),
  ip_address  VARCHAR(45),
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TASK COMMENTS   (maps <- "Applications")
-- A collaboration thread on a task: who said what, and when.
-- ------------------------------------------------------------
CREATE TABLE task_comments (
  comment_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id     INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  body        TEXT NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (task_id) REFERENCES tasks(task_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_task (task_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ANNOUNCEMENTS   (maps <- "Blogs")
-- Workspace-wide posts authored by admins/managers.
-- ------------------------------------------------------------
CREATE TABLE announcements (
  announcement_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(180) NOT NULL,
  slug         VARCHAR(200) NOT NULL UNIQUE,
  body         MEDIUMTEXT NOT NULL,
  author_id    INT UNSIGNED,
  status       ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at DATETIME DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_status (status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- APP SETTINGS   (maps <- "Settings")
-- Site-wide key/value config. Per-user prefs (theme, locale)
-- live on the users table.
-- ------------------------------------------------------------
CREATE TABLE app_settings (
  setting_key   VARCHAR(64) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- STICKY NOTES — per-user quick notes (personal corkboard)
-- ------------------------------------------------------------
CREATE TABLE sticky_notes (
  note_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  body       TEXT NOT NULL,
  color      VARCHAR(16) NOT NULL DEFAULT 'yellow',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- GOALS — per-user targets (progress computed live from tasks).
-- Achievements are derived from live data and need no table.
-- ------------------------------------------------------------
CREATE TABLE goals (
  goal_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(150) NOT NULL,
  metric     VARCHAR(20) NOT NULL DEFAULT 'tasks_done',   -- tasks_done | tasks_created
  target     INT UNSIGNED NOT NULL DEFAULT 5,
  period     VARCHAR(10) NOT NULL DEFAULT 'week',          -- week | month | all
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_user (user_id)
) ENGINE=InnoDB;

INSERT INTO app_settings (setting_key, setting_value) VALUES
  ('app_name',          'TaskNova'),
  ('default_theme',     'light'),
  ('default_locale',    'en'),
  ('registration_open', '1'),
  ('maintenance_mode',  '0');

-- ------------------------------------------------------------
-- Seed: default admin (password = "Admin@123", hashed below via PHP password_hash)
-- Run auth/seed_admin.php once instead of inserting a raw hash here.
-- ------------------------------------------------------------