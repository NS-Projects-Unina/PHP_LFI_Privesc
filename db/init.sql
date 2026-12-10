CREATE DATABASE IF NOT EXISTS app;
USE app;

CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'user',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (username, password_hash, role) VALUES
  ('admin',   '$2b$10$R6y/jBLjyovTfeUSPy4c6Ophwo0sNdzLLfV3qHeQ8FolJk7znBzQO', 'admin'),
  ('mario',   '$2b$10$v6TT7YVAfQFf.mjFcLOsf.GOqXiUng9IBpTxe9azlIt0j3asdqtom', 'user'),
  ('pentest', '$2b$10$9wr95YJe2kBsFXZ5cTyO..xSMQEEX0VNnvmWJRgbDfiNNViSL4q1y', 'user');

CREATE TABLE IF NOT EXISTS courses (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    code    VARCHAR(20)  UNIQUE NOT NULL,
    title   VARCHAR(120) NOT NULL,
    summary VARCHAR(255) NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS lessons (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    slug      VARCHAR(80)  UNIQUE NOT NULL,
    title     VARCHAR(120) NOT NULL,
    position  INT NOT NULL DEFAULT 1,
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

CREATE TABLE IF NOT EXISTS enrollments (
    user_id      INT NOT NULL,
    course_id    INT NOT NULL,
    completed    TINYINT NOT NULL DEFAULT 0,
    completed_at DATETIME NULL,
    PRIMARY KEY (user_id, course_id),
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

CREATE TABLE IF NOT EXISTS lesson_views (
    user_id   INT NOT NULL,
    lesson_id INT NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, lesson_id),
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (lesson_id) REFERENCES lessons(id)
);

INSERT INTO courses (code, title, summary) VALUES
  ('SAF',  'Workplace Safety',   'The basics of staying safe in the workplace.'),
  ('GDPR', 'Privacy and GDPR',   'How to handle personal data and what the GDPR asks of every employee.');

INSERT INTO lessons (course_id, slug, title, position) VALUES
  ((SELECT id FROM courses WHERE code='SAF'),  'safety-intro',  'Introduction to workplace safety', 1),
  ((SELECT id FROM courses WHERE code='SAF'),  'ppe',           'Personal protective equipment',    2),
  ((SELECT id FROM courses WHERE code='GDPR'), 'gdpr-basics',   'GDPR principles',                  1),
  ((SELECT id FROM courses WHERE code='GDPR'), 'personal-data', 'Handling personal data',           2);

INSERT INTO enrollments (user_id, course_id, completed, completed_at) VALUES
  ((SELECT id FROM users WHERE username='mario'),   (SELECT id FROM courses WHERE code='SAF'),  1, '2026-11-20 10:30:00'),
  ((SELECT id FROM users WHERE username='mario'),   (SELECT id FROM courses WHERE code='GDPR'), 0, NULL),
  ((SELECT id FROM users WHERE username='pentest'), (SELECT id FROM courses WHERE code='SAF'),  0, NULL);

  
