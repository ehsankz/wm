CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  national_id VARCHAR(20) NOT NULL UNIQUE,
  mobile VARCHAR(20) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('applicant','admin','reviewer') NOT NULL DEFAULT 'applicant',
  created_at DATETIME NOT NULL
);

CREATE TABLE profiles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  birth_date DATE NULL,
  degree VARCHAR(100) NULL,
  field_of_study VARCHAR(120) NULL,
  university VARCHAR(120) NULL,
  work_experience_years INT DEFAULT 0,
  mobile VARCHAR(20) NULL,
  email VARCHAR(150) NULL,
  address TEXT NULL,
  agreed_terms TINYINT(1) DEFAULT 0,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE indicators (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  category VARCHAR(50) NOT NULL,
  indicator_type VARCHAR(80) NOT NULL,
  title VARCHAR(255) NOT NULL,
  quantity INT DEFAULT 1,
  duplicate_hash CHAR(64) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE scores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  indicator_id INT NOT NULL,
  indicator_type VARCHAR(80) NOT NULL,
  auto_score DECIMAL(8,2) NOT NULL,
  manual_adjustment DECIMAL(8,2) DEFAULT 0,
  final_score DECIMAL(8,2) NOT NULL,
  updated_by INT NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (indicator_id) REFERENCES indicators(id) ON DELETE CASCADE
);

CREATE TABLE documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  indicator_id INT NULL,
  title VARCHAR(255) NOT NULL,
  document_type VARCHAR(100) NOT NULL,
  related_indicator VARCHAR(120) NULL,
  file_path VARCHAR(255) NOT NULL,
  file_mime VARCHAR(80) NOT NULL,
  file_size INT NOT NULL,
  approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
  uploaded_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (indicator_id) REFERENCES indicators(id) ON DELETE SET NULL
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  reviewer_id INT NOT NULL,
  comments TEXT NULL,
  stage_status VARCHAR(50) NOT NULL,
  final_status VARCHAR(50) NOT NULL,
  interview_result TEXT NULL,
  reviewed_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT NOT NULL,
  target_user_id INT NOT NULL,
  action_type VARCHAR(80) NOT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE CASCADE
);
