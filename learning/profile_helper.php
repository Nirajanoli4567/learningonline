<?php
/**
 * Profile Helper Functions
 * Contains utility functions for profile management
 */

/**
 * Validate image file
 * @param array $file - $_FILES array element
 * @return array - success status and message
 */
function validateImageFile($file) {
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error.'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'Please upload a valid image file (JPG, PNG, GIF).'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size should be less than 2MB.'];
    }
    
    return ['success' => true, 'extension' => $file_extension];
}

/**
 * Generate unique filename for uploads
 * @param int $user_id
 * @param string $extension
 * @return string
 */
function generateUniqueFilename($user_id, $extension) {
    return 'profile_' . $user_id . '_' . time() . '.' . $extension;
}

/**
 * Get user's profile photo URL or default
 * @param array $user_data
 * @return string
 */
function getProfilePhotoUrl($user_data) {
    if (!empty($user_data['profile_photo']) && file_exists($user_data['profile_photo'])) {
        return $user_data['profile_photo'];
    }
    return 'https://i.pravatar.cc/120?img=' . $user_data['id'];
}

/**
 * Format watch time from minutes
 * @param int $minutes
 * @return string
 */
function formatWatchTime($minutes) {
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($hours > 0) {
        return "{$hours}h {$mins}m";
    }
    return "{$mins}m";
}

/**
 * Calculate profile completeness percentage
 * @param array $user_data
 * @return int
 */
function calculateProfileCompleteness($user_data) {
    $required_fields = ['name', 'email', 'phone', 'bio', 'profile_photo'];
    $completed = 0;
    
    foreach ($required_fields as $field) {
        if (!empty($user_data[$field])) {
            $completed++;
        }
    }
    
    return round(($completed / count($required_fields)) * 100);
}

/**
 * Sanitize user input
 * @param string $input
 * @return string
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate password strength indicator
 * @param string $password
 * @return array
 */
function checkPasswordStrength($password) {
    $strength = 0;
    $message = '';
    $color = '';
    
    if (strlen($password) >= 8) $strength++;
    if (preg_match('/[a-z]/', $password)) $strength++;
    if (preg_match('/[A-Z]/', $password)) $strength++;
    if (preg_match('/[0-9]/', $password)) $strength++;
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $strength++;
    
    switch($strength) {
        case 0:
        case 1:
            $message = 'Very Weak';
            $color = '#dc3545';
            break;
        case 2:
            $message = 'Weak';
            $color = '#fd7e14';
            break;
        case 3:
            $message = 'Fair';
            $color = '#ffc107';
            break;
        case 4:
            $message = 'Good';
            $color = '#20c997';
            break;
        case 5:
            $message = 'Strong';
            $color = '#28a745';
            break;
    }
    
    return [
        'strength' => $strength,
        'message' => $message,
        'color' => $color
    ];
}

/**
 * Log user activity
 * @param mysqli $conn
 * @param int $user_id
 * @param string $action
 * @param string $details
 */
function logUserActivity($conn, $user_id, $action, $details = '') {
    $stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
    if ($stmt) {
        $stmt->bind_param("iss", $user_id, $action, $details);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Create user activity log table if it doesn't exist
 * @param mysqli $conn
 */
function createActivityLogTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS user_activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $conn->query($sql);
}
?>