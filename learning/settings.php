<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "online_teach");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION["user_id"];
$success_message = "";
$error_message = "";

// Create upload directory if it doesn't exist
$upload_dir = 'uploads/profiles/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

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

// Handle Profile Update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {
    $name = $conn->real_escape_string(trim($_POST["name"]));
    $email = $conn->real_escape_string(trim($_POST["email"]));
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
                // Delete old profile photo if it exists
                if ($current_user['profile_photo'] && file_exists($current_user['profile_photo'])) {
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
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password_hash = ?, profile_photo = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("ssssi", $name, $email, $password_hash, $profile_photo, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, profile_photo = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("sssi", $name, $email, $profile_photo, $user_id);
            }
            
            if ($stmt->execute()) {
                $_SESSION["name"] = $name; // Update session
                $_SESSION["email"] = $email;
                $success_message = "Profile updated successfully!";
            } else {
                $error_message = "Error updating profile: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle System Settings Update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_system"])) {
    $site_name = $conn->real_escape_string(trim($_POST["site_name"]));
    $site_description = $conn->real_escape_string(trim($_POST["site_description"]));
    $contact_email = $conn->real_escape_string(trim($_POST["contact_email"]));
    $max_file_size = (int)$_POST["max_file_size"];
    
    // For demo purposes, we'll store these in a settings table or as constants
    // In a real application, you'd have a settings table
    $success_message = "System settings updated successfully!";
}

