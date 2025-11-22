-- =====================================================
-- Complete Online Teaching Platform Database Schema
-- =====================================================

-- Create database
-- DROP DATABASE IF EXISTS kaushaly_online_teach;
-- CREATE DATABASE kaushaly_online_teach CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kaushaly_online_teach;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student', 'instructor') DEFAULT 'student',
    profile_photo VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    expertise VARCHAR(255) DEFAULT NULL,
    preferred_language VARCHAR(10) DEFAULT 'en',
    timezone VARCHAR(50) DEFAULT 'UTC',
    email_notifications TINYINT(1) DEFAULT 1,
    video_quality VARCHAR(20) DEFAULT 'auto',
    expiry_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_created_at (created_at)
);


-- =====================================================
-- CATEGORIES TABLE
-- =====================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    icon VARCHAR(100) DEFAULT 'fas fa-book',
    color VARCHAR(20) DEFAULT '#2575fc',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
);

-- =====================================================
-- HOMEPAGE FEATURES TABLE
-- =====================================================
CREATE TABLE homepage_features (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    icon VARCHAR(100) DEFAULT 'fas fa-star',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
);

-- =====================================================
-- COURSE INCLUSIONS TABLE
-- =====================================================
CREATE TABLE course_inclusions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT '✓',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
);

-- =====================================================
-- COURSE LEARNING OUTCOMES TABLE
-- =====================================================
CREATE TABLE course_learning_outcomes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
);

-- =====================================================
-- COURSES TABLE
-- =====================================================
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    category_id INT DEFAULT NULL,
    thumbnail VARCHAR(255) DEFAULT NULL,
    syllabus VARCHAR(255) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_by INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_category_id (category_id),
    INDEX idx_created_by (created_by),
    INDEX idx_active (is_active),
    INDEX idx_price (price)
);

-- =====================================================
-- LESSONS TABLE (for backward compatibility)
-- =====================================================
CREATE TABLE lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    video_url VARCHAR(255) DEFAULT NULL,
    content TEXT DEFAULT NULL,
    lesson_order INT DEFAULT 1,
    duration VARCHAR(20) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course_id (course_id),
    INDEX idx_order (lesson_order),
    INDEX idx_active (is_active)
);

-- =====================================================
-- VIDEOS TABLE (enhanced video management)
-- =====================================================
CREATE TABLE videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    youtube_url VARCHAR(255) DEFAULT NULL,
    video_url VARCHAR(255) DEFAULT NULL,
    thumbnail_url VARCHAR(255) DEFAULT NULL,
    duration VARCHAR(20) DEFAULT NULL,
    video_order INT DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_course_id (course_id),
    INDEX idx_order (video_order),
    INDEX idx_active (is_active),
    INDEX idx_created_by (created_by)
);

-- =====================================================
-- ENROLLMENTS TABLE
-- =====================================================
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    progress DECIMAL(5,2) DEFAULT 0.00,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (user_id, course_id),
    INDEX idx_user_id (user_id),
    INDEX idx_course_id (course_id),
    INDEX idx_enrolled_at (enrolled_at)
);

-- =====================================================
-- PAYMENTS TABLE
-- =====================================================
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT NULL,
    transaction_id VARCHAR(100) DEFAULT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_course_id (course_id),
    INDEX idx_status (status),
    INDEX idx_payment_date (payment_date)
);

-- =====================================================
-- VIDEO PROGRESS TABLE
-- =====================================================
CREATE TABLE video_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    watched_percentage DECIMAL(5,2) DEFAULT 0.00,
    completed TINYINT(1) DEFAULT 0,
    last_watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    total_watch_time INT DEFAULT 0, -- in seconds
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_video (user_id, video_id),
    INDEX idx_user_id (user_id),
    INDEX idx_video_id (video_id),
    INDEX idx_completed (completed)
);

-- =====================================================
-- USER COURSES TABLE (for quick access)
-- =====================================================
CREATE TABLE user_courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_course (user_id, course_id),
    INDEX idx_user_id (user_id),
    INDEX idx_course_id (course_id)
);

