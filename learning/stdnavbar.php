<?php
// Ensure session is started and user data is available
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
    header("Location: login.php");
    exit();
}

// Get user data for navbar if not already fetched
if (!isset($user_data)) {
    $user_data = $conn->query("SELECT * FROM users WHERE id = " . $_SESSION["user_id"])->fetch_assoc();
}
$user_name = isset($_SESSION["name"]) ? $_SESSION["name"] : "Student";
$user_id = $_SESSION["user_id"];

function getObfuscatedUrl($page) {
    global $page_tokens;
    $token = $page_tokens[$page] ?? $page;
    return "gateway.php?page=" . $token;
}
?>

<style>
    /* Navbar and Sidebar Styling */
    :root {
        --primary: #28a745;
        --secondary: #20c997;
        --light: #f8f9fa;
        --dark: #343a40;
        --white: #ffffff;
        --success: #28a745;
        --info: #17a2b8;
        --warning: #ffc107;
        --sidebar-width: 260px;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body { 
        font-family: "Poppins", sans-serif; 
        background: var(--light); 
        display: flex; 
        flex-direction: column; 
        min-height: 100vh; 
    }
    
    .navbar { 
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: var(--white); 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        padding: 12px 20px; 
        position: sticky; 
        top: 0; 
        z-index: 1001;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        height: 60px;
    }
    
    .navbar-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .hamburger {
        display: none;
        flex-direction: column;
        cursor: pointer;
        padding: 5px;
        border-radius: 4px;
        transition: background-color 0.3s ease;
    }
    
    .hamburger:hover {
        background-color: rgba(255,255,255,0.1);
    }
    
    .hamburger span {
        width: 22px;
        height: 2px;
        background-color: white;
        margin: 2px 0;
        transition: 0.3s;
        border-radius: 2px;
    }
    
    .hamburger.active span:nth-child(1) {
        transform: rotate(-45deg) translate(-4px, 4px);
    }
    
    .hamburger.active span:nth-child(2) {
        opacity: 0;
    }
    
    .hamburger.active span:nth-child(3) {
        transform: rotate(45deg) translate(-4px, -4px);
    }
    
    .navbar h2 { 
        margin: 0; 
        font-size: 20px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
    }
    
    .navbar h2::before {
        content: "📚";
        font-size: 22px;
    }
    
    .navbar .profile { 
        display: flex; 
        align-items: center; 
        gap: 12px; 
        position: relative;
    }
    
    .navbar .profile .notification {
        position: relative;
        cursor: pointer;
        padding: 6px;
        border-radius: 50%;
        background: rgba(255,255,255,0.2);
        transition: background 0.3s ease;
        font-size: 16px;
    }
    
    .navbar .profile .notification:hover {
        background: rgba(255,255,255,0.3);
    }
    
    .navbar .profile span {
        font-size: 14px;
        font-weight: 500;
    }
    
    .navbar img { 
        width: 36px; 
        height: 36px; 
        border-radius: 50%; 
        border: 2px solid var(--white);
        cursor: pointer;
        transition: transform 0.3s ease;
    }
    
    .navbar img:hover {
        transform: scale(1.1);
    }
    
    .dashboard { 
        display: flex; 
        flex: 1;
        position: relative;
    }
    
    .sidebar { 
        width: var(--sidebar-width); 
        background: linear-gradient(180deg, var(--primary), var(--info));
        color: var(--white); 
        padding: 20px 15px; 
        transition: all 0.3s ease;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        position: fixed;
        top: 60px;
        left: 0;
        height: calc(100vh - 60px);
        overflow-y: auto;
        z-index: 1000;
    }
    
    .sidebar h3 { 
        margin-bottom: 20px; 
        text-align: center;
        font-size: 16px;
        border-bottom: 2px solid rgba(255,255,255,0.3);
        padding-bottom: 12px;
    }
    
    .sidebar ul { 
        list-style: none; 
        padding: 0; 
        margin: 0; 
    }
    
    .sidebar ul li { 
        margin: 8px 0; 
    }
    
    .sidebar ul li a { 
        color: var(--white); 
        text-decoration: none; 
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 15px; 
        border-radius: 8px; 
        transition: all 0.3s ease;
        font-weight: 500;
        font-size: 14px;
    }
    
    .sidebar ul li a:hover { 
        background: rgba(255, 255, 255, 0.2);
        transform: translateX(3px);
    }
    
    .sidebar ul li a.active {
        background: rgba(255, 255, 255, 0.25);
        font-weight: 600;
    }
    
    /* Icons for navigation */
    .sidebar ul li a::before {
        font-size: 16px;
        width: 18px;
        text-align: center;
    }
    
    .sidebar ul li:nth-child(1) a::before { content: "🏠"; }
    .sidebar ul li:nth-child(2) a::before { content: "📖"; }
    .sidebar ul li:nth-child(3) a::before { content: "🎥"; }
    .sidebar ul li:nth-child(4) a::before { content: "⚙️"; }
    .sidebar ul li:nth-child(5) a::before { content: "🚪"; }
    
    .main-content { 
        flex: 1; 
        margin-left: var(--sidebar-width);
        transition: margin-left 0.3s ease;
        min-height: calc(100vh - 60px);
    }
    
    .overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 999;
    }
    
    @media (max-width: 768px) { 
        .hamburger {
            display: flex;
        }
        
        .navbar h2 {
            font-size: 16px;
        }
        
        .navbar h2::before {
            font-size: 18px;
        }
        
        .navbar .profile span {
            display: none;
        }
        
        .sidebar {
            transform: translateX(-100%);
        }
        
        .sidebar.active {
            transform: translateX(0);
        }
        
        .main-content {
            margin-left: 0;
        }
        
        .main-content.sidebar-open {
            margin-left: 0;
        }
        
        .overlay.active {
            display: block;
        }
    }
    
    @media (max-width: 480px) {
        .navbar {
            padding: 10px 15px;
        }
    }
