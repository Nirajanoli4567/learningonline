-- =====================================================
-- Categories Table and Migration
-- =====================================================

-- USE kaushaly_online_teach;
USE online_teach;

-- Create categories table
CREATE TABLE IF NOT EXISTS categories (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add category_id to courses table
ALTER TABLE courses 
ADD COLUMN category_id INT DEFAULT NULL AFTER description,
ADD INDEX idx_category_id (category_id),
ADD FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Insert default categories
INSERT INTO categories (name, slug, description, icon, color, display_order) VALUES
('Web Development', 'web-development', 'Learn HTML, CSS, JavaScript, and modern web frameworks', 'fas fa-code', '#3b82f6', 1),
('Data Science', 'data-science', 'Master data analysis, machine learning, and AI', 'fas fa-chart-line', '#8b5cf6', 2),
('Design', 'design', 'UI/UX design, graphic design, and creative tools', 'fas fa-palette', '#ec4899', 3),
('Marketing', 'marketing', 'Digital marketing, SEO, and social media strategies', 'fas fa-bullhorn', '#f59e0b', 4),
('Mobile Development', 'mobile-development', 'Build iOS and Android applications', 'fas fa-mobile-alt', '#10b981', 5),
('Programming', 'programming', 'General programming languages and concepts', 'fas fa-laptop-code', '#6366f1', 6),
('Business', 'business', 'Business management and entrepreneurship', 'fas fa-briefcase', '#ef4444', 7),
('Photography', 'photography', 'Photography techniques and photo editing', 'fas fa-camera', '#14b8a6', 8);

-- Update existing courses with categories based on title
UPDATE courses SET category_id = (SELECT id FROM categories WHERE slug = 'web-development') 
WHERE title LIKE '%web%' OR title LIKE '%html%' OR title LIKE '%css%' OR title LIKE '%javascript%';

UPDATE courses SET category_id = (SELECT id FROM categories WHERE slug = 'data-science') 
WHERE title LIKE '%data%' OR title LIKE '%python%' OR title LIKE '%machine%';

UPDATE courses SET category_id = (SELECT id FROM categories WHERE slug = 'design') 
WHERE title LIKE '%design%' OR title LIKE '%ui%' OR title LIKE '%ux%';

UPDATE courses SET category_id = (SELECT id FROM categories WHERE slug = 'marketing') 
WHERE title LIKE '%marketing%' OR title LIKE '%seo%';

UPDATE courses SET category_id = (SELECT id FROM categories WHERE slug = 'mobile-development') 
WHERE title LIKE '%mobile%' OR title LIKE '%app%';

-- Set default category for courses without one
UPDATE courses SET category_id = (SELECT id FROM categories WHERE slug = 'programming') 
WHERE category_id IS NULL;

-- Verify the migration
SELECT 'Categories table created and courses updated successfully!' as Status;

-- Show categories with course counts
SELECT 
    c.name,
    c.slug,
    c.icon,
    c.color,
    COUNT(co.id) as course_count,
    c.is_active
FROM categories c
LEFT JOIN courses co ON c.id = co.category_id
GROUP BY c.id
ORDER BY c.display_order;
