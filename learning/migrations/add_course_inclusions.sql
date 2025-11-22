-- =====================================================
-- Course Inclusions Table and Migration
-- =====================================================

-- USE online_teach;

-- Create course_inclusions table
CREATE TABLE IF NOT EXISTS course_inclusions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT '✓',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default course inclusions
INSERT INTO course_inclusions (title, icon, display_order) VALUES
('Lifetime access', '♾️', 1),
('Access on mobile & desktop', '📱', 2),
('Downloadable resources', '📄', 3),
('Certificate of completion', '🏆', 4),
('Student community access', '💬', 5);

-- Verify the migration
SELECT 'Course inclusions table created successfully!' as Status;

-- Show all inclusions
SELECT * FROM course_inclusions ORDER BY display_order;
