<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
    header("Location: login.php");
    exit();
}

// $conn = new mysqli("localhost", "root", "", "online_teach");
// if ($conn->connect_error) {
//     die("Connection failed: " . $conn->connect_error);
// }
require "db.php"; 

// Include profile helper functions
require_once 'profile_helper.php';

$user_id = $_SESSION["user_id"];
$success_message = "";
$error_message = "";

// Create upload directory if it doesn't exist
$upload_dir = 'uploads/profiles/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Profile Update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {
    $name = $conn->real_escape_string(trim($_POST["name"]));
    $email = $conn->real_escape_string(trim($_POST["email"]));
    $phone = $conn->real_escape_string(trim($_POST["phone"]));
    $bio = $conn->real_escape_string(trim($_POST["bio"]));
    $current_password = $_POST["current_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];
    
    // Get current user data
    $current_user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
    
    // Validate current password if new password is provided
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $error_message = "Current password is required to change password.";
        } elseif (!password_verify($current_password, $current_user['password_hash'])) {
            $error_message = "Current password is incorrect.";
        } elseif (strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters long.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New password and confirmation do not match.";
        }
    }
    
    // Check if email is already taken by another user
    $email_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $email_check->bind_param("si", $email, $user_id);
    $email_check->execute();
    if ($email_check->get_result()->num_rows > 0) {
        $error_message = "Email address is already taken by another user.";
    }
    $email_check->close();
    
    if (empty($error_message)) {
        // Handle profile photo upload
        $profile_photo = $current_user['profile_photo']; // Keep existing photo by default
        
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_result = uploadProfilePhoto('profile_photo', $upload_dir, $user_id);
            if ($upload_result['success']) {
                // Delete old profile photo if it exists and it's not a default image
                if ($current_user['profile_photo'] && 
                    file_exists($current_user['profile_photo']) && 
                    strpos($current_user['profile_photo'], 'uploads/profiles/') !== false) {
                    unlink($current_user['profile_photo']);
                }
                $profile_photo = $upload_result['path'];
            } else {
                $error_message = $upload_result['message'];
            }
        }
        
        if (empty($error_message)) {
            // Update profile
            if (!empty($new_password)) {
                $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password_hash = ?, profile_photo = ?, phone = ?, bio = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ssssssi", $name, $email, $password_hash, $profile_photo, $phone, $bio, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, profile_photo = ?, phone = ?, bio = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("sssssi", $name, $email, $profile_photo, $phone, $bio, $user_id);
            }
            
            if ($stmt->execute()) {
                // Update session variables
                $_SESSION["name"] = $name;
                $_SESSION["email"] = $email;
                $_SESSION["profile_photo"] = $profile_photo;
                $success_message = "Profile updated successfully!";
                
                // Refresh current user data
                $user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
            } else {
                $error_message = "Error updating profile: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle Learning Preferences Update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_preferences"])) {
    $preferred_language = $conn->real_escape_string($_POST["preferred_language"]);
    $timezone = $conn->real_escape_string($_POST["timezone"]);
    $email_notifications = isset($_POST["email_notifications"]) ? 1 : 0;
    $video_quality = $conn->real_escape_string($_POST["video_quality"]);
    
    // For demo purposes, we'll update the user record with preferences
    // In a real application, you might have a separate user_preferences table
    $stmt = $conn->prepare("UPDATE users SET preferred_language = ?, timezone = ?, email_notifications = ?, video_quality = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("ssssi", $preferred_language, $timezone, $email_notifications, $video_quality, $user_id);
    
    if ($stmt->execute()) {
        $success_message = "Learning preferences updated successfully!";
    } else {
        $error_message = "Error updating preferences: " . $stmt->error;
    }
    $stmt->close();
}

// Get current user data with learning stats
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Get learning statistics
$enrolled_courses = $conn->query("SELECT COUNT(*) as count FROM enrollments WHERE user_id = $user_id")->fetch_assoc()['count'];

$completed_videos = $conn->query("
    SELECT COUNT(*) as count 
    FROM video_progress vp
    JOIN videos v ON vp.video_id = v.id
    JOIN enrollments e ON v.course_id = e.course_id AND e.user_id = $user_id
    WHERE vp.user_id = $user_id AND vp.completed = 1
")->fetch_assoc()['count'];

$total_watch_time = $conn->query("
    SELECT IFNULL(SUM(vp.watched_percentage * CAST(SUBSTRING_INDEX(v.duration, ':', 1) AS UNSIGNED) * 60 + 
                      CAST(SUBSTRING_INDEX(v.duration, ':', -1) AS UNSIGNED)), 0) / 100 AS total_minutes
    FROM video_progress vp
    JOIN videos v ON vp.video_id = v.id
    JOIN enrollments e ON v.course_id = e.course_id AND e.user_id = $user_id
    WHERE vp.user_id = $user_id AND v.duration IS NOT NULL AND v.duration != ''
")->fetch_assoc()["total_minutes"] ?: 0;

$hours = floor($total_watch_time / 60);
$minutes = $total_watch_time % 60;
$watch_time_formatted = $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";

// Get recent activity
$recent_activity = $conn->query("
    SELECT v.title, c.title as course_title, vp.last_watched_at
    FROM video_progress vp
    JOIN videos v ON vp.video_id = v.id
    JOIN courses c ON v.course_id = c.id
    JOIN enrollments e ON c.id = e.course_id AND e.user_id = $user_id
    WHERE vp.user_id = $user_id
    ORDER BY vp.last_watched_at DESC
    LIMIT 5
");

// Function to handle profile photo upload
function uploadProfilePhoto($file_input_name, $upload_dir, $user_id) {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES[$file_input_name];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Validate file type
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_extension, $allowed_types)) {
            return ['success' => false, 'message' => 'Please upload a valid image file (JPG, PNG, GIF).'];
        }
        
        // Validate file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            return ['success' => false, 'message' => 'File size should be less than 2MB.'];
        }
        
        $unique_name = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
        $target_file = $upload_dir . $unique_name;
        
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            return ['success' => true, 'path' => $target_file];
        } else {
            return ['success' => false, 'message' => 'Failed to upload image.'];
        }
    }
    return ['success' => false, 'message' => 'No file selected.'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile Settings</title>
    <style>
        /* Main Content Styling */
        :root {
            --primary: #28a745;
            --secondary: #20c997;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
        }
        
        .main-content { 
            padding: 20px;
            background: var(--light);
        }
        
        .main-content h1 { 
            margin: 0 0 25px; 
            color: var(--dark); 
            font-size: 26px; 
            font-weight: 600;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }
        
        .settings-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            animation: fadeInUp 0.6s ease;
        }
        
        .settings-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 18px 20px;
        }
        
        .settings-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .settings-content {
            padding: 20px;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: var(--dark);
            font-size: 14px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .profile-photo-section {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .current-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary);
            margin-bottom: 12px;
        }
        
        .photo-upload {
            position: relative;
            display: inline-block;
        }
        
        .photo-upload input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .photo-upload-btn {
            background: var(--primary);
            color: white;
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
            display: inline-block;
            font-size: 13px;
            font-weight: 500;
        }
        
        .photo-upload-btn:hover {
            background: #1e7e34;
        }
        
        .btn {
            background: var(--primary);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            background: #1e7e34;
            transform: translateY(-1px);
        }
        
        .btn-info {
            background: var(--info);
        }
        
        .btn-info:hover {
            background: #138496;
        }
        
        .btn-danger {
            background: var(--danger);
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
            border: 1px solid #c3e6cb;
            font-size: 14px;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
            border: 1px solid #f5c6cb;
            font-size: 14px;
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .stat-item {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 16px 12px;
            border-radius: 6px;
            text-align: center;
        }
        
        .stat-item h4 {
            margin: 0 0 4px 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .stat-item p {
            margin: 0;
            font-size: 10px;
            opacity: 0.9;
        }
        
        .help-text {
            font-size: 11px;
            color: #666;
            margin-top: 4px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            transform: scale(1.1);
        }
        
        .activity-list {
            max-height: 180px;
            overflow-y: auto;
        }
        
        .activity-item {
            padding: 8px;
            border-bottom: 1px solid #e9ecef;
            font-size: 13px;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-date {
            color: #666;
            font-size: 11px;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .main-content h1 {
                font-size: 22px;
                margin-bottom: 20px;
            }
            
            .settings-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .settings-content {
                padding: 15px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .stats-overview {
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
            }
            
            .stat-item {
                padding: 12px 8px;
            }
            
            .stat-item h4 {
                font-size: 16px;
            }
            
            .current-photo {
                width: 80px;
                height: 80px;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 12px;
            }
            
            .main-content h1 {
                font-size: 20px;
            }
            
            .settings-card {
                margin-bottom: 15px;
            }
            
            .settings-header {
                padding: 15px;
            }
            
            .settings-content {
                padding: 12px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
            
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .stat-item {
                padding: 10px 6px;
            }
            
            .stat-item h4 {
                font-size: 14px;
            }
            
            .stat-item p {
                font-size: 9px;
            }
            
            .current-photo {
                width: 70px;
                height: 70px;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <?php include 'stdnavbar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <h1>⚙️ Profile Settings</h1>

        <?php if (!empty($success_message)): ?>
            <div class="success-message">✅ <?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="error-message">❌ <?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- Profile Settings -->
            <div class="settings-card">
                <div class="settings-header">
                    <h3>👤 Personal Information</h3>
                </div>
                <div class="settings-content">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="profile-photo-section">
                            <img src="<?= !empty($user_data['profile_photo']) && file_exists($user_data['profile_photo']) ? htmlspecialchars($user_data['profile_photo']) : 'https://i.pravatar.cc/100?img=' . $user_id ?>" 
                                 alt="Profile Photo" class="current-photo" id="profilePreview">
                            <div class="photo-upload">
                                <input type="file" name="profile_photo" accept="image/*" onchange="previewImage(this)">
                                <div class="photo-upload-btn">📷 Change Photo</div>
                            </div>
                            <div class="help-text">Max size: 2MB. Formats: JPG, PNG, GIF</div>
                        </div>
                        
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($user_data['name']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user_data['email']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>" placeholder="Enter your phone number">
                        </div>
                        
                        <div class="form-group">
                            <label>Bio</label>
                            <textarea name="bio" rows="3" placeholder="Tell us about yourself..."><?= htmlspecialchars($user_data['bio'] ?? '') ?></textarea>
                        </div>
                        
                        <hr style="margin: 20px 0; border: 1px solid #e9ecef;">
                        <h4 style="color: var(--dark); margin-bottom: 12px;">🔐 Change Password</h4>
                        
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" placeholder="Enter current password">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" placeholder="Enter new password">
                            </div>
                            <div class="form-group">
                                <label>Confirm Password</label>
                                <input type="password" name="confirm_password" placeholder="Confirm new password">
                            </div>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn">💾 Update Profile</button>
                    </form>
                </div>
            </div>

            <!-- Learning Statistics -->
            <div class="settings-card">
                <div class="settings-header">
                    <h3>📊 Learning Statistics</h3>
                </div>
                <div class="settings-content">
                    <div class="stats-overview">
                        <div class="stat-item">
                            <h4><?= $enrolled_courses ?></h4>
                            <p>Enrolled Courses</p>
                        </div>
                        <div class="stat-item">
                            <h4><?= $completed_videos ?></h4>
                            <p>Videos Completed</p>
                        </div>
                        <div class="stat-item">
                            <h4><?= $watch_time_formatted ?></h4>
                            <p>Watch Time</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Member Since</label>
                        <input type="text" value="<?= date('F j, Y', strtotime($user_data['created_at'])) ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Last Active</label>
                        <input type="text" value="<?= $user_data['updated_at'] ? date('F j, Y g:i A', strtotime($user_data['updated_at'])) : 'Recently' ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Account Status</label>
                        <input type="text" value="Active Student" readonly style="color: var(--success); font-weight: 600;">
                    </div>
                    
                    <a href="dashboard.php" class="btn btn-info">📈 View Dashboard</a>
                </div>
            </div>

            <!-- Learning Preferences -->
            <!-- <div class="settings-card">
                <div class="settings-header">
                    <h3>🎯 Learning Preferences</h3>
                </div>
                <div class="settings-content">
                    <form method="POST">
                        <div class="form-group">
                            <label>Preferred Language</label>
                            <select name="preferred_language">
                                <option value="en" <?= ($user_data['preferred_language'] ?? 'en') == 'en' ? 'selected' : '' ?>>English</option>
                                <option value="es" <?= ($user_data['preferred_language'] ?? '') == 'es' ? 'selected' : '' ?>>Español</option>
                                <option value="fr" <?= ($user_data['preferred_language'] ?? '') == 'fr' ? 'selected' : '' ?>>Français</option>
                                <option value="de" <?= ($user_data['preferred_language'] ?? '') == 'de' ? 'selected' : '' ?>>Deutsch</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Timezone</label>
                            <select name="timezone">
                                <option value="UTC" <?= ($user_data['timezone'] ?? 'UTC') == 'UTC' ? 'selected' : '' ?>>UTC (GMT+0)</option>
                                <option value="America/New_York" <?= ($user_data['timezone'] ?? '') == 'America/New_York' ? 'selected' : '' ?>>Eastern Time (GMT-5)</option>
                                <option value="America/Chicago" <?= ($user_data['timezone'] ?? '') == 'America/Chicago' ? 'selected' : '' ?>>Central Time (GMT-6)</option>
                                <option value="America/Denver" <?= ($user_data['timezone'] ?? '') == 'America/Denver' ? 'selected' : '' ?>>Mountain Time (GMT-7)</option>
                                <option value="America/Los_Angeles" <?= ($user_data['timezone'] ?? '') == 'America/Los_Angeles' ? 'selected' : '' ?>>Pacific Time (GMT-8)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Video Quality Preference</label>
                            <select name="video_quality">
                                <option value="auto" <?= ($user_data['video_quality'] ?? 'auto') == 'auto' ? 'selected' : '' ?>>Auto (Recommended)</option>
                                <option value="720p" <?= ($user_data['video_quality'] ?? '') == '720p' ? 'selected' : '' ?>>720p HD</option>
                                <option value="480p" <?= ($user_data['video_quality'] ?? '') == '480p' ? 'selected' : '' ?>>480p</option>
                                <option value="360p" <?= ($user_data['video_quality'] ?? '') == '360p' ? 'selected' : '' ?>>360p (Data Saver)</option>
                            </select>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" name="email_notifications" id="email_notifications" <?= ($user_data['email_notifications'] ?? 1) ? 'checked' : '' ?>>
                            <label for="email_notifications">📧 Email Notifications</label>
                        </div>
                        <div class="help-text">Receive notifications about course updates and progress</div>
                        
                        <button type="submit" name="update_preferences" class="btn">🎯 Update Preferences</button>
                    </form>
                </div>
            </div> -->

            <!-- Recent Activity -->
            <div class="settings-card">
                <div class="settings-header">
                    <h3>🕐 Recent Activity</h3>
                </div>
                <div class="settings-content">
                    <?php if ($recent_activity && $recent_activity->num_rows > 0): ?>
                    <div class="activity-list">
                        <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                        <div class="activity-item">
                            <strong><?= htmlspecialchars($activity['title']) ?></strong><br>
                            <small>Course: <?= htmlspecialchars($activity['course_title']) ?></small><br>
                            <div class="activity-date"><?= date('M j, Y g:i A', strtotime($activity['last_watched_at'])) ?></div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 16px;">
                        No recent activity found.<br>
                        <small>Start watching videos to see your activity here!</small>
                    </p>
                    <?php endif; ?>
                    
                    <a href="videos.php" class="btn btn-info">🎥 Continue Learning</a>
                </div>
            </div>

            <!-- Account Actions -->
            <!-- <div class="settings-card">
                <div class="settings-header">
                    <h3>🔧 Account Actions</h3>
                </div>
                <div class="settings-content">
                    <div style="margin-bottom: 16px;">
                        <h4 style="color: var(--info);">📊 Export Data</h4>
                        <p style="color: #666; font-size: 12px;">Download your learning progress and data</p>
                        <button type="button" class="btn btn-info" onclick="alert('Export feature would be implemented here')">📄 Export My Data</button>
                    </div>
                    
                    <div style="margin-bottom: 16px;">
                        <h4 style="color: var(--warning);">🔄 Reset Progress</h4>
                        <p style="color: #666; font-size: 12px;">Reset all video progress (cannot be undone)</p>
                        <button type="button" class="btn" onclick="confirmAction('This will reset all your video progress. Continue?')" style="background: var(--warning); color: #212529;">🔄 Reset Progress</button>
                    </div>
                    
                    <div>
                        <h4 style="color: var(--danger);">⚠️ Danger Zone</h4>
                        <p style="color: #666; font-size: 12px;">Permanently delete your account and all data</p>
                        <button type="button" class="btn btn-danger" onclick="confirmAction('This will permanently delete your account. This action cannot be undone. Continue?')">🗑️ Delete Account</button>
                    </div>
                </div>
            </div> -->

            <!-- Help & Support -->
            <div class="settings-card">
                <div class="settings-header">
                    <h3>💬 Help & Support</h3>
                </div>
                <div class="settings-content">
                    <div style="margin-bottom: 16px;">
                        <h4 style="color: var(--primary);">📖 Learning Resources</h4>
                        <ul style="color: #666; font-size: 13px; line-height: 1.6;">
                            <li><a href="#" style="color: var(--primary);">How to use the video player</a></li>
                            <li><a href="#" style="color: var(--primary);">Tracking your progress</a></li>
                            <li><a href="#" style="color: var(--primary);">Getting certificates</a></li>
                            <li><a href="#" style="color: var(--primary);">Technical requirements</a></li>
                        </ul>
                    </div>
                    
                    <div style="margin-bottom: 16px;">
                        <h4 style="color: var(--info);">📞 Contact Support</h4>
                        <p style="color: #666; font-size: 12px;">Need help? Our support team is here for you</p>
                        <button type="button" class="btn btn-info" onclick="alert('Support contact form would open here')">📧 Contact Support</button>
                    </div>
                    
                    <div>
                        <h4 style="color: var(--success);">💡 Feedback</h4>
                        <p style="color: #666; font-size: 12px;">Help us improve your learning experience</p>
                        <button type="button" class="btn" onclick="alert('Feedback form would open here')" style="background: var(--success);">💭 Give Feedback</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                // Validate file size (2MB limit)
                if (input.files[0].size > 2 * 1024 * 1024) {
                    alert('File size should be less than 2MB');
                    input.value = '';
                    return;
                }
                
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(input.files[0].type)) {
                    alert('Please select a valid image file (JPG, PNG, GIF)');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profilePreview');
                    preview.src = e.target.result;
                    
                    // Add a subtle animation to show the change
                    preview.style.transform = 'scale(1.05)';
                    setTimeout(() => {
                        preview.style.transform = 'scale(1)';
                    }, 200);
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function confirmAction(message) {
            if (confirm(message)) {
                alert('Action would be executed here');
            }
        }
        
        // Password strength indicator
        function checkPasswordStrength() {
            const password = document.querySelector('input[name="new_password"]').value;
            const strengthIndicator = document.getElementById('passwordStrength');
            
            if (!strengthIndicator) {
                // Create strength indicator if it doesn't exist
                const indicator = document.createElement('div');
                indicator.id = 'passwordStrength';
                indicator.style.cssText = `
                    margin-top: 4px;
                    font-size: 11px;
                    font-weight: 600;
                `;
                document.querySelector('input[name="new_password"]').parentNode.appendChild(indicator);
            }
            
            let strength = 0;
            let message = '';
            let color = '';
            
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            switch(strength) {
                case 0:
                case 1:
                    message = 'Very Weak';
                    color = '#dc3545';
                    break;
                case 2:
                    message = 'Weak';
                    color = '#fd7e14';
                    break;
                case 3:
                    message = 'Fair';
                    color = '#ffc107';
                    break;
                case 4:
                    message = 'Good';
                    color = '#20c997';
                    break;
                case 5:
                    message = 'Strong';
                    color = '#28a745';
                    break;
            }
            
            document.getElementById('passwordStrength').innerHTML = password ? `Password Strength: <span style="color: ${color}">${message}</span>` : '';
        }
        
        // Add password strength checking
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.querySelector('input[name="new_password"]');
            if (passwordInput) {
                passwordInput.addEventListener('input', checkPasswordStrength);
            }
            
            // Form validation
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const newPassword = document.querySelector('input[name="new_password"]').value;
                    const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
                    
                    if (newPassword && newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('New password and confirmation password do not match.');
                        return false;
                    }
                    
                    if (newPassword && newPassword.length < 6) {
                        e.preventDefault();
                        alert('Password must be at least 6 characters long.');
                        return false;
                    }
                });
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>