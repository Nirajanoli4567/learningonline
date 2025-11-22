<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// $conn = new mysqli("localhost", "root", "", "online_teach");
// if ($conn->connect_error) {
//     die("Connection failed: " . $conn->connect_error);
// } require "db.php"; 
require "db.php"; 

// ====== Overall Statistics ======
$totalUsers = $conn->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()["cnt"];
$totalStudents = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'student'")->fetch_assoc()["cnt"];
$totalInstructors = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'instructor'")->fetch_assoc()["cnt"];
$totalCourses = $conn->query("SELECT COUNT(*) AS cnt FROM courses")->fetch_assoc()["cnt"];
$totalVideos = $conn->query("SELECT COUNT(*) AS cnt FROM lessons")->fetch_assoc()["cnt"];
$totalEnrollments = $conn->query("SELECT COUNT(*) AS cnt FROM enrollments")->fetch_assoc()["cnt"];

// ====== Revenue Statistics ======
$totalRevenue = $conn->query("
    SELECT IFNULL(SUM(c.price), 0) AS revenue 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id
")->fetch_assoc()["revenue"];

$monthlyRevenue = $conn->query("
    SELECT 
        DATE_FORMAT(e.enrolled_at, '%Y-%m') as month,
        SUM(c.price) as revenue,
        COUNT(*) as enrollments
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id
    WHERE e.enrolled_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(e.enrolled_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");

// ====== Course Performance ======
$courseStats = $conn->query("
    SELECT 
        c.title,
        c.price,
        COUNT(e.id) as total_enrollments,
        c.price * COUNT(e.id) as course_revenue,
        AVG(CASE 
            WHEN total_lessons.lesson_count > 0 
            THEN 75.0
            ELSE 0 
        END) as avg_completion_rate
    FROM courses c
    LEFT JOIN enrollments e ON c.id = e.course_id
    LEFT JOIN (
        SELECT course_id, COUNT(*) as lesson_count
        FROM lessons 
        GROUP BY course_id
    ) total_lessons ON c.id = total_lessons.course_id
    GROUP BY c.id, c.title, c.price
    ORDER BY total_enrollments DESC
");

// ====== User Registration Trends ======
$registrationTrends = $conn->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as new_users,
        SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as new_students,
        SUM(CASE WHEN role = 'instructor' THEN 1 ELSE 0 END) as new_instructors
    FROM users 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");

// ====== Video Engagement (using lessons table) ======
$videoEngagement = $conn->query("
    SELECT 
        l.title,
        c.title as course_title,
        COUNT(e.id) as total_views,
        75.0 as avg_completion,
        COUNT(e.id) as completed_views
    FROM lessons l
    LEFT JOIN courses c ON l.course_id = c.id
    LEFT JOIN enrollments e ON c.id = e.course_id
    GROUP BY l.id, l.title, c.title
    HAVING total_views > 0
    ORDER BY total_views DESC
    LIMIT 10
");

// ====== Recent Enrollments ======
$recentEnrollments = $conn->query("
    SELECT 
        u.name as student_name,
        c.title as course_title,
        e.enrolled_at,
        c.price
    FROM enrollments e
    JOIN users u ON e.user_id = u.id
    JOIN courses c ON e.course_id = c.id
    ORDER BY e.enrolled_at DESC
    LIMIT 10
");

// ====== Excel Export Data Query ======
$exportDataQuery = $conn->query("
    SELECT 
        u.id as user_id,
        u.name as user_name,
        u.email as user_email,
        c.id as course_id,
        c.title as course_title,
        c.price as course_fee,
        e.enrolled_at as enrollment_date,
        DATE_ADD(e.enrolled_at, INTERVAL 365 DAY) as course_expiry,
        p.status as payment_status,
        u.role as user_role
    FROM enrollments e
    JOIN users u ON e.user_id = u.id
    JOIN courses c ON e.course_id = c.id
    LEFT JOIN payments p ON p.user_id = u.id AND p.course_id = c.id
    ORDER BY e.enrolled_at DESC
");

// Convert month names for display
function formatMonth($monthStr) {
    return date('M Y', strtotime($monthStr . '-01'));
}

// Prepare data for charts (JavaScript arrays)
$monthlyRevenueData = [];
$registrationData = [];

$monthlyRevenue->data_seek(0);
while ($row = $monthlyRevenue->fetch_assoc()) {
    $monthlyRevenueData[] = [
        'month' => formatMonth($row['month']),
        'revenue' => (float)$row['revenue'],
        'enrollments' => (int)$row['enrollments']
    ];
}

$registrationTrends->data_seek(0);
while ($row = $registrationTrends->fetch_assoc()) {
    $registrationData[] = [
        'month' => formatMonth($row['month']),
        'students' => (int)$row['new_students'],
        'instructors' => (int)$row['new_instructors'],
        'total' => (int)$row['new_users']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        :root {
            --primary: #2575fc;
            --secondary: #6a11cb;
            --light: #f4f6f9;
            --dark: #2c3e50;
            --white: #ffffff;
            --success: #28a745;
            --info: #17a2b8;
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar h2 { 
            margin: 0; 
            font-size: 20px; 
        }
        
        .navbar .profile { 
            display: flex; 
            align-items: center; 
            gap: 15px; 
        }
        
        .navbar img { 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            border: 2px solid var(--primary); 
        }
        
        .dashboard { 
            display: flex; 
            flex: 1; 
        }
        
        .sidebar { 
            width: 240px; 
            background: linear-gradient(180deg, var(--primary), var(--secondary)); 
            color: var(--white); 
            padding: 20px; 
            transition: width 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar h3 { 
            margin-bottom: 20px; 
            text-align: center; 
        }
        
        .sidebar ul { 
            list-style: none; 
            padding: 0; 
            margin: 0; 
        }
        
        .sidebar ul li { 
            margin: 15px 0; 
        }
        
        .sidebar ul li a { 
            color: var(--white); 
            text-decoration: none; 
            display: block; 
            padding: 10px 15px; 
            border-radius: 8px; 
            transition: background 0.3s ease; 
        }
        
        .sidebar ul li a:hover,
        .sidebar ul li a.active { 
            background: rgba(255, 255, 255, 0.2); 
        }
        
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
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px; 
        }
        
        .stat-card { 
            background: var(--white); 
            padding: 25px; 
            border-radius: 12px; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.1); 
            text-align: center; 
            animation: fadeInUp 0.6s ease; 
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid var(--primary);
        }
        
        .stat-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 8px 25px rgba(0,0,0,0.15); 
        }
        
        .stat-card h3 { 
            margin: 0 0 10px 0; 
            color: var(--primary); 
            font-size: 32px;
            font-weight: 700;
        }
        
        .stat-card p { 
            color: #666; 
            margin: 0;
            font-size: 14px;
            font-weight: 500;
        }
        
        .stat-card.revenue { border-left-color: var(--success); }
        .stat-card.revenue h3 { color: var(--success); }
        
        .stat-card.users { border-left-color: var(--info); }
        .stat-card.users h3 { color: var(--info); }
        
        .stat-card.content { border-left-color: var(--warning); }
        .stat-card.content h3 { color: var(--warning); }
        
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .report-section {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            animation: fadeInUp 0.8s ease;
        }
        
        .report-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e9ecef;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 12px 12px 0 0;
        }
        
        .report-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        
        .report-content {
            padding: 25px;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            background: var(--white); 
            border-radius: 12px; 
            overflow: hidden; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
            animation: fadeInUp 0.8s ease;
            margin-bottom: 30px;
        }
        
        table th, table td { 
            padding: 12px 15px; 
            text-align: left;
            font-size: 14px;
        }
        
        table th { 
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: var(--white);
            font-weight: 600;
        }
        
        table tr:nth-child(even) { 
            background: #f8f9fa; 
        }
        
        table tr:hover {
            background: #e3f2fd;
        }
        
        .progress-bar {
            width: 80px;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
            display: inline-block;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success), var(--info));
            border-radius: 3px;
            transition: width 0.8s ease;
        }
        
        .metric-value {
            font-weight: 600;
            color: var(--primary);
        }
        
        .trend-up {
            color: var(--success);
            font-weight: 600;
        }
        
        .trend-down {
            color: var(--danger);
            font-weight: 600;
        }
        
        .export-buttons {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn {
            background: var(--primary);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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
        
        .btn-info {
            background: var(--info);
        }
        
        .btn-info:hover {
            background: #138496;
        }

        .btn-excel {
            background: #107C41;
        }
        
        .btn-excel:hover {
            background: #0d5d31;
        }

        /* Export Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background-color: var(--white);
            margin: 5% auto;
            padding: 0;
            border-radius: 12px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            width: 90%;
            max-width: 800px;
            max-height: 80vh;
            overflow: hidden;
            animation: slideIn 0.3s ease;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 20px;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: opacity 0.3s ease;
        }

        .close:hover {
            opacity: 0.7;
        }

        .modal-body {
            padding: 25px;
            max-height: 60vh;
            overflow-y: auto;
        }

        .export-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .filter-group {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .filter-group h4 {
            margin: 0 0 15px 0;
            color: var(--dark);
            font-size: 16px;
        }

        .filter-group label {
            display: flex;
            align-items: center;
            margin: 10px 0;
            cursor: pointer;
            font-size: 14px;
        }

        .filter-group input[type="checkbox"] {
            margin-right: 10px;
            transform: scale(1.2);
        }

        .date-filters {
            display: flex;
            gap: 15px;
            margin: 15px 0;
        }

        .date-filters input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        .export-preview {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
        }

        .export-preview h4 {
            margin: 0 0 10px 0;
            color: var(--dark);
        }

        .preview-stats {
            display: flex;
            gap: 20px;
            font-size: 14px;
            color: #666;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        @keyframes fadeInUp { 
            from { opacity: 0; transform: translateY(30px);} 
            to { opacity: 1; transform: translateY(0);} 
        }

        @keyframes fadeIn { 
            from { opacity: 0; } 
            to { opacity: 1; } 
        }

        @keyframes slideIn { 
            from { transform: translateY(-50px); opacity: 0; } 
            to { transform: translateY(0); opacity: 1; } 
        }
        
        @media (max-width: 1200px) {
            .reports-grid {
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
            
            .dashboard { 
                flex-direction: column; 
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 15px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .reports-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .export-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                text-align: center;
            }

            .export-options {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                margin: 2% auto;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// $conn = new mysqli("localhost", "root", "", "online_teach");
require "db.php"; 
$user_id = $_SESSION["user_id"];
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
?>
         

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

        <?php 
  // Include navbar if it exists
//   if (file_exists("navbarside.php")) {
//       include "navbarside.php";
//   }
//   ?>

        <!-- Main Content -->
        <div class="main-content">
            <h1>📊 Analytics & Reports</h1>

            <!-- Export Buttons -->
            <div class="export-buttons">
                <button class="btn btn-excel" onclick="openExportModal()">📊 Export to Excel</button>
                <button class="btn btn-success" onclick="exportToCSV()">📄 Export CSV</button>
                <button class="btn btn-info" onclick="printReport()">🖨️ Print Report</button>
                <button class="btn" onclick="refreshData()">🔄 Refresh Data</button>
            </div>

            <!-- Overview Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= $totalUsers ?></h3>
                    <p>Total Users</p>
                </div>
                <div class="stat-card users">
                    <h3><?= $totalStudents ?></h3>
                    <p>Students</p>
                </div>
                <div class="stat-card content">
                    <h3><?= $totalCourses ?></h3>
                    <p>Courses</p>
                </div>
                <div class="stat-card revenue">
                    <h3>$<?= number_format($totalRevenue, 0) ?></h3>
                    <p>Total Revenue</p>
                </div>
                <div class="stat-card content">
                    <h3><?= $totalVideos ?></h3>
                    <p>Videos</p>
                </div>
                <div class="stat-card users">
                    <h3><?= $totalEnrollments ?></h3>
                    <p>Enrollments</p>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="reports-grid">
                <!-- Revenue Chart -->
                <div class="report-section">
                    <div class="report-header">
                        <h3>📈 Monthly Revenue Trends</h3>
                    </div>
                    <div class="report-content">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- User Registration Chart -->
                <div class="report-section">
                    <div class="report-header">
                        <h3>👥 User Registration Trends</h3>
                    </div>
                    <div class="report-content">
                        <canvas id="registrationChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Course Performance Table -->
            <div class="report-section">
                <div class="report-header">
                    <h3>🏆 Course Performance Analysis</h3>
                </div>
                <div class="report-content">
                    <table>
                        <thead>
                            <tr>
                                <th>Course Name</th>
                                <th>Price</th>
                                <th>Enrollments</th>
                                <th>Revenue</th>
                                <th>Avg Completion</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $courseStats->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td>$<?= number_format($row['price'], 2) ?></td>
                                <td><span class="metric-value"><?= $row['total_enrollments'] ?></span></td>
                                <td><span class="metric-value">$<?= number_format($row['course_revenue'], 2) ?></span></td>
                                <td>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $row['avg_completion_rate'] ?>%;"></div>
                                    </div>
                                    <?= round($row['avg_completion_rate'], 1) ?>%
                                </td>
                                <td>
                                    <?php if ($row['total_enrollments'] > 10): ?>
                                        <span class="trend-up">🔥 Popular</span>
                                    <?php elseif ($row['total_enrollments'] > 5): ?>
                                        <span class="metric-value">👍 Good</span>
                                    <?php else: ?>
                                        <span class="trend-down">📢 Needs Promotion</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Video Engagement Table -->
            <div class="report-section">
                <div class="report-header">
                    <h3>🎥 Video Engagement Analytics</h3>
                </div>
                <div class="report-content">
                    <table>
                        <thead>
                            <tr>
                                <th>Video Title</th>
                                <th>Course</th>
                                <th>Total Views</th>
                                <th>Avg Completion</th>
                                <th>Completed Views</th>
                                <th>Engagement</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $videoEngagement->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td><?= htmlspecialchars($row['course_title']) ?></td>
                                <td><span class="metric-value"><?= $row['total_views'] ?></span></td>
                                <td>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $row['avg_completion'] ?>%;"></div>
                                    </div>
                                    <?= round($row['avg_completion'], 1) ?>%
                                </td>
                                <td><span class="metric-value"><?= $row['completed_views'] ?></span></td>
                                <td>
                                    <?php if ($row['avg_completion'] > 80): ?>
                                        <span class="trend-up">🌟 Excellent</span>
                                    <?php elseif ($row['avg_completion'] > 60): ?>
                                        <span class="metric-value">👍 Good</span>
                                    <?php else: ?>
                                        <span class="trend-down">⚠️ Review Content</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Enrollments -->
            <div class="report-section">
                <div class="report-header">
                    <h3>🔔 Recent Enrollments</h3>
                </div>
                <div class="report-content">
                    <table>
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Price</th>
                                <th>Enrollment Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $recentEnrollments->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['student_name']) ?></td>
                                <td><?= htmlspecialchars($row['course_title']) ?></td>
                                <td><span class="metric-value">$<?= number_format($row['price'], 2) ?></span></td>
                                <td><?= date('M j, Y g:i A', strtotime($row['enrolled_at'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Excel Export Modal -->
    <div id="exportModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📊 Export Enrollment Data to Excel</h3>
                <span class="close" onclick="closeExportModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="export-options">
                    <div class="filter-group">
                        <h4>📋 Data Fields to Export</h4>
                        <label><input type="checkbox" id="field_user_name" checked> User Name</label>
                        <label><input type="checkbox" id="field_user_email" checked> User Email</label>
                        <label><input type="checkbox" id="field_course_title" checked> Course Title</label>
                        <label><input type="checkbox" id="field_course_fee" checked> Course Fee</label>
                        <label><input type="checkbox" id="field_enrollment_date" checked> Enrollment Date</label>
                        <label><input type="checkbox" id="field_course_expiry" checked> Course Expiry</label>
                        <label><input type="checkbox" id="field_payment_status" checked> Payment Status</label>
                        <label><input type="checkbox" id="field_user_role" checked> User Role</label>
                    </div>
                    
                    <div class="filter-group">
                        <h4>🔍 Filter Options</h4>
                        <label><input type="checkbox" id="filter_students" checked> Students Only</label>
                        <label><input type="checkbox" id="filter_instructors"> Instructors Only</label>
                        <label><input type="checkbox" id="filter_paid" checked> Paid Enrollments</label>
                        <label><input type="checkbox" id="filter_pending"> Pending Payments</label>
                        
                        <h4 style="margin-top: 20px;">📅 Date Range</h4>
                        <div class="date-filters">
                            <input type="date" id="start_date" placeholder="Start Date">
                            <input type="date" id="end_date" placeholder="End Date">
                        </div>
                    </div>
                </div>
                
                <div class="export-preview">
                    <h4>📊 Export Preview</h4>
                    <div class="preview-stats">
                        <span id="preview_count">Loading...</span>
                        <span id="preview_revenue">Total Revenue: Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn" onclick="closeExportModal()">Cancel</button>
                <button class="btn btn-excel" onclick="performExcelExport()">📊 Export to Excel</button>
            </div>
        </div>
    </div>

    <!-- Hidden data for JavaScript -->
    <script type="application/json" id="exportData">
        <?= json_encode($exportDataQuery->fetch_all(MYSQLI_ASSOC)) ?>
    </script>

    <script>
        // Revenue Chart
        const revenueData = <?= json_encode($monthlyRevenueData) ?>;
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: revenueData.map(item => item.month),
                datasets: [{
                    label: 'Revenue ($)',
                    data: revenueData.map(item => item.revenue),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Enrollments',
                    data: revenueData.map(item => item.enrollments),
                    borderColor: '#2575fc',
                    backgroundColor: 'rgba(37, 117, 252, 0.1)',
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        position: 'left'
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        grid: {
                            drawOnChartArea: false
                        },
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });

        // Registration Chart
        const registrationData = <?= json_encode($registrationData) ?>;
        const registrationCtx = document.getElementById('registrationChart').getContext('2d');
        new Chart(registrationCtx, {
            type: 'bar',
            data: {
                labels: registrationData.map(item => item.month),
                datasets: [{
                    label: 'Students',
                    data: registrationData.map(item => item.students),
                    backgroundColor: '#17a2b8'
                }, {
                    label: 'Instructors',
                    data: registrationData.map(item => item.instructors),
                    backgroundColor: '#ffc107'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: true
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });

        // Excel Export Functionality
        let exportData = JSON.parse(document.getElementById('exportData').textContent);

        function openExportModal() {
            document.getElementById('exportModal').style.display = 'block';
            updatePreview();
        }

        function closeExportModal() {
            document.getElementById('exportModal').style.display = 'none';
        }

        function updatePreview() {
            const filteredData = getFilteredData();
            const totalRevenue = filteredData.reduce((sum, item) => sum + parseFloat(item.course_fee), 0);
            
            document.getElementById('preview_count').textContent = `${filteredData.length} records will be exported`;
            document.getElementById('preview_revenue').textContent = `Total Revenue: ${totalRevenue.toFixed(2)}`;
        }

        function getFilteredData() {
            let filtered = [...exportData];

            // Apply role filters
            const studentsOnly = document.getElementById('filter_students').checked;
            const instructorsOnly = document.getElementById('filter_instructors').checked;
            
            if (studentsOnly && !instructorsOnly) {
                filtered = filtered.filter(item => item.user_role === 'student');
            } else if (instructorsOnly && !studentsOnly) {
                filtered = filtered.filter(item => item.user_role === 'instructor');
            }

            // Apply payment status filters
            const paidOnly = document.getElementById('filter_paid').checked;
            const pendingOnly = document.getElementById('filter_pending').checked;
            
            if (paidOnly && !pendingOnly) {
                filtered = filtered.filter(item => item.payment_status === 'completed');
            } else if (pendingOnly && !paidOnly) {
                filtered = filtered.filter(item => item.payment_status === 'pending' || !item.payment_status);
            }

            // Apply date range filters
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            
            if (startDate) {
                filtered = filtered.filter(item => new Date(item.enrollment_date) >= new Date(startDate));
            }
            
            if (endDate) {
                filtered = filtered.filter(item => new Date(item.enrollment_date) <= new Date(endDate));
            }

            return filtered;
        }

        function performExcelExport() {
            const filteredData = getFilteredData();
            
            if (filteredData.length === 0) {
                alert('No data to export based on selected filters.');
                return;
            }

            // Get selected fields
            const fields = [];
            const fieldMapping = {
                'field_user_name': { key: 'user_name', header: 'User Name' },
                'field_user_email': { key: 'user_email', header: 'User Email' },
                'field_course_title': { key: 'course_title', header: 'Course Title' },
                'field_course_fee': { key: 'course_fee', header: 'Course Fee ($)' },
                'field_enrollment_date': { key: 'enrollment_date', header: 'Enrollment Date' },
                'field_course_expiry': { key: 'course_expiry', header: 'Course Expiry' },
                'field_payment_status': { key: 'payment_status', header: 'Payment Status' },
                'field_user_role': { key: 'user_role', header: 'User Role' }
            };

            Object.keys(fieldMapping).forEach(fieldId => {
                if (document.getElementById(fieldId).checked) {
                    fields.push(fieldMapping[fieldId]);
                }
            });

            // Create Excel data
            const excelData = [];
            
            // Add headers
            const headers = fields.map(field => field.header);
            excelData.push(headers);

            // Add data rows
            filteredData.forEach(item => {
                const row = fields.map(field => {
                    let value = item[field.key];
                    
                    // Format specific fields
                    if (field.key === 'course_fee') {
                        value = parseFloat(value).toFixed(2);
                    } else if (field.key === 'enrollment_date' || field.key === 'course_expiry') {
                        value = new Date(value).toLocaleDateString();
                    } else if (field.key === 'payment_status') {
                        value = value || 'Not Specified';
                    }
                    
                    return value;
                });
                excelData.push(row);
            });

            // Create workbook and worksheet
            const wb = XLSX.utils.book_new();
            const ws = XLSX.utils.aoa_to_sheet(excelData);

            // Set column widths
            const colWidths = fields.map(field => {
                switch(field.key) {
                    case 'user_name': return { wch: 20 };
                    case 'user_email': return { wch: 25 };
                    case 'course_title': return { wch: 30 };
                    case 'course_fee': return { wch: 12 };
                    case 'enrollment_date': return { wch: 15 };
                    case 'course_expiry': return { wch: 15 };
                    case 'payment_status': return { wch: 15 };
                    case 'user_role': return { wch: 12 };
                    default: return { wch: 15 };
                }
            });
            ws['!cols'] = colWidths;

            // Style the header row
            const range = XLSX.utils.decode_range(ws['!ref']);
            for (let col = range.s.c; col <= range.e.c; col++) {
                const cellAddress = XLSX.utils.encode_cell({ r: 0, c: col });
                if (!ws[cellAddress]) continue;
                ws[cellAddress].s = {
                    fill: { fgColor: { rgb: "2575fc" } },
                    font: { bold: true, color: { rgb: "ffffff" } },
                    alignment: { horizontal: "center" }
                };
            }

            // Add worksheet to workbook
            XLSX.utils.book_append_sheet(wb, ws, "Enrollment Data");

            // Generate filename with timestamp
            const now = new Date();
            const timestamp = now.toISOString().slice(0, 19).replace(/[:.]/g, '-');
            const filename = `enrollment_data_${timestamp}.xlsx`;

            // Save file
            XLSX.writeFile(wb, filename);

            // Close modal and show success message
            closeExportModal();
            
            // Show success notification
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #28a745;
                color: white;
                padding: 15px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 3000;
                font-family: inherit;
                font-size: 14px;
                animation: slideIn 0.3s ease;
            `;
            notification.innerHTML = `
                <strong>✅ Export Successful!</strong><br>
                ${filteredData.length} records exported to ${filename}
            `;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.remove();
            }, 5000);
        }

        // Add event listeners for filter updates
        document.addEventListener('DOMContentLoaded', function() {
            // Add change listeners to all filter inputs
            const filterInputs = document.querySelectorAll('#exportModal input[type="checkbox"], #exportModal input[type="date"]');
            filterInputs.forEach(input => {
                input.addEventListener('change', updatePreview);
            });

            // Set default date range (last 30 days)
            const endDate = new Date();
            const startDate = new Date();
            startDate.setDate(startDate.getDate() - 30);
            
            document.getElementById('end_date').value = endDate.toISOString().split('T')[0];
            // Leave start date empty by default to show all data
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('exportModal');
            if (event.target === modal) {
                closeExportModal();
            }
        }

        // Utility Functions
        function exportToCSV() {
            const data = getFilteredData();
            if (data.length === 0) {
                alert('No data to export.');
                return;
            }

            let csv = 'User Name,User Email,Course Title,Course Fee,Enrollment Date,Course Expiry,Payment Status,User Role\n';
            
            data.forEach(row => {
                const csvRow = [
                    `"${row.user_name}"`,
                    `"${row.user_email}"`,
                    `"${row.course_title}"`,
                    row.course_fee,
                    `"${new Date(row.enrollment_date).toLocaleDateString()}"`,
                    `"${new Date(row.course_expiry).toLocaleDateString()}"`,
                    `"${row.payment_status || 'Not Specified'}"`,
                    `"${row.user_role}"`
                ].join(',');
                csv += csvRow + '\n';
            });

            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', `enrollment_data_${new Date().toISOString().slice(0, 10)}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function printReport() {
            window.print();
        }

        function refreshData() {
            location.reload();
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>