</style>

<!-- Overlay for mobile sidebar -->
<div class="overlay" id="overlay"></div>

<!-- Top Navbar -->
<div class="navbar">
    <div class="navbar-left">
        <div class="hamburger" id="hamburger">
            <span></span>
            <span></span>
            <span></span>
        </div>
        <h2>Student Learning Portal</h2>
    </div>
    <div class="profile">
        <div class="notification" title="New notifications">🔔</div>
        <span><?= htmlspecialchars($user_name) ?></span>
        <img src="<?= !empty($user_data['profile_photo']) && file_exists($user_data['profile_photo']) ? htmlspecialchars($user_data['profile_photo']) : 'https://i.pravatar.cc/40?img=' . $user_id ?>" alt="Student">
    </div>
</div>

<div class="dashboard">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <ul>
            <li><a href="dashboard" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="stdcourses" class="<?= basename($_SERVER['PHP_SELF']) == 'stdcourses.php' ? 'active' : '' ?>">My Courses</a></li>
            <li><a href="videos" class="<?= basename($_SERVER['PHP_SELF']) == 'videos.php' ? 'active' : '' ?>">Video Library</a></li>
            <li><a href="notices" class="<?= basename($_SERVER['PHP_SELF']) == 'videos.php' ? 'active' : '' ?>">Notices</a></li>
            <li><a href="student_profile" class="<?= basename($_SERVER['PHP_SELF']) == 'student_profile.php' ? 'active' : '' ?>">Profile Settings</a></li>
            <li><a href="logout">Logout</a></li>
        </ul>
    </div>

<script>
    // Mobile sidebar toggle functionality
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const mainContent = document.getElementById('mainContent');

    if (hamburger && sidebar && overlay) {
        hamburger.addEventListener('click', function() {
            hamburger.classList.toggle('active');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            if (mainContent) {
                mainContent.classList.toggle('sidebar-open');
            }
        });

        // Close sidebar when clicking overlay
        overlay.addEventListener('click', function() {
            hamburger.classList.remove('active');
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            if (mainContent) {
                mainContent.classList.remove('sidebar-open');
            }
        });

        // Close sidebar when window is resized to desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                hamburger.classList.remove('active');
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                if (mainContent) {
                    mainContent.classList.remove('sidebar-open');
                }
            }
        });

        // Close sidebar when clicking on navigation links (mobile)
        const navLinks = document.querySelectorAll('.sidebar a');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    hamburger.classList.remove('active');
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    if (mainContent) {
                        mainContent.classList.remove('sidebar-open');
                    }
                }
            });
        });
    }
</script>