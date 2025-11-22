-- =====================================================
-- Homepage Features Table and Migration
-- =====================================================

-- USE online_teach;

-- Create homepage_features table
CREATE TABLE IF NOT EXISTS homepage_features (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default features
INSERT INTO homepage_features (title, description, icon, display_order) VALUES
('Expert Instructors', 'Learn from industry professionals with years of experience', 'fas fa-chalkboard-teacher', 1),
('Hands-on Projects', 'Build real-world projects and create an impressive portfolio', 'fas fa-laptop-code', 2),
('Certificates', 'Earn recognized certificates to boost your career', 'fas fa-certificate', 3),
('Community', 'Join a community of learners and get support', 'fas fa-users', 4),
('Learn Anywhere', 'Access courses on any device, anytime, anywhere', 'fas fa-mobile-alt', 5),
('Track Progress', 'Monitor your learning with detailed analytics', 'fas fa-chart-line', 6);

-- Verify the migration
SELECT 'Homepage features table created successfully!' as Status;

-- Show all features
SELECT * FROM homepage_features ORDER BY display_order;
