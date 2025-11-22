<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    header('Location: login.php?error=Invalid+credentials');
    exit;
}

/* Fetch user by email */
$stmt = $conn->prepare('SELECT id, password_hash, role, name FROM users WHERE email = ? LIMIT 1');
if (!$stmt) {
    header('Location: login.php?error=Server+error');
    exit;
}
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    header('Location: login.php?error=No+account+found+with+that+email');
    exit;
}

$stmt->bind_result($id, $hash, $role, $name);
$stmt->fetch();
$stmt->close();

$login_ok = false;

/* 1) Try secure verify first (password_hash / password_verify) */
if (!empty($hash) && password_verify($password, $hash)) {
    $login_ok = true;
}

/* 2) If not, check legacy sha256 hex (length 64, hex) — matches your SQL SHA2(...) seed */
if (!$login_ok) {
    // If stored hash appears to be a hex sha256 (64 hex chars), compare
    if (preg_match('/^[0-9a-f]{64}$/i', $hash) && hash('sha256', $password) === strtolower($hash)) {
        $login_ok = true;
        // upgrade hash to password_hash for better security
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        if ($upd) {
            $upd->bind_param('si', $newHash, $id);
            $upd->execute();
            $upd->close();
        }
    }
}

if ($login_ok) {
    // Successful login
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    $_SESSION['role'] = $role;
    $_SESSION['name'] = $name;

    // Redirect according to role
    switch ($role) {
        case 'admin':
            header('Location: admin_dashboard.php');
            exit;
        case 'instructor':
            header('Location: instructor_dashboard.php');
            exit;
        default:
            header('Location: dashboard.php'); // student or any other role
            exit;
    }
} else {
    header('Location: login.php?error=Invalid+email+or+password');
    exit;
}
