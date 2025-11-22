<?php
session_start();
require "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        $updated_count = 0;
        
        // Update system settings
        $settings_to_update = [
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
        ];
        
        foreach ($settings_to_update as $key) {
            // Only update if the field is set AND not empty (or if it's a URL field, allow empty to clear it)
            if (isset($_POST[$key]) && (trim($_POST[$key]) !== '' || strpos($key, '_url') !== false)) {
                $value = $conn->real_escape_string(trim($_POST[$key]));
                $check = $conn->query("SELECT id FROM system_settings WHERE setting_key = '$key'");
                
                if ($check->num_rows > 0) {
                    $conn->query("UPDATE system_settings SET setting_value = '$value', updated_by = {$_SESSION['user_id']} WHERE setting_key = '$key'");
                } else {
                    $conn->query("INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES ('$key', '$value', {$_SESSION['user_id']})");
                }
                $updated_count++;
            }
        }
        
        if ($updated_count > 0) {
            $success_message = "Successfully updated $updated_count setting(s)!";
        } else {
            $error_message = "No changes were made. Please fill at least one field.";
        }
    }
}

// Fetch current settings
$settings = [];
$settings_query = $conn->query("SELECT setting_key, setting_value FROM system_settings");
if ($settings_query) {
    while ($row = $settings_query->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Set defaults if not exists
$defaults = [
    'site_name' => 'Kaushalya Academy',
    'site_description' => 'Learn, Grow, Succeed with our comprehensive online learning platform',
    'contact_email' => 'support@kaushalyaacademy.com',
    'contact_phone' => '+977-9800000000',
    'contact_address' => 'Kathmandu, Nepal',
    'hero_title' => 'Learn Skills From Anywhere, Anytime',
    'hero_subtitle' => 'Join thousands of students learning new skills online with our comprehensive courses.',
    'footer_about' => 'Learn, Grow, Succeed with our comprehensive online learning platform',
    'facebook_url' => '#',
    'twitter_url' => '#',
    'linkedin_url' => '#',
    'instagram_url' => '#'
];

foreach ($defaults as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage Management - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2575fc;
            --secondary: #6a11cb;
            --success: #10b981;
            --danger: #ef4444;
            --light: #f4f6f9;
            --dark: #2c3e50;
            --white: #ffffff;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light);
            color: var(--dark);
        }
        
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 25px;
        }
        
        h1 {
            color: var(--dark);
            margin-bottom: 30px;
            font-size: 2rem;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .section-card {
            background: var(--white);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .section-card h2 {
            color: var(--primary);
            margin-bottom: 20px;
            font-size: 1.5rem;
            border-bottom: 2px solid var(--light);
            padding-bottom: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--dark);
        }
        
        .form-group input,
        .form-group textarea {
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 117, 252, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(37, 117, 252, 0.3);
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .quick-link-card {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .quick-link-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .quick-link-card h3 {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        
        .quick-link-card p {
            font-size: 0.85rem;
            opacity: 0.9;
        }
        
        .info-box {
            background: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .info-box p {
            color: #1e40af;
            font-size: 0.9rem;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <?php include "navbarside.php"; ?>
    
    <div class="main-content">
        <h1>🏠 Homepage Content Management</h1>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?= $success_message ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?= $error_message ?></div>
        <?php endif; ?>
        
        <div class="info-box">
            <p><strong>ℹ️ Information:</strong> You can update individual fields or multiple fields at once. Leave fields empty to keep their current values. Changes are reflected on the homepage immediately.</p>
        </div>
        
        <div class="quick-links">
            <a href="Testimonial.php" class="quick-link-card">
                <h3>💬 Testimonials</h3>
                <p>Manage customer reviews</p>
            </a>
            <a href="Contact.php" class="quick-link-card">
                <h3>📧 Contact Messages</h3>
                <p>View contact submissions</p>
            </a>
            <a href="index.php" target="_blank" class="quick-link-card">
                <h3>👁️ Preview Homepage</h3>
                <p>View live homepage</p>
            </a>
        </div>
        
        <form method="POST" action="">
            <!-- General Site Settings -->
            <div class="section-card">
                <h2>🌐 General Site Settings</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" name="site_name" value="<?= htmlspecialchars($settings['site_name']) ?>" placeholder="Leave empty to keep current value">
                    </div>
                    <div class="form-group">
                        <label for="contact_email">Contact Email</label>
                        <input type="email" id="contact_email" name="contact_email" value="<?= htmlspecialchars($settings['contact_email']) ?>" placeholder="Leave empty to keep current value">
                    </div>
                </div>
                <div class="form-group">
                    <label for="site_description">Site Description</label>
                    <textarea id="site_description" name="site_description" placeholder="Leave empty to keep current value"><?= htmlspecialchars($settings['site_description']) ?></textarea>
                </div>
            </div>
            
            <!-- Hero Section -->
            <div class="section-card">
                <h2>🎯 Hero Section</h2>
                <div class="form-group">
                    <label for="hero_title">Hero Title</label>
                    <input type="text" id="hero_title" name="hero_title" value="<?= htmlspecialchars($settings['hero_title']) ?>" placeholder="Leave empty to keep current value">
                </div>
                <div class="form-group">
                    <label for="hero_subtitle">Hero Subtitle</label>
                    <textarea id="hero_subtitle" name="hero_subtitle" placeholder="Leave empty to keep current value"><?= htmlspecialchars($settings['hero_subtitle']) ?></textarea>
                </div>
            </div>
            
            <!-- Contact Information -->
            <div class="section-card">
                <h2>📞 Contact Information</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="contact_phone">Phone Number</label>
                        <input type="text" id="contact_phone" name="contact_phone" value="<?= htmlspecialchars($settings['contact_phone']) ?>" placeholder="Leave empty to keep current value">
                    </div>
                    <div class="form-group">
                        <label for="contact_address">Address</label>
                        <input type="text" id="contact_address" name="contact_address" value="<?= htmlspecialchars($settings['contact_address']) ?>" placeholder="Leave empty to keep current value">
                    </div>
                </div>
            </div>
            
            <!-- Footer Settings -->
            <div class="section-card">
                <h2>🔗 Footer Settings</h2>
                <div class="form-group">
                    <label for="footer_about">Footer About Text</label>
                    <textarea id="footer_about" name="footer_about" placeholder="Leave empty to keep current value"><?= htmlspecialchars($settings['footer_about']) ?></textarea>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="facebook_url">Facebook URL</label>
                        <input type="url" id="facebook_url" name="facebook_url" value="<?= htmlspecialchars($settings['facebook_url']) ?>" placeholder="https://facebook.com/yourpage">
                    </div>
                    <div class="form-group">
                        <label for="twitter_url">Twitter URL</label>
                        <input type="url" id="twitter_url" name="twitter_url" value="<?= htmlspecialchars($settings['twitter_url']) ?>" placeholder="https://twitter.com/yourhandle">
                    </div>
                    <div class="form-group">
                        <label for="linkedin_url">LinkedIn URL</label>
                        <input type="url" id="linkedin_url" name="linkedin_url" value="<?= htmlspecialchars($settings['linkedin_url']) ?>" placeholder="https://linkedin.com/company/yourcompany">
                    </div>
                    <div class="form-group">
                        <label for="instagram_url">Instagram URL</label>
                        <input type="url" id="instagram_url" name="instagram_url" value="<?= htmlspecialchars($settings['instagram_url']) ?>" placeholder="https://instagram.com/yourhandle">
                    </div>
                </div>
            </div>
            
            <div style="text-align: right; margin-top: 20px;">
                <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 10px;">
                    <strong>Tip:</strong> Only fields with values will be updated. Empty fields will keep their current values.
                </p>
                <button type="submit" name="update_settings" class="btn btn-primary">💾 Save Changes</button>
            </div>
        </form>
    </div>
</body>
</html>
<?php $conn->close(); ?>
