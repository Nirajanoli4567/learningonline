-- =====================================================
-- Course Learning Outcomes Table and Migration
-- =====================================================

-- USE online_teach;

-- Create course_learning_outcomes table
CREATE TABLE IF NOT EXISTS course_learning_outcomes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default learning outcomes
INSERT INTO course_learning_outcomes (title, display_order) VALUES
('Complete understanding of the subject matter', 1),
('Hands-on practical projects and exercises', 2),
('Real-world applications and case studies', 3),
('Industry best practices and techniques', 4),
('Certificate upon successful completion', 5);

-- Verify the migration
SELECT 'Course learning outcomes table created successfully!' as Status;

-- Show all outcomes
SELECT * FROM course_learning_outcomes ORDER BY display_order;
