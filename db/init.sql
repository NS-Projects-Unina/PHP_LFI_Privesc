CREATE DATABASE IF NOT EXISTS app;
USE app;

CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Test users for the lab (admin/admin123, mario/mario123), bcrypt hashes only
INSERT INTO users (username, password_hash) VALUES
  ('admin', '$2b$10$69VL1zo3YRYUYP5z8RfSVutQ4b7V.dM8IY16LSQ4YHjh4l608TBXK'),
  ('mario', '$2b$10$rfV6m7Z34m7B8FocsWfvrOOBB.5lNZSyscspPNkd/PpwcP/JSQVx6');