-- =====================================================
-- SYSTEM SETTINGS TABLE
-- =====================================================
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT DEFAULT NULL,
    description TEXT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT DEFAULT NULL,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_setting_key (setting_key)
);

-- =====================================================
-- ACTIVITY LOGS TABLE
-- =====================================================
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50) DEFAULT NULL,
    record_id INT DEFAULT NULL,
    old_values JSON DEFAULT NULL,
    new_values JSON DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- NOTIFICATIONS TABLE
-- =====================================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    related_table VARCHAR(50) DEFAULT NULL,
    related_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- INSERT SAMPLE DATA
-- =====================================================

-- Insert Admin and Sample Users (password for all: "password")
INSERT INTO users (name, email, password_hash, role, profile_photo, created_at) VALUES
('System Administrator', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, NOW()),
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', NULL, NOW()),
('Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', NULL, NOW()),
('Dr. Michael Johnson', 'instructor@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'instructor', NULL, NOW()),
('Sarah Wilson', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', NULL, NOW());

-- Insert Categories
INSERT INTO categories (name, slug, description, icon, color, display_order) VALUES
('Web Development', 'web-development', 'Learn HTML, CSS, JavaScript, and modern web frameworks', 'fas fa-code', '#3b82f6', 1),
('Data Science', 'data-science', 'Master data analysis, machine learning, and AI', 'fas fa-chart-line', '#8b5cf6', 2),
('Design', 'design', 'UI/UX design, graphic design, and creative tools', 'fas fa-palette', '#ec4899', 3),
('Marketing', 'marketing', 'Digital marketing, SEO, and social media strategies', 'fas fa-bullhorn', '#f59e0b', 4),
('Mobile Development', 'mobile-development', 'Build iOS and Android applications', 'fas fa-mobile-alt', '#10b981', 5),
('Programming', 'programming', 'General programming languages and concepts', 'fas fa-laptop-code', '#6366f1', 6),
('Business', 'business', 'Business management and entrepreneurship', 'fas fa-briefcase', '#ef4444', 7),
('Photography', 'photography', 'Photography techniques and photo editing', 'fas fa-camera', '#14b8a6', 8);

-- Insert Homepage Features
INSERT INTO homepage_features (title, description, icon, display_order) VALUES
('Expert Instructors', 'Learn from industry professionals with years of experience', 'fas fa-chalkboard-teacher', 1),
('Hands-on Projects', 'Build real-world projects and create an impressive portfolio', 'fas fa-laptop-code', 2),
('Certificates', 'Earn recognized certificates to boost your career', 'fas fa-certificate', 3),
('Community', 'Join a community of learners and get support', 'fas fa-users', 4),
('Learn Anywhere', 'Access courses on any device, anytime, anywhere', 'fas fa-mobile-alt', 5),
('Track Progress', 'Monitor your learning with detailed analytics', 'fas fa-chart-line', 6);

-- Insert Course Inclusions
INSERT INTO course_inclusions (title, icon, display_order) VALUES
('Lifetime access', '♾️', 1),
('Access on mobile & desktop', '📱', 2),
('Downloadable resources', '📄', 3),
('Certificate of completion', '🏆', 4),
('Student community access', '💬', 5);

-- Insert Course Learning Outcomes
INSERT INTO course_learning_outcomes (title, display_order) VALUES
('Complete understanding of the subject matter', 1),
('Hands-on practical projects and exercises', 2),
('Real-world applications and case studies', 3),
('Industry best practices and techniques', 4),
('Certificate upon successful completion', 5);

-- Insert Sample Courses (with category_id)
INSERT INTO courses (title, description, category_id, thumbnail, price, created_by, created_at) VALUES
('Web Development Bootcamp', 'Complete web development course covering HTML, CSS, JavaScript, PHP, and modern frameworks. Learn to build responsive, dynamic websites from scratch.', 1, 'uploads/webdev.jpg', 49.99, 4, NOW()),
('Data Science with Python', 'Comprehensive data science course covering Python programming, data analysis, visualization, machine learning, and statistical modeling.', 2, 'uploads/datasci.jpg', 59.99, 4, NOW()),
('UI/UX Design Fundamentals', 'Master the principles of user interface and user experience design. Learn design thinking, prototyping, and industry-standard tools like Figma.', 3, 'uploads/design.jpg', 39.99, 4, NOW()),
('Digital Marketing Mastery', 'Complete digital marketing course covering SEO, social media marketing, content marketing, PPC advertising, and analytics.', 4, 'uploads/marketing.jpg', 44.99, 4, NOW()),
('Mobile App Development', 'Learn to build native and cross-platform mobile applications using React Native and Flutter frameworks.', 5, 'uploads/mobile.jpg', 54.99, 4, NOW());

-- Insert Sample Lessons (backward compatibility)
INSERT INTO lessons (course_id, title, video_url, content, lesson_order, duration) VALUES
-- Web Development Course
(1, 'Introduction to HTML', 'https://youtube.com/embed/sample1', 'Learn the basics of HTML structure, elements, and semantic markup.', 1, '25:30'),
(1, 'CSS Fundamentals', 'https://youtube.com/embed/sample2', 'Master CSS styling, selectors, layout techniques, and responsive design.', 2, '32:15'),
(1, 'JavaScript Essentials', 'https://youtube.com/embed/sample3', 'Understanding JavaScript syntax, DOM manipulation, and event handling.', 3, '45:20'),
(1, 'PHP Backend Development', 'https://youtube.com/embed/sample4', 'Server-side programming with PHP, databases, and API development.', 4, '38:45'),

-- Data Science Course
(2, 'Python Programming Basics', 'https://youtube.com/embed/sample5', 'Introduction to Python programming language and development environment.', 1, '30:25'),
(2, 'Data Analysis with Pandas', 'https://youtube.com/embed/sample6', 'Learn data manipulation and analysis using the Pandas library.', 2, '42:10'),
(2, 'Data Visualization', 'https://youtube.com/embed/sample7', 'Create compelling visualizations with Matplotlib and Seaborn.', 3, '35:55'),
(2, 'Machine Learning Fundamentals', 'https://youtube.com/embed/sample8', 'Introduction to machine learning algorithms and scikit-learn.', 4, '50:30'),

-- UI/UX Design Course
(3, 'Design Thinking Process', 'https://youtube.com/embed/sample9', 'Understanding user-centered design methodology and process.', 1, '28:40'),
(3, 'Wireframing and Prototyping', 'https://youtube.com/embed/sample10', 'Learn to create wireframes and interactive prototypes.', 2, '36:15'),
(3, 'Visual Design Principles', 'https://youtube.com/embed/sample11', 'Master color theory, typography, and visual hierarchy.', 3, '33:20'),
(3, 'Figma Mastery', 'https://youtube.com/embed/sample12', 'Advanced Figma techniques for professional design workflows.', 4, '41:50');

-- Insert Sample Videos (enhanced video table)
INSERT INTO videos (course_id, title, description, youtube_url, duration, video_order, created_by, thumbnail_url) VALUES
-- Web Development Course Videos
(1, 'HTML Document Structure', 'Learn how to create proper HTML document structure with semantic elements.', 'https://youtube.com/watch?v=sample1', '25:30', 1, 4, 'https://img.youtube.com/vi/sample1/maxresdefault.jpg'),
(1, 'Advanced CSS Techniques', 'Explore advanced CSS features including Grid, Flexbox, and animations.', 'https://youtube.com/watch?v=sample2', '32:15', 2, 4, 'https://img.youtube.com/vi/sample2/maxresdefault.jpg'),
(1, 'JavaScript DOM Manipulation', 'Master dynamic web page interactions using JavaScript DOM methods.', 'https://youtube.com/watch?v=sample3', '45:20', 3, 4, 'https://img.youtube.com/vi/sample3/maxresdefault.jpg'),

-- Data Science Course Videos
(2, 'Setting Up Python Environment', 'Complete guide to installing Python, pip, and essential libraries.', 'https://youtube.com/watch?v=sample4', '20:45', 1, 4, 'https://img.youtube.com/vi/sample4/maxresdefault.jpg'),
(2, 'Pandas Data Structures', 'Deep dive into DataFrames and Series for data manipulation.', 'https://youtube.com/watch?v=sample5', '38:30', 2, 4, 'https://img.youtube.com/vi/sample5/maxresdefault.jpg'),

-- UI/UX Design Course Videos
(3, 'User Research Methods', 'Learn various techniques for understanding user needs and behaviors.', 'https://youtube.com/watch?v=sample6', '28:15', 1, 4, 'https://img.youtube.com/vi/sample6/maxresdefault.jpg'),
(3, 'Creating User Personas', 'Step-by-step guide to developing accurate user personas.', 'https://youtube.com/watch?v=sample7', '22:40', 2, 4, 'https://img.youtube.com/vi/sample7/maxresdefault.jpg');

-- Insert Sample Enrollments
INSERT INTO enrollments (user_id, course_id, progress, enrolled_at) VALUES
(2, 1, 45.50, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(2, 2, 23.75, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 1, 78.25, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 3, 56.80, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5, 2, 12.30, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(5, 4, 89.50, DATE_SUB(NOW(), INTERVAL 25 DAY));

-- Insert Sample Payments
INSERT INTO payments (user_id, course_id, amount, status, payment_method, transaction_id, completed_at) VALUES
(2, 1, 49.99, 'completed', 'credit_card', 'txn_001_49991234', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(2, 2, 59.99, 'completed', 'paypal', 'pp_002_59995678', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 1, 49.99, 'completed', 'credit_card', 'txn_003_49999012', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 3, 39.99, 'completed', 'credit_card', 'txn_004_39993456', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5, 2, 59.99, 'pending', NULL, NULL, NULL),
(5, 4, 44.99, 'completed', 'paypal', 'pp_005_44997890', DATE_SUB(NOW(), INTERVAL 25 DAY));

-- Insert Sample Video Progress
INSERT INTO video_progress (user_id, video_id, watched_percentage, completed, total_watch_time) VALUES
(2, 1, 100.00, 1, 1530),  -- 25:30 in seconds
(2, 2, 75.50, 0, 1463),   -- Partial watch
(2, 3, 45.20, 0, 1228),   -- Partial watch
(3, 1, 100.00, 1, 1530),
(3, 2, 100.00, 1, 1935),  -- 32:15 in seconds
(3, 6, 68.30, 0, 1155),   -- UI/UX course progress
(5, 4, 100.00, 1, 1245);  -- Data Science progress

-- Insert User-Course Relationships
INSERT INTO user_courses (user_id, course_id) VALUES
(2, 1), (2, 2),
(3, 1), (3, 3),
(5, 2), (5, 4);

-- Insert System Settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('site_name', 'Kaushalya Academy', 'The name of the learning management system'),
('site_description', 'Learn, Grow, Succeed with our comprehensive online learning platform', 'Site description for meta tags'),
('contact_email', 'support@kaushalyaacademy.com', 'Main contact email for the platform'),
('contact_phone', '+977-9800000000', 'Contact phone number displayed on homepage'),
('contact_address', 'Kathmandu, Nepal', 'Physical address displayed on homepage'),
('hero_title', 'Learn Skills From Anywhere, Anytime', 'Main hero section title on homepage'),
('hero_subtitle', 'Join thousands of students learning new skills online with our comprehensive courses.', 'Hero section subtitle/description'),
('footer_about', 'Learn, Grow, Succeed with our comprehensive online learning platform', 'Footer about text'),
('facebook_url', '#', 'Facebook page URL'),
('twitter_url', '#', 'Twitter profile URL'),
('linkedin_url', '#', 'LinkedIn company page URL'),
('instagram_url', '#', 'Instagram profile URL'),
('max_file_size', '5', 'Maximum file upload size in MB'),
('default_video_quality', 'auto', 'Default video quality setting for new users'),
('enable_notifications', '1', 'Enable email notifications system-wide'),
('payment_currency', 'USD', 'Default currency for payments'),
('course_completion_threshold', '80', 'Percentage required to mark course as completed');

-- Insert Sample Notifications
INSERT INTO notifications (user_id, title, message, type, related_table, related_id) VALUES
(2, 'Course Enrollment Successful', 'You have successfully enrolled in Web Development Bootcamp', 'success', 'courses', 1),
(2, 'New Lesson Available', 'A new lesson has been added to your Data Science course', 'info', 'lessons', 5),
(3, 'Course Nearly Complete', 'You are 78% through the Web Development Bootcamp!', 'success', 'courses', 1),
(5, 'Payment Pending', 'Your payment for Data Science with Python is still pending', 'warning', 'payments', 5);

-- =====================================================
-- CREATE USEFUL VIEWS
-- =====================================================

-- View for course statistics
CREATE VIEW course_stats AS
SELECT 
    c.id,
    c.title,
    c.price,
    COUNT(e.id) as total_enrollments,
    COUNT(CASE WHEN e.progress >= 80 THEN 1 END) as completed_enrollments,
    AVG(e.progress) as avg_progress,
    SUM(p.amount) as total_revenue,
    COUNT(v.id) as total_videos,
    COUNT(l.id) as total_lessons
FROM courses c
LEFT JOIN enrollments e ON c.id = e.course_id
LEFT JOIN payments p ON c.id = p.course_id AND p.status = 'completed'
LEFT JOIN videos v ON c.id = v.course_id
LEFT JOIN lessons l ON c.id = l.course_id
GROUP BY c.id, c.title, c.price;

-- View for user progress summary
CREATE VIEW user_progress_summary AS
SELECT 
    u.id as user_id,
    u.name,
    u.email,
    COUNT(e.id) as enrolled_courses,
    COUNT(CASE WHEN e.progress >= 80 THEN 1 END) as completed_courses,
    AVG(e.progress) as avg_progress,
    SUM(p.amount) as total_spent
FROM users u
LEFT JOIN enrollments e ON u.id = e.user_id
LEFT JOIN payments p ON u.id = p.user_id AND p.status = 'completed'
WHERE u.role = 'student'
GROUP BY u.id, u.name, u.email;

-- =====================================================
-- CREATE STORED PROCEDURES
-- =====================================================

DELIMITER //

-- Procedure to enroll user in course
CREATE PROCEDURE EnrollUserInCourse(
    IN p_user_id INT,
    IN p_course_id INT,
    OUT p_result VARCHAR(100)
)
BEGIN
    DECLARE v_count INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION 
    BEGIN
        ROLLBACK;
        SET p_result = 'ERROR: Failed to enroll user';
    END;
    
    START TRANSACTION;
    
    -- Check if already enrolled
    SELECT COUNT(*) INTO v_count 
    FROM enrollments 
    WHERE user_id = p_user_id AND course_id = p_course_id;
    
    IF v_count > 0 THEN
        SET p_result = 'ERROR: User already enrolled';
        ROLLBACK;
    ELSE
        -- Insert enrollment
        INSERT INTO enrollments (user_id, course_id) VALUES (p_user_id, p_course_id);
        -- Insert user_courses relationship
        INSERT INTO user_courses (user_id, course_id) VALUES (p_user_id, p_course_id);
        SET p_result = 'SUCCESS: User enrolled successfully';
        COMMIT;
    END IF;
END //

-- Procedure to update video progress
CREATE PROCEDURE UpdateVideoProgress(
    IN p_user_id INT,
    IN p_video_id INT,
    IN p_watched_percentage DECIMAL(5,2),
    IN p_watch_time INT
)
BEGIN
    DECLARE v_completed TINYINT DEFAULT 0;
    
    -- Mark as completed if watched >= 90%
    IF p_watched_percentage >= 90.00 THEN
        SET v_completed = 1;
    END IF;
    
    INSERT INTO video_progress (user_id, video_id, watched_percentage, completed, total_watch_time)
    VALUES (p_user_id, p_video_id, p_watched_percentage, v_completed, p_watch_time)
    ON DUPLICATE KEY UPDATE 
        watched_percentage = GREATEST(watched_percentage, p_watched_percentage),
        completed = GREATEST(completed, v_completed),
        total_watch_time = p_watch_time,
        last_watched_at = NOW();
END //

DELIMITER ;

-- =====================================================
-- CREATE INDEXES FOR PERFORMANCE
-- =====================================================

-- Additional performance indexes
CREATE INDEX idx_users_role_created ON users(role, created_at);
CREATE INDEX idx_courses_price_active ON courses(price, is_active);
CREATE INDEX idx_enrollments_user_progress ON enrollments(user_id, progress);
CREATE INDEX idx_payments_status_date ON payments(status, payment_date);
CREATE INDEX idx_videos_course_order ON videos(course_id, video_order, is_active);

-- =====================================================
-- GRANT PERMISSIONS (if needed)
-- =====================================================
-- GRANT ALL PRIVILEGES ON kaushaly_online_teach.* TO 'your_username'@'localhost';
-- FLUSH PRIVILEGES;

-- =====================================================
-- DATABASE SETUP COMPLETE
-- =====================================================

SELECT 'Database setup completed successfully!' as status;

-- =====================================================
-- NOTICES TABLE - Add to existing database
-- =====================================================

-- Create notices table
CREATE TABLE notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    course_id INT DEFAULT NULL, -- NULL means notice is for all courses
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    is_active TINYINT(1) DEFAULT 1,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_course_id (course_id),
    INDEX idx_priority (priority),
    INDEX idx_active (is_active),
    INDEX idx_created_at (created_at),
    INDEX idx_expires_at (expires_at)
);

-- Create notice read status table
CREATE TABLE notice_read_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    notice_id INT NOT NULL,
    user_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (notice_id) REFERENCES notices(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_notice_user (notice_id, user_id),
    INDEX idx_notice_id (notice_id),
    INDEX idx_user_id (user_id)
);

-- Insert sample notices
INSERT INTO notices (title, content, course_id, priority, created_by) VALUES
('Welcome to Web Development Bootcamp', 'Welcome to the Web Development Bootcamp! This course will take you through the fundamentals of HTML, CSS, JavaScript, and PHP. Make sure to watch the videos in order and complete all assignments.', 1, 'high', 4),
('Assignment Deadline Extended', 'Due to popular request, the deadline for the JavaScript project has been extended to next Friday. Please submit your assignments on time.', 1, 'medium', 4),
('New Video Added - Advanced CSS', 'A new video on Advanced CSS Techniques has been added to the course. Check it out in the video section!', 1, 'low', 4),
('Data Science Course Update', 'We have added new datasets for practice. You can find them in the course materials section. Happy learning!', 2, 'medium', 4),
('Important: Python Environment Setup', 'Please make sure you have Python 3.8+ installed before proceeding with the next lessons. Installation guide is available in the resources.', 2, 'high', 4),
('UI/UX Design Workshop', 'Join our live workshop on Figma basics this Saturday at 2 PM. Registration link will be shared via email.', 3, 'urgent', 4),
('Course Completion Certificates', 'Certificates will be issued automatically once you complete 90% of the course content. Keep up the good work!', NULL, 'low', 4),
('System Maintenance Notice', 'The platform will be under maintenance this Sunday from 2 AM to 4 AM. Please plan your study schedule accordingly.', NULL, 'medium', 1);

-- Create view for student notices
CREATE VIEW student_notices AS
SELECT 
    n.*,
    c.title as course_title,
    u.name as created_by_name,
    nrs.read_at as read_by_user,
    CASE 
        WHEN nrs.read_at IS NOT NULL THEN 1 
        ELSE 0 
    END as is_read
FROM notices n
LEFT JOIN courses c ON n.course_id = c.id
LEFT JOIN users u ON n.created_by = u.id
LEFT JOIN notice_read_status nrs ON n.id = nrs.notice_id
WHERE n.is_active = 1 
AND (n.expires_at IS NULL OR n.expires_at > NOW());

-- Stored procedure to mark notice as read
DELIMITER //
CREATE PROCEDURE MarkNoticeAsRead(
    IN p_notice_id INT,
    IN p_user_id INT
)
BEGIN
    INSERT INTO notice_read_status (notice_id, user_id)
    VALUES (p_notice_id, p_user_id)
    ON DUPLICATE KEY UPDATE read_at = NOW();
END //
DELIMITER ;


-- Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables if they exist
DROP TABLE IF EXISTS notice_read_status;
DROP TABLE IF EXISTS notices;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- Create notices table
CREATE TABLE notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    course_id INT DEFAULT NULL,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    is_active TINYINT(1) DEFAULT 1,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_course_id (course_id),
    INDEX idx_priority (priority),
    INDEX idx_active (is_active),
    INDEX idx_created_at (created_at),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create notice_read_status table
CREATE TABLE notice_read_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    notice_id INT NOT NULL,
    user_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_notice_user (notice_id, user_id),
    INDEX idx_notice_id (notice_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample notices
INSERT INTO notices (title, content, course_id, priority, created_by) VALUES
('Welcome to Web Development Bootcamp', 'Welcome to the Web Development Bootcamp! This course will take you through the fundamentals of HTML, CSS, JavaScript, and PHP. Make sure to watch the videos in order and complete all assignments.', 1, 'high', 1),
('Assignment Deadline Extended', 'Due to popular request, the deadline for the JavaScript project has been extended to next Friday. Please submit your assignments on time.', 1, 'medium', 1),
('New Video Added - Advanced CSS', 'A new video on Advanced CSS Techniques has been added to the course. Check it out in the video section!', 1, 'low', 1),
('Data Science Course Update', 'We have added new datasets for practice. You can find them in the course materials section. Happy learning!', 2, 'medium', 1),
('Important: Python Environment Setup', 'Please make sure you have Python 3.8+ installed before proceeding with the next lessons. Installation guide is available in the resources.', 2, 'high', 1),
('Course Completion Certificates', 'Certificates will be issued automatically once you complete 90% of the course content. Keep up the good work!', NULL, 'low', 1),
('System Maintenance Notice', 'The platform will be under maintenance this Sunday from 2 AM to 4 AM. Please plan your study schedule accordingly.', NULL, 'medium', 1),
('Platform Update - New Features', 'We have added new features including progress tracking and interactive quizzes. Check them out!', NULL, 'urgent', 1);

SELECT 'Success! Tables created and sample data inserted.' as Status;

-- Add preview_video_url column to courses table
ALTER TABLE courses 
ADD COLUMN preview_video_url VARCHAR(255) DEFAULT NULL AFTER thumbnail,
ADD INDEX idx_preview_video (preview_video_url);

-- Optional: Update existing courses with their first video as preview
UPDATE courses c
LEFT JOIN (
    SELECT course_id, youtube_url, 
           ROW_NUMBER() OVER (PARTITION BY course_id ORDER BY video_order ASC) as rn
    FROM videos 
    WHERE is_active = 1
) v ON c.id = v.course_id AND v.rn = 1
SET c.preview_video_url = v.youtube_url
WHERE c.preview_video_url IS NULL AND v.youtube_url IS NOT NULL;

-- Create testimonials table
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `avatar` varchar(500) DEFAULT NULL,
  `rating` int(1) DEFAULT 5,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample testimonials
INSERT INTO `testimonials` (`name`, `position`, `message`, `rating`, `is_active`, `display_order`) VALUES
('Sarah Johnson', 'Web Developer at Google', 'This platform completely transformed my career! The courses are well-structured and the instructors are incredibly knowledgeable.', 5, 1, 1),
('Michael Chen', 'Data Scientist', 'The quality of content here is outstanding. The data science courses helped me transition into a new career path.', 5, 1, 2),
('Emily Rodriguez', 'UX/UI Designer', 'As a designer, I appreciate the attention to detail in every course. I have learned skills that I use every single day.', 5, 1, 3);

-- Create contacts table
-- Create contacts table
CREATE TABLE IF NOT EXISTS `contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `subject` varchar(500) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read') DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add some sample data (optional - for testing)
INSERT INTO `contacts` (`name`, `email`, `phone`, `subject`, `message`, `status`, `created_at`) VALUES
('John Doe', 'john@example.com', '+1234567890', 'Inquiry about Web Development Course', 'Hi, I would like to know more about the web development course. What are the prerequisites?', 'unread', NOW()),
('Jane Smith', 'jane@example.com', '+0987654321', 'Course Pricing Question', 'Can you provide information about bulk pricing for corporate training?', 'read', NOW() - INTERVAL 1 DAY),
('Mike Johnson', 'mike@example.com', NULL, 'Technical Support', 'I am having trouble accessing my enrolled courses. Can you help?', 'unread', NOW() - INTERVAL 2 DAY);