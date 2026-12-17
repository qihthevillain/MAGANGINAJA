CREATE TABLE users (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'user',
  phone VARCHAR(30) NULL,
  university VARCHAR(150) NULL,
  major VARCHAR(150) NULL,
  graduation_year INT NULL,
  bio TEXT NULL,
  avatar VARCHAR(100) NULL,
  cv_file VARCHAR(100) NULL,
  cv_original VARCHAR(190) NULL,
  cv_uploaded_at DATETIME NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE companies (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  industry VARCHAR(100) NULL,
  location VARCHAR(120) NULL,
  website VARCHAR(190) NULL,
  contact_name VARCHAR(120) NULL,
  contact_email VARCHAR(190) NULL,
  contact_phone VARCHAR(30) NULL,
  description TEXT NULL,
  logo VARCHAR(100) NULL,
  is_demo TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE internships (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  company_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  category VARCHAR(80) NOT NULL,
  location VARCHAR(120) NOT NULL,
  work_type VARCHAR(10) NOT NULL DEFAULT 'onsite',
  duration_months INT NOT NULL DEFAULT 3,
  deadline DATE NOT NULL,
  quota INT NOT NULL DEFAULT 1,
  description TEXT NOT NULL,
  responsibilities TEXT NULL,
  requirements TEXT NULL,
  benefits TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  is_demo TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_internships_status ON internships (status, deadline);
CREATE INDEX idx_internships_category ON internships (category);

CREATE TABLE applications (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  internship_id INT NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'menunggu_review',
  motivation TEXT NULL,
  cv_file VARCHAR(100) NOT NULL,
  cv_original VARCHAR(190) NOT NULL,
  portfolio_file VARCHAR(100) NULL,
  portfolio_original VARCHAR(190) NULL,
  extra_file VARCHAR(100) NULL,
  extra_original VARCHAR(190) NULL,
  admin_note TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (user_id, internship_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_applications_status ON applications (status);

CREATE TABLE application_history (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  application_id INT NOT NULL,
  status VARCHAR(30) NOT NULL,
  note VARCHAR(500) NULL,
  changed_by INT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_history_app ON application_history (application_id);

CREATE TABLE interviews (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  application_id INT NOT NULL,
  scheduled_at DATETIME NOT NULL,
  mode VARCHAR(10) NOT NULL DEFAULT 'online',
  location VARCHAR(255) NOT NULL,
  notes TEXT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'scheduled',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_interviews_time ON interviews (scheduled_at);

CREATE TABLE notifications (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  message VARCHAR(500) NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT NOT NULL DEFAULT 0,
  ref_key VARCHAR(120) NULL,
  created_at DATETIME NOT NULL,
  UNIQUE (user_id, ref_key),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_notif_user ON notifications (user_id, is_read);

CREATE TABLE login_attempts (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  ip VARCHAR(45) NOT NULL,
  email VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_attempts ON login_attempts (email, created_at);

CREATE TABLE activity_log (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(300) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings (
  skey VARCHAR(60) PRIMARY KEY,
  svalue TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
