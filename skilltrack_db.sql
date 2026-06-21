-- SkillTrack Portfolio Database
DROP DATABASE IF EXISTS skilltrack_portfolio;
CREATE DATABASE skilltrack_portfolio;
USE skilltrack_portfolio;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','principal','deputy_academics','assessment_officer','hod','trainer','trainee') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    mobile_number VARCHAR(15) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    admission_number VARCHAR(50) DEFAULT NULL,
    department VARCHAR(100) DEFAULT NULL,
    profile_image VARCHAR(500) DEFAULT NULL,
    bio TEXT,
    portfolio_visibility ENUM('public','private','link') DEFAULT 'public',
    is_approved BOOLEAN DEFAULT 0,
    is_active BOOLEAN DEFAULT 1,
    first_login BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE portfolio_pages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    parent_id INT DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    page_order INT DEFAULT 0,
    is_published BOOLEAN DEFAULT 1,
    show_in_nav BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES portfolio_pages(id) ON DELETE CASCADE
);

CREATE TABLE content_blocks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    page_id INT NOT NULL,
    block_type ENUM('text','image','video','embed','drive_file','gallery','divider','spacer','assessment') NOT NULL,
    content TEXT,
    settings JSON,
    block_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES portfolio_pages(id) ON DELETE CASCADE
);

CREATE TABLE assessments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trainer_id INT NOT NULL,
    unit_id INT DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    assessment_type ENUM('theory','practical','both') DEFAULT 'theory',
    max_score INT DEFAULT 100,
    passing_score INT DEFAULT 50,
    due_date DATE,
    is_public BOOLEAN DEFAULT 0,
    visible_to_officer BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE assessment_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    assessment_id INT NOT NULL,
    trainee_id INT NOT NULL,
    submission_text TEXT,
    file_path VARCHAR(500),
    score DECIMAL(5,2) DEFAULT NULL,
    grade VARCHAR(2) DEFAULT NULL,
    feedback TEXT,
    status ENUM('pending','submitted','graded') DEFAULT 'pending',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    graded_at TIMESTAMP NULL,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (trainee_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_submission (assessment_id, trainee_id)
);

CREATE TABLE assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trainer_id INT NOT NULL,
    trainee_id INT NOT NULL,
    hod_id INT NOT NULL,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active','inactive') DEFAULT 'active',
    FOREIGN KEY (trainer_id) REFERENCES users(id),
    FOREIGN KEY (trainee_id) REFERENCES users(id),
    FOREIGN KEY (hod_id) REFERENCES users(id),
    UNIQUE KEY unique_assignment (trainer_id, trainee_id)
);

CREATE TABLE comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    portfolio_user_id INT NOT NULL,
    commenter_id INT NOT NULL,
    comment_text TEXT NOT NULL,
    comment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (portfolio_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (commenter_id) REFERENCES users(id)
);

CREATE TABLE trainer_units (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trainer_id INT NOT NULL,
    unit_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(200) NOT NULL,
    unit_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_unit (trainer_id, unit_code)
);

CREATE TABLE system_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT DEFAULT NULL,
    action VARCHAR(200) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    log_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE registration_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    mobile_number VARCHAR(15),
    role_requested ENUM('trainer','trainee') NOT NULL,
    department VARCHAR(100),
    admission_number VARCHAR(50),
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_by INT DEFAULT NULL,
    processed_at TIMESTAMP NULL,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO system_settings (setting_key, setting_value) VALUES
('college_name', 'TVET College of Technology'),
('system_name', 'SkillTrack Portfolio'),
('system_version', '2.0.0'),
('allow_registration', '1'),
('require_approval', '1');

SET @hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

INSERT INTO users (username, password, role, full_name, mobile_number, email, department, is_approved, first_login) VALUES
('admin', @hash, 'admin', 'System Administrator', '+254700000001', 'admin@skilltrack.com', 'Administration', 1, 0),
('admin2', @hash, 'admin', 'Second Administrator', '+254700000002', 'admin2@skilltrack.com', 'Administration', 1, 1),
('principal', @hash, 'principal', 'Dr. James Maina', '+254700000003', 'principal@skilltrack.com', 'Administration', 1, 1),
('deputy_academics', @hash, 'deputy_academics', 'Prof. Sarah Wanjiku', '+254700000004', 'deputy@skilltrack.com', 'Academics', 1, 1),
('assessment_officer', @hash, 'assessment_officer', 'Mr. Peter Odhiambo', '+254700000005', 'assessment@skilltrack.com', 'Examinations', 1, 1),
('hod_engineering', @hash, 'hod', 'Dr. Sarah Wilson', '+254700000006', 'hod@skilltrack.com', 'Engineering', 1, 1),
('hod_business', @hash, 'hod', 'Mr. James Otieno', '+254700000007', 'hod_business@skilltrack.com', 'Business', 1, 1),
('trainer_john', @hash, 'trainer', 'John Mwangi', '+254700000008', 'trainer@skilltrack.com', 'Engineering', 1, 1),
('trainer_mary', @hash, 'trainer', 'Mary Atieno', '+254700000009', 'trainer_mary@skilltrack.com', 'Business', 1, 1),
('trainee_peter', @hash, 'trainee', 'Peter Omondi', '+254700000010', 'trainee@skilltrack.com', 'Engineering', 1, 1),
('trainee_grace', @hash, 'trainee', 'Grace Achieng', '+254700000011', 'trainee_grace@skilltrack.com', 'Business', 1, 1);

INSERT INTO assignments (trainer_id, trainee_id, hod_id) VALUES (8, 10, 6), (9, 11, 7);