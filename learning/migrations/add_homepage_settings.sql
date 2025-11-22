-- =====================================================
-- Homepage Management Settings Migration
-- Run this script to add homepage management settings
-- to your existing database
-- =====================================================

-- USE kaushaly_online_teach;
USE online_teach;


-- Insert new homepage management settings
-- Using INSERT IGNORE to avoid duplicates if settings already exist
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES
('contact_phone', '+977-9800000000', 'Contact phone number displayed on homepage'),
('contact_address', 'Kathmandu, Nepal', 'Physical address displayed on homepage'),
('hero_title', 'Learn Skills From Anywhere, Anytime', 'Main hero section title on homepage'),
('hero_subtitle', 'Join thousands of students learning new skills online with our comprehensive courses.', 'Hero section subtitle/description'),
('footer_about', 'Learn, Grow, Succeed with our comprehensive online learning platform', 'Footer about text'),
('facebook_url', '#', 'Facebook page URL'),
('twitter_url', '#', 'Twitter profile URL'),
('linkedin_url', '#', 'LinkedIn company page URL'),
('instagram_url', '#', 'Instagram profile URL');

-- Update contact_email if it's still the default
UPDATE system_settings 
SET setting_value = 'support@kaushalyaacademy.com' 
WHERE setting_key = 'contact_email' 
AND setting_value = 'admin@example.com';

-- Verify the settings were added
SELECT 'Homepage management settings added successfully!' as Status;

-- Show all homepage-related settings
SELECT setting_key, setting_value, description 
FROM system_settings 
WHERE setting_key IN (
    'site_name', 
    'site_description', 
    'contact_email', 
    'contact_phone', 
    'contact_address',
    'hero_title',
    'hero_subtitle',
    'footer_about',
    'facebook_url',
    'twitter_url',
    'linkedin_url',
    'instagram_url'
)
ORDER BY setting_key;
