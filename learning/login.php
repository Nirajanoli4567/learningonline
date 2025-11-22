<?php
session_start();
require_once 'auth_middleware.php';
require_once 'db.php'; 

// Initialize middleware
$auth = new AuthMiddleware($conn);
$client_ip = $auth->getClientIP();
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Check if already logged in - FIXED: Added .php extensions
if (isset($_SESSION["user_id"])) {
    switch ($_SESSION["role"] ?? 'student') {
        case 'admin':
            header("Location: admin_dashboard.php");
            exit();
        case 'teacher':
        case 'instructor':
            header("Location: dashboard.php");
            exit();
        case 'student':
        default:
            header("Location: dashboard.php");
            exit();
    }
}

$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validate CSRF token
    if (!$auth->validateCSRF($_POST['csrf_token'] ?? '')) {
        $error_message = "Invalid request. Please try again.";
    } else {
        // Validate input
        $validation = $auth->validateInput($_POST);
        
        if (!$validation['valid']) {
            $error_message = implode("<br>", $validation['errors']);
        } else {
            $email = $validation['data']['email'];
            $password = $validation['data']['password'];
            
            // Check if locked out
            $lockout_check = $auth->isLockedOut($client_ip, $email);
            
            if ($lockout_check['locked']) {
                $remaining_time = $lockout_check['remaining_time'];
                $error_message = "Too many failed attempts. Please try again in {$remaining_time} minutes.";
            } else {
                // Proceed with login
                $stmt = $conn->prepare("SELECT id, name, password_hash, role, expiry_date FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();
                    $expiry_date = $user['expiry_date'];
                    $current_date = date('Y-m-d');
                    
                    // Check if the account has expired
                    if ($expiry_date && $current_date > $expiry_date) {
                        $error_message = "Your account has expired. Please contact the administrator.";
                        $auth->logAttempt($client_ip, $email, false, $user_agent);
                    } else {
                        // Check password - support both modern and legacy hashing
                        $password_valid = false;
                        
                        // Try modern password_hash first
                        if (password_verify($password, $user['password_hash'])) {
                            $password_valid = true;
                        } 
                        // Try legacy SHA256 if modern fails
                        elseif (preg_match('/^[0-9a-f]{64}$/i', $user['password_hash']) && 
                                hash('sha256', $password) === strtolower($user['password_hash'])) {
                            $password_valid = true;
                            
                            // Upgrade to modern hash
                            $new_hash = password_hash($password, PASSWORD_DEFAULT);
                            $update_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                            $update_stmt->bind_param("si", $new_hash, $user['id']);
                            $update_stmt->execute();
                            $update_stmt->close();
                        }
                        
                        if ($password_valid) {
                            // Password is correct and account is not expired
                            $auth->logAttempt($client_ip, $email, true, $user_agent);
                            $auth->setSecureSession($user);
                            
                            // Redirect based on role - FIXED: Added .php extensions
                            switch ($user['role']) {
                                case 'admin':
                                    header("Location: admin_dashboard.php");
                                    break;
                                case 'teacher':
                                case 'instructor':
                                    header("Location: dashboard.php");
                                    break;
                                case 'student':
                                default:
                                    header("Location: dashboard.php");
                                    break;
                            }
                            exit();
                        } else {
                            $error_message = "Invalid email or password.";
                            $auth->logAttempt($client_ip, $email, false, $user_agent);
                        }
                    }
                } else {
                    $error_message = "Invalid email or password.";
                    $auth->logAttempt($client_ip, $email, false, $user_agent);
                }
                $stmt->close();
            }
        }
    }
}

// Generate CSRF token
$csrf_token = $auth->generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PHP Learning Platform</title>
    <link rel="icon" type="image/png" sizes="40x40" href="/learning/favicon.png?v=<?= time() ?>">
    <link rel="shortcut icon" href="/learning/favicon.png?v=<?= time() ?>">
    <link rel="apple-touch-icon" href="/learning/favicon.png?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Poppins", sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
            animation: float 20s infinite linear;
            pointer-events: none;
        }

        @keyframes float {
            0% { transform: translateX(-50px) translateY(-50px); }
            100% { transform: translateX(50px) translateY(50px); }
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 50px 40px;
            box-shadow: 
                0 25px 45px rgba(0, 0, 0, 0.1),
                0 0 0 1px rgba(255, 255, 255, 0.2);
            width: 100%;
            max-width: 420px;
            text-align: center;
            position: relative;
            transform: translateY(0);
            transition: all 0.3s ease;
        }

        .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 35px 60px rgba(0, 0, 0, 0.15),
                0 0 0 1px rgba(255, 255, 255, 0.3);
        }

        .login-header {
            margin-bottom: 40px;
        }

        .login-header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            text-decoration: none;
        }

        .login-header a {
            text-decoration: none;
        }

        .login-header p {
            color: #666;
            font-size: 0.95rem;
            font-weight: 400;
        }

        .form-group {
            position: relative;
            margin-bottom: 25px;
            text-align: left;
        }

        .form-group input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e1e8ed;
            border-radius: 12px;
            font-size: 16px;
            font-family: inherit;
            background: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
            outline: none;
        }

        .form-group input:focus {
            border-color: #667eea;
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .form-group input::placeholder {
            color: #9ca3af;
            font-weight: 400;
        }

        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .login-btn:active {
            transform: translateY(-1px);
        }

        .error-message {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            animation: slideIn 0.3s ease;
        }

        .success-message {
            background: linear-gradient(135deg, #51cf66, #40c057);
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(81, 207, 102, 0.3);
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .loading .login-btn {
            background: linear-gradient(135deg, #9ca3af, #6b7280);
        }

        @media (max-width: 480px) {
            .login-container {
                margin: 20px;
                padding: 40px 30px;
            }
            
            .login-header h2 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container" id="loginContainer">
        <div class="login-header">
            <a href="index.php">
                <h2>Login</h2>
            </a>
            <p>Welcome back! Please sign in to continue.</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="form-group">
                <input type="email" name="email" placeholder="Enter your email address" required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="form-group">
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="login-btn">Sign In</button>
        </form>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function() {
            document.getElementById('loginContainer').classList.add('loading');
        });

        window.addEventListener('load', function() {
            const emailInput = document.querySelector('input[name="email"]');
            const passwordInput = document.querySelector('input[name="password"]');
            
            if (!emailInput.value) {
                emailInput.focus();
            } else {
                passwordInput.focus();
            }
        });

        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('invalid', function(e) {
                e.preventDefault();
                this.style.borderColor = '#ff6b6b';
                this.style.boxShadow = '0 0 0 4px rgba(255, 107, 107, 0.1)';
            });

            input.addEventListener('input', function() {
                if (this.checkValidity()) {
                    this.style.borderColor = '#667eea';
                    this.style.boxShadow = '0 0 0 4px rgba(102, 126, 234, 0.1)';
                }
            });
        });
    </script>
</body>
</html>