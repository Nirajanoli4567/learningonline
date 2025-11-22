<?php
// auth_middleware.php - Authentication Middleware

class AuthMiddleware {
    private $conn;
    private $max_attempts = 5;
    private $lockout_time = 900; // 15 minutes
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->createLoginAttemptsTable();
    }
    
    // Create login attempts table if it doesn't exist
    private function createLoginAttemptsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            email VARCHAR(255) NOT NULL,
            attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            success BOOLEAN DEFAULT FALSE,
            user_agent TEXT,
            INDEX idx_ip_time (ip_address, attempt_time),
            INDEX idx_email_time (email, attempt_time)
        )";
        $this->conn->query($sql);
    }
    
    // Check if IP or email is locked out
    public function isLockedOut($ip, $email = null) {
        $lockout_time = date('Y-m-d H:i:s', time() - $this->lockout_time);
        
        // Check IP lockout
        $stmt = $this->conn->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE ip_address = ? AND attempt_time > ? AND success = FALSE");
        $stmt->bind_param("ss", $ip, $lockout_time);
        $stmt->execute();
        $result = $stmt->get_result();
        $ip_attempts = $result->fetch_assoc()['attempts'];
        $stmt->close();
        
        if ($ip_attempts >= $this->max_attempts) {
            return ['locked' => true, 'reason' => 'IP locked', 'remaining_time' => $this->getRemainingLockoutTime($ip)];
        }
        
        // Check email lockout if email provided
        if ($email) {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE email = ? AND attempt_time > ? AND success = FALSE");
            $stmt->bind_param("ss", $email, $lockout_time);
            $stmt->execute();
            $result = $stmt->get_result();
            $email_attempts = $result->fetch_assoc()['attempts'];
            $stmt->close();
            
            if ($email_attempts >= $this->max_attempts) {
                return ['locked' => true, 'reason' => 'Email locked', 'remaining_time' => $this->getRemainingLockoutTime($email, 'email')];
            }
        }
        
        return ['locked' => false];
    }
    
    // Get remaining lockout time
    private function getRemainingLockoutTime($identifier, $type = 'ip') {
        $column = $type === 'email' ? 'email' : 'ip_address';
        $stmt = $this->conn->prepare("SELECT MAX(attempt_time) as last_attempt FROM login_attempts WHERE $column = ? AND success = FALSE");
        $stmt->bind_param("s", $identifier);
        $stmt->execute();
        $result = $stmt->get_result();
        $last_attempt = $result->fetch_assoc()['last_attempt'];
        $stmt->close();
        
        if ($last_attempt) {
            $last_attempt_time = strtotime($last_attempt);
            $unlock_time = $last_attempt_time + $this->lockout_time;
            $remaining = $unlock_time - time();
            return max(0, ceil($remaining / 60)); // Return minutes remaining
        }
        
        return 0;
    }
    
    // Log login attempt
    public function logAttempt($ip, $email, $success, $user_agent = '') {
        $stmt = $this->conn->prepare("INSERT INTO login_attempts (ip_address, email, success, user_agent) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $ip, $email, $success, $user_agent);
        $stmt->execute();
        $stmt->close();
        
        // Clean old attempts (older than 24 hours)
        $this->cleanOldAttempts();
    }
    
    // Clean old login attempts
    private function cleanOldAttempts() {
        $old_time = date('Y-m-d H:i:s', time() - 86400); // 24 hours ago
        $stmt = $this->conn->prepare("DELETE FROM login_attempts WHERE attempt_time < ?");
        $stmt->bind_param("s", $old_time);
        $stmt->execute();
        $stmt->close();
    }
    
    // Validate and sanitize input
    public function validateInput($data) {
        $errors = [];
        
        // Validate email
        if (!isset($data['email']) || empty(trim($data['email']))) {
            $errors[] = "Email is required";
        } elseif (!filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        } elseif (strlen(trim($data['email'])) > 255) {
            $errors[] = "Email is too long";
        }
        
        // Validate password
        if (!isset($data['password']) || empty($data['password'])) {
            $errors[] = "Password is required";
        } elseif (strlen($data['password']) < 6) {
            $errors[] = "Password must be at least 6 characters";
        } elseif (strlen($data['password']) > 255) {
            $errors[] = "Password is too long";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => [
                'email' => isset($data['email']) ? trim(strtolower($data['email'])) : '',
                'password' => $data['password'] ?? ''
            ]
        ];
    }
    
    // Generate secure session token
    public function generateSessionToken() {
        return bin2hex(random_bytes(32));
    }
    
    // Set secure session
    public function setSecureSession($user_data) {
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        // Set session data
        $_SESSION["user_id"] = $user_data["id"];
        $_SESSION["name"] = $user_data["name"];
        $_SESSION["role"] = $user_data["role"];
        $_SESSION["login_time"] = time();
        $_SESSION["session_token"] = $this->generateSessionToken();
        $_SESSION["ip_address"] = $this->getClientIP();
        $_SESSION["user_agent"] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Set session security settings
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.use_only_cookies', 1);
    }
    
    // Get client IP address
    public function getClientIP() {
        $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    // Check CSRF token
    public function validateCSRF($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    // Generate CSRF token
    public function generateCSRF() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
?>