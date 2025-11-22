<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($site_name) ?> - Online Learning Platform</title>
    <meta name="description" content="<?= htmlspecialchars($site_description) ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="/learning/favicon.png?v=<?= time() ?>">
    <link rel="shortcut icon" href="/learning/favicon.png?v=<?= time() ?>">
    <link rel="apple-touch-icon" href="/learning/favicon.png?v=<?= time() ?>">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="nav-container">
            <a href="./" class="logo">
                <div class="logo-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <?= htmlspecialchars($site_name) ?>
            </a>
            
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="#features" onclick="closeMobileMenu()">Features</a></li>
                <li><a href="#courses" onclick="closeMobileMenu()">Courses</a></li>
                <li><a href="#categories" onclick="closeMobileMenu()">Categories</a></li>
                <li><a href="#testimonials" onclick="closeMobileMenu()">Testimonials</a></li>
                <li><a href="#contact" onclick="closeMobileMenu()">Contact</a></li>
                <li class="mobile-login">
                    <a href="login.php">Login</a>
                </li>
            </ul>
            
            <div class="nav-actions">
                <a href="login.php" class="btn btn-outline">Login</a>
            </div>
        </nav>
    </header>
