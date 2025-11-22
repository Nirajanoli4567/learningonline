<style>
    /* keep your existing CSS exactly as you provided */
    :root {
      --primary: #2575fc;
      --secondary: #6a11cb;
      --light: #f4f6f9;
      --dark: #2c3e50;
      --white: #ffffff;
    }
    body { margin: 0; font-family: "Poppins", sans-serif; background: var(--light); display: flex; flex-direction: column; min-height: 100vh; }
    .navbar { background: var(--dark); color: var(--white); display: flex; justify-content: space-between; align-items: center; padding: 15px 25px; position: sticky; top: 0; z-index: 1000; }
    .navbar h2 { margin: 0; font-size: 20px; }
    .navbar .profile { display: flex; align-items: center; gap: 15px; }
    .navbar img { width: 40px; height: 40px; border-radius: 50%; border: 2px solid var(--primary); }
    .dashboard { display: flex; flex: 1; }
    .sidebar { width: 240px; background: linear-gradient(180deg, var(--primary), var(--secondary)); color: var(--white); padding: 20px; transition: width 0.3s ease; }
    .sidebar h3 { margin-bottom: 20px; text-align: center; }
    .sidebar ul { list-style: none; padding: 0; margin: 0; }
    .sidebar ul li { margin: 15px 0; }
    .sidebar ul li a { color: var(--white); text-decoration: none; display: block; padding: 10px 15px; border-radius: 8px; transition: background 0.3s ease; }
    .sidebar ul li a:hover { background: rgba(255, 255, 255, 0.2); }
    .main-content { flex: 1; padding: 25px; }
    .main-content h1 { margin: 0 0 20px; color: var(--dark); }
    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .card { background: var(--white); padding: 20px; border-radius: 12px; box-shadow: 0 6px 20px rgba(0,0,0,0.1); text-align: center; animation: fadeInUp 0.6s ease; transition: transform 0.3s, box-shadow 0.3s; }
    .card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
    .card h3 { margin: 0; color: var(--primary); font-size: 22px; }
    .card p { color: #555; margin-top: 8px; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px);} to { opacity: 1; transform: translateY(0);} }
    table { width: 100%; border-collapse: collapse; background: var(--white); border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); animation: fadeInUp 0.8s ease; }
    table th, table td { padding: 15px; text-align: left; }
    table th { background: var(--primary); color: var(--white); }
    table tr:nth-child(even) { background: #f9f9f9; }
    @media (max-width: 768px) { .sidebar { display: none; } .dashboard { flex-direction: column; } }
    /* Add to your existing <style> block */

.hamburger {
    display: none; /* Hidden by default */
    cursor: pointer;
    font-size: 24px;
    color: var(--white);
    padding: 10px;
}

@media (max-width: 768px) {
    .dashboard {
        flex-direction: column;
    }
    .sidebar {
        position: fixed; /* Positions sidebar to be on top of content */
        top: 60px; /* Adjust this to match your navbar height */
        left: 0;
        height: 100%;
        width: 240px;
        z-index: 999;
        transform: translateX(-100%); /* Hides the sidebar off-screen */
        transition: transform 0.3s ease;
        padding-top: 20px;
    }
    .sidebar-show {
        transform: translateX(0); /* Slides the sidebar into view */
    }
    .hamburger {
        display: block; /* Shows the hamburger icon on small screens */
    }
    .navbar h2 {
        display: none; /* Optionally hide the title on smaller screens */
    }
}
  </style>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

if (!isset($conn)) {
    require "db.php";
}

$user_id = $_SESSION["user_id"];
// Use existing connection
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
// Do not close connection here as it might be used by parent page
?>
      <!-- Top Navbar -->
      <div class="navbar">
    <h2>Admin Dashboard</h2>
    <div class="hamburger">&#9776;</div>
    <div class="profile">
        <span>Admin</span>
        <img src="<?= !empty($user_data['profile_photo']) && file_exists($user_data['profile_photo']) ? htmlspecialchars($user_data['profile_photo']) : 'https://i.pravatar.cc/40' ?>" alt="Admin">
    </div>
</div>

  <div class="dashboard">
    <!-- Sidebar -->
    <div class="sidebar">
    <ul>
  <li><a href="admin_dashboard">Dashboard</a></li>
  <li><a href="admin_homepage">Homepage</a></li>
  <li><a href="admin_features">Features</a></li>
  <li><a href="admin_inclusions">Inclusions</a></li>
  <li><a href="admin_learning_outcomes">Learning Outcomes</a></li>
  <li><a href="admin_instructors">Instructors</a></li>
  <li><a href="users">Users</a></li>
  <li><a href="courses">Courses</a></li>
  <li><a href="admin_categories">Categories</a></li>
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
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const hamburger = document.querySelector('.hamburger');
        const sidebar = document.querySelector('.sidebar');

        if (hamburger && sidebar) {
            hamburger.addEventListener('click', function() {
                sidebar.classList.toggle('sidebar-show');
            });
        }
    });
</script>