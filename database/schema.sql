-- Student Mental Health Monitoring System
-- MySQL/MariaDB Compatible Schema

CREATE DATABASE IF NOT EXISTS mental_health_db;
USE mental_health_db;

-- Users table (students, counselors, admins)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    student_id VARCHAR(20) UNIQUE,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Assessments table (PHQ-9, GAD-7 results)
CREATE TABLE IF NOT EXISTS assessments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    questionnaire_type VARCHAR(10) DEFAULT 'PHQ-9',
    score INT NOT NULL,
    answers TEXT,
    severity VARCHAR(30),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Messages table (student-counselor chat)
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Resources table
CREATE TABLE IF NOT EXISTS resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL,
    link VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sessions table (login tracking)
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    device VARCHAR(200),
    ip_address VARCHAR(45),
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- System config table
CREATE TABLE IF NOT EXISTS system_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(50) UNIQUE NOT NULL,
    config_value VARCHAR(255) NOT NULL
);

-- AI Alerts table (high-risk student alerts)
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    assessment_id INT NOT NULL,
    alert_type VARCHAR(20) NOT NULL,
    is_resolved TINYINT(1) DEFAULT 0,
    resolved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
);

-- Default config values
INSERT INTO system_config (config_key, config_value) VALUES
('system_name', 'Student Mental Health Support'),
('alert_threshold', '15'),
('session_timeout', '30'),
('max_login_attempts', '5');

-- Sample resources
INSERT INTO resources (title, description, category, link) VALUES
('Understanding Academic Stress', 'Learn about common stressors in university life and coping strategies.', 'Stress Management', '#'),
('Breathing Exercises Guide', 'Simple breathing techniques to reduce anxiety in 5 minutes.', 'Stress Management', '#'),
('Time Management for Students', 'Balance academics, social life, and self-care effectively.', 'Stress Management', '#'),
('Recognizing Signs of Depression', 'Key symptoms and when to seek professional help.', 'Anxiety & Depression', '#'),
('CBT Techniques for Anxiety', 'Cognitive behavioral therapy techniques you can practice.', 'Anxiety & Depression', '#'),
('Building a Support Network', 'How to create meaningful connections for emotional support.', 'Anxiety & Depression', '#'),
('Sleep Hygiene for Students', 'Improve your sleep quality with these evidence-based tips.', 'Self-Care', '#'),
('Mindfulness & Meditation', 'Introduction to mindfulness practices for mental well-being.', 'Self-Care', '#'),
('Physical Activity & Mental Health', 'How exercise improves mood and cognitive function.', 'Self-Care', '#'),
('Emergency Contacts', 'National and campus crisis hotlines available 24/7.', 'Crisis Resources', '#'),
('When to Seek Immediate Help', 'Signs that indicate you or someone needs urgent support.', 'Crisis Resources', '#');