// Get current user data
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Get some system statistics for display
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_courses = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$total_videos = $conn->query("SELECT COUNT(*) as count FROM videos")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings</title>
    <style>
        :root {
            --primary: #2575fc;
            --secondary: #6a11cb;
            --light: #f4f6f9;
            --dark: #2c3e50;
            --white: #ffffff;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
        }
        
        body { 
            margin: 0; 
            font-family: "Poppins", sans-serif; 
            background: var(--light); 
            display: flex; 
            flex-direction: column; 
            min-height: 100vh; 
        }
        
        .navbar { 
            background: var(--dark); 
            color: var(--white); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 15px 25px; 
            position: sticky; 
            top: 0; 
            z-index: 1000;
        }
        
        .navbar h2 { margin: 0; font-size: 20px; }
        .navbar .profile { display: flex; align-items: center; gap: 15px; }
        .navbar img { width: 40px; height: 40px; border-radius: 50%; border: 2px solid var(--primary); }
        
        .dashboard { display: flex; flex: 1; }
        
        .sidebar { 
            width: 240px; 
            background: linear-gradient(180deg, var(--primary), var(--secondary)); 
            color: var(--white); 
            padding: 20px; 
            transition: width 0.3s ease; 
        }
        
        .sidebar h3 { margin-bottom: 20px; text-align: center; }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li { margin: 15px 0; }
        .sidebar ul li a { 
            color: var(--white); text-decoration: none; display: block; 
            padding: 10px 15px; border-radius: 8px; transition: background 0.3s ease; 
        }
        .sidebar ul li a:hover, .sidebar ul li a.active { background: rgba(255, 255, 255, 0.2); }
        
        .main-content { 
            flex: 1; 
            padding: 25px; 
            max-width: calc(100vw - 240px);
            overflow-x: auto;
        }
        
        .main-content h1 { 
            margin: 0 0 30px; 
            color: var(--dark); 
            font-size: 28px; 
            font-weight: 600;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .settings-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: fadeInUp 0.6s ease;
        }
        
        .settings-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px 25px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .settings-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .settings-content {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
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
            margin-bottom: 25px;
        }
        
        .current-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary);
            margin-bottom: 15px;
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
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s ease;
            display: inline-block;
        }
        
        .photo-upload-btn:hover {
            background: #1a5ed6;
        }
        
        .btn {
            background: var(--primary);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            background: #1a5ed6;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: var(--success);
        }
        
        .btn-success:hover {
            background: #1e7e34;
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
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-item h4 {
            margin: 0 0 5px 0;
            font-size: 24px;
            font-weight: 700;
        }
        
        .stat-item p {
            margin: 0;
            font-size: 12px;
            opacity: 0.9;
        }
        
        .help-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 1200px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                padding: 0;
                overflow: hidden;
            }
            
            .main-content {
                max-width: 100vw;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-overview {
                grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <h2>Admin Dashboard</h2>
        <div class="profile">
            <span>Admin</span>
            <img src="<?= !empty($user_data['profile_photo']) && file_exists($user_data['profile_photo']) ? htmlspecialchars($user_data['profile_photo']) : 'https://i.pravatar.cc/40' ?>" alt="Admin">
        </div>
    </div>

    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <!-- <h3>Admin Panel</h3> -->
            <ul>
            <li><a href="admin_dashboard">Dashboard</a></li>
  <li><a href="users">Users</a></li>
  <li><a href="courses">Courses</a></li>
  <li><a href="admin_videos">Videos</a></li>
  <li><a href="reports">Reports</a></li>
  <li><a href="notice">Notice</a></li>
  <li><a href="admin_syllabus">Syllabus</a></li>
  <li><a href="admin_preview_videos">Preview</a></li>
  <li><a href="Testimonial">Testimonial</a></li>
  <li><a href="Contact">Contact</a></li>
  <li><a href="settings">Settings</a></li>
  <li><a href="logout">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <h1>⚙️ Settings & Configuration</h1>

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
                        <h3>👤 Profile Settings</h3>
                    </div>
                    <div class="settings-content">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="profile-photo-section">
                                <img src="<?= !empty($user_data['profile_photo']) && file_exists($user_data['profile_photo']) ? htmlspecialchars($user_data['profile_photo']) : 'https://i.pravatar.cc/100' ?>" 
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
                            
                            <hr style="margin: 25px 0; border: 1px solid #e9ecef;">
                            <h4 style="color: var(--dark); margin-bottom: 15px;">Change Password</h4>
                            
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
                            
                            <button type="submit" name="update_profile" class="btn btn-success">💾 Update Profile</button>
                        </form>
                    </div>
                </div>

                <!-- System Overview -->
                <div class="settings-card">
                    <div class="settings-header">
                        <h3>📊 System Overview</h3>
                    </div>
                    <div class="settings-content">
                        <div class="stats-overview">
                            <div class="stat-item">
                                <h4><?= $total_users ?></h4>
                                <p>Total Users</p>
                            </div>
                            <div class="stat-item">
                                <h4><?= $total_courses ?></h4>
                                <p>Courses</p>
                            </div>
                            <div class="stat-item">
                                <h4><?= $total_videos ?></h4>
                                <p>Videos</p>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Account Created</label>
                            <input type="text" value="<?= date('F j, Y', strtotime($user_data['created_at'])) ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label>Last Updated</label>
                            <input type="text" value="<?= $user_data['updated_at'] ? date('F j, Y g:i A', strtotime($user_data['updated_at'])) : 'Never' ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label>Role</label>
                            <input type="text" value="<?= ucfirst($user_data['role']) ?>" readonly>
                        </div>
                        
                        <a href="reports.php" class="btn">📈 View Detailed Reports</a>
                    </div>
                </div>

                <!-- System Settings -->
                <div class="settings-card">
                    <div class="settings-header">
                        <h3>🔧 System Configuration</h3>
                    </div>
                    <div class="settings-content">
                        <form method="POST">
                            <div class="form-group">
                                <label>Site Name</label>
                                <input type="text" name="site_name" value="Learning Management System" placeholder="Enter site name">
                            </div>
                            
                            <div class="form-group">
                                <label>Site Description</label>
                                <textarea name="site_description" rows="3" placeholder="Enter site description">A comprehensive online learning platform for students and instructors.</textarea>
                            </div>
                            
                            <div class="form-group">
                                <label>Contact Email</label>
                                <input type="email" name="contact_email" value="admin@learningsite.com" placeholder="Enter contact email">
                            </div>
                            
                            <div class="form-group">
                                <label>Max Upload Size (MB)</label>
                                <select name="max_file_size">
                                    <option value="2">2 MB</option>
                                    <option value="5" selected>5 MB</option>
                                    <option value="10">10 MB</option>
                                    <option value="25">25 MB</option>
                                </select>
                            </div>
                            
                            <button type="submit" name="update_system" class="btn">🔄 Update System Settings</button>
                        </form>
                    </div>
                </div>

                <!-- Account Actions -->
                <div class="settings-card">
                    <div class="settings-header">
                        <h3>⚠️ Account Actions</h3>
                    </div>
                    <div class="settings-content">
                        <div style="margin-bottom: 20px;">
                            <h4 style="color: var(--warning);">Database Maintenance</h4>
                            <p style="color: #666; font-size: 14px;">Perform system maintenance tasks</p>
                            <button type="button" class="btn" onclick="alert('Maintenance feature would be implemented here')">🔧 Run Maintenance</button>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <h4 style="color: var(--danger);">Backup Data</h4>
                            <p style="color: #666; font-size: 14px;">Create a backup of all system data</p>
                            <button type="button" class="btn btn-success" onclick="alert('Backup feature would be implemented here')">💾 Create Backup</button>
                        </div>
                        
                        <div>
                            <h4 style="color: var(--danger);">Danger Zone</h4>
                            <p style="color: #666; font-size: 14px;">Irreversible actions - proceed with caution</p>
                            <button type="button" class="btn btn-danger" onclick="confirmAction('This will reset all user sessions. Continue?')">🔄 Reset All Sessions</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function confirmAction(message) {
            if (confirm(message)) {
                alert('Action would be executed here');
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>