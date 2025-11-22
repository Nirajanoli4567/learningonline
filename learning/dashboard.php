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
$user_id = $_SESSION["user_id"];
$user_name = isset($_SESSION["name"]) ? $_SESSION["name"] : "Student";

// ====== Fetch Student Stats ======
$totalEnrolledCourses = $conn->query("
    SELECT COUNT(*) AS cnt 
    FROM enrollments 
    WHERE user_id = $user_id
")->fetch_assoc()["cnt"];

$completedVideos = $conn->query("
    SELECT COUNT(*) AS cnt 
    FROM video_progress vp
    JOIN videos v ON vp.video_id = v.id
    JOIN enrollments e ON v.course_id = e.course_id
    WHERE vp.user_id = $user_id AND vp.completed = 1 AND e.user_id = $user_id
")->fetch_assoc()["cnt"];

$totalWatchTime = $conn->query("
    SELECT IFNULL(SUM(vp.watched_percentage * CAST(SUBSTRING_INDEX(v.duration, ':', 1) AS UNSIGNED) * 60 + 
                      CAST(SUBSTRING_INDEX(v.duration, ':', -1) AS UNSIGNED)), 0) / 100 AS total_minutes
    FROM video_progress vp
    JOIN videos v ON vp.video_id = v.id
    JOIN enrollments e ON v.course_id = e.course_id
    WHERE vp.user_id = $user_id AND e.user_id = $user_id AND v.duration IS NOT NULL AND v.duration != ''
")->fetch_assoc()["total_minutes"] ?: 0;

$averageProgress = $conn->query("
    SELECT IFNULL(AVG(course_progress.progress), 0) AS avg_progress
    FROM (
        SELECT 
            e.course_id,
            CASE 
                WHEN total_videos.video_count > 0 
                THEN (completed_videos.completed_count * 100.0 / total_videos.video_count)
                ELSE 0 
            END as progress
        FROM enrollments e
        LEFT JOIN (
            SELECT course_id, COUNT(*) as video_count
            FROM videos 
            WHERE is_active = 1
            GROUP BY course_id
        ) total_videos ON e.course_id = total_videos.course_id
        LEFT JOIN (
            SELECT v.course_id, COUNT(*) as completed_count
            FROM video_progress vp
            JOIN videos v ON vp.video_id = v.id
            WHERE vp.user_id = $user_id AND vp.completed = 1
            GROUP BY v.course_id
        ) completed_videos ON e.course_id = completed_videos.course_id
        WHERE e.user_id = $user_id
    ) course_progress
")->fetch_assoc()["avg_progress"];

// Format watch time
$hours = floor($totalWatchTime / 60);
$minutes = $totalWatchTime % 60;
$watchTimeFormatted = $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";

// ====== Recent Activity (Recent Videos Watched) ======
$recentActivity = $conn->query("
    SELECT 
        v.title as video_title,
        c.title as course_title,
        vp.watched_percentage,
        vp.completed,
        vp.last_watched_at,
        v.id as video_id
    FROM video_progress vp
    JOIN videos v ON vp.video_id = v.id
    JOIN courses c ON v.course_id = c.id
    JOIN enrollments e ON c.id = e.course_id AND e.user_id = $user_id
    WHERE vp.user_id = $user_id
    ORDER BY vp.last_watched_at DESC
    LIMIT 5
");

// ====== Course Progress ======
$courseProgress = $conn->query("
    SELECT 
        c.title,
        c.id,
        IFNULL(total_videos.video_count, 0) as total_videos,
        IFNULL(completed_videos.completed_count, 0) as completed_videos,
        CASE 
            WHEN IFNULL(total_videos.video_count, 0) > 0 
            THEN (IFNULL(completed_videos.completed_count, 0) * 100.0 / total_videos.video_count)
            ELSE 0 
        END as progress_percentage,
        e.enrolled_at
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    LEFT JOIN (
        SELECT course_id, COUNT(*) as video_count
        FROM videos 
        WHERE is_active = 1
        GROUP BY course_id
    ) total_videos ON c.id = total_videos.course_id
    LEFT JOIN (
        SELECT v.course_id, COUNT(*) as completed_count
        FROM video_progress vp
        JOIN videos v ON vp.video_id = v.id
        WHERE vp.user_id = $user_id AND vp.completed = 1
        GROUP BY v.course_id
    ) completed_videos ON c.id = completed_videos.course_id
    WHERE e.user_id = $user_id
    ORDER BY e.enrolled_at DESC
");

// Get user data for navbar profile photo
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
        /* Base Styles & Variables */
        * {
            box-sizing: border-box;
        }

        :root {
            --primary: #28a745;
            --secondary: #20c997;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --purple: #6f42c1;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            
            /* Responsive spacing */
            --padding-sm: 12px;
            --padding-md: 20px;
            --padding-lg: 25px;
            --margin-sm: 15px;
            --margin-md: 20px;
            --margin-lg: 25px;
            --border-radius: 12px;
            --shadow: 0 4px 15px rgba(0,0,0,0.08);
            --shadow-hover: 0 8px 25px rgba(0,0,0,0.15);
        }

        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--light);
            line-height: 1.6;
            color: var(--dark);
        }
        
        /* Main Content Styling */
        .main-content { 
            padding: var(--padding-md);
            background: var(--light);
            min-height: 100vh;
        }
        
        .main-content h1 { 
            margin: 0 0 var(--margin-md) 0; 
            color: var(--dark);
            font-size: clamp(20px, 5vw, 26px);
            font-weight: 600;
        }
        
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: var(--padding-md);
            border-radius: var(--border-radius);
            margin-bottom: var(--margin-lg);
            box-shadow: var(--shadow);
            animation: fadeInUp 0.6s ease;
        }
        
        .welcome-banner h2 {
            margin: 0 0 8px 0;
            font-size: clamp(18px, 4vw, 22px);
            font-weight: 600;
            color: #ffffff;
        }
        
        .welcome-banner p {
            margin: 0;
            opacity: 0.9;
            font-size: clamp(14px, 3vw, 15px);
            color: #ffffff;
        }
        
        /* Stats Cards - Responsive Grid */
        .cards { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 15px; 
            margin-bottom: var(--margin-lg); 
        }
        
        .card { 
            background: var(--white); 
            padding: var(--padding-md); 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow); 
            text-align: center; 
            animation: fadeInUp 0.6s ease; 
            transition: all 0.3s ease;
            border-top: 4px solid var(--primary);
        }
        
        .card:hover { 
            transform: translateY(-3px); 
            box-shadow: var(--shadow-hover); 
        }
        
        .card h3 { 
            margin: 0 0 8px 0; 
            color: var(--primary); 
            font-size: clamp(22px, 6vw, 26px);
            font-weight: 700;
        }
        
        .card p { 
            color: #666; 
            margin: 0;
            font-size: clamp(12px, 3vw, 14px);
            font-weight: 500;
        }
        
        .card.progress-card {
            border-top-color: var(--info);
        }
        
        .card.progress-card h3 {
            color: var(--info);
        }
        
        .card.achievement-card {
            border-top-color: var(--warning);
        }
        
        .card.achievement-card h3 {
            color: var(--warning);
        }
        
        .card.time-card {
            border-top-color: var(--purple);
        }
        
        .card.time-card h3 {
            color: var(--purple);
        }
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background: var(--light-gray);
            border-radius: 3px;
            margin: 8px 0 5px 0;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 3px;
            transition: width 0.8s ease;
        }
        
        .section-title {
            font-size: clamp(18px, 4vw, 20px);
            font-weight: 600;
            color: var(--dark);
            margin: var(--margin-lg) 0 var(--margin-sm) 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .section-title::before {
            content: "📈";
            font-size: clamp(18px, 4vw, 22px);
        }
        
        /* Table Responsive Wrapper */
        .table-wrapper {
            overflow-x: auto;
            margin-bottom: var(--margin-lg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            background: var(--white);
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            background: var(--white); 
            animation: fadeInUp 0.8s ease;
            min-width: 600px;
        }
        
        table th, table td { 
            padding: 12px 8px; 
            text-align: left; 
            font-size: clamp(12px, 3vw, 14px);
            word-wrap: break-word;
        }
        
        table th { 
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: #ffffff !important;
            font-weight: 600;
            white-space: nowrap;
        }
        
        table td {
            color: #343a40 !important;
            background: #ffffff;
        }
        
        table tr:nth-child(even) td { 
            background: #f8f9fa; 
        }
        
        table tr:hover td {
            background: #e8f5e8;
        }
        
        /* Status Badges */
        .status-completed {
            color: var(--success);
            font-weight: 600;
            font-size: clamp(11px, 2.5vw, 13px);
            white-space: nowrap;
        }
        
        .status-in-progress {
            color: var(--warning);
            font-weight: 600;
            font-size: clamp(11px, 2.5vw, 13px);
            white-space: nowrap;
        }
        
        .status-not-started {
            color: var(--gray);
            font-weight: 600;
            font-size: clamp(11px, 2.5vw, 13px);
            white-space: nowrap;
        }
        
        .course-progress-bar {
            width: 60px;
            height: 6px;
            background: var(--light-gray);
            border-radius: 3px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 8px;
        }
        
        .course-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 3px;
            transition: width 0.8s ease;
        }
        
        .progress-text {
            font-size: clamp(11px, 2.5vw, 12px);
            vertical-align: middle;
            color: #343a40;
        }
        
        .btn {
            background: var(--primary);
            color: white;
            padding: 6px 10px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: clamp(11px, 2.5vw, 13px);
            font-weight: 500;
            transition: all 0.3s ease;
            white-space: nowrap;
            display: inline-block;
            text-align: center;
        }
        
        .btn:hover {
            background: #1e7e34;
            transform: translateY(-1px);
        }
        
        .empty-state {
            text-align: center;
            padding: 30px var(--padding-md);
            color: var(--gray);
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }
        
        .empty-state h3 {
            margin: 0 0 8px 0;
            font-size: clamp(16px, 4vw, 18px);
            color: var(--dark);
        }
        
        .empty-state p {
            margin: 0;
            font-size: clamp(13px, 3vw, 14px);
        }
        
        /* Mobile Card View for Tables */
        .mobile-cards {
            display: none;
        }
        
        .mobile-card {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: var(--padding-md);
            margin-bottom: 15px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary);
        }
        
        .mobile-card-header {
            font-weight: 600;
            font-size: 16px;
            color: var(--dark);
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .mobile-card-body {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .mobile-card-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 0;
            border-bottom: 1px solid #f1f1f1;
        }
        
        .mobile-card-row:last-child {
            border-bottom: none;
        }
        
        .mobile-card-label {
            font-weight: 500;
            color: var(--gray);
            font-size: 13px;
        }
        
        .mobile-card-value {
            font-weight: 500;
            color: var(--dark);
            font-size: 13px;
            text-align: right;
        }
        
        @keyframes fadeInUp { 
            from { opacity: 0; transform: translateY(30px);} 
            to { opacity: 1; transform: translateY(0);} 
        }
        
        /* Tablet Styles */
        @media (max-width: 1024px) {
            .cards {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .main-content {
                padding: var(--padding-sm);
            }
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) { 
            .main-content {
                padding: var(--padding-sm);
            }
            
            .cards {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            
            .welcome-banner {
                padding: var(--padding-sm);
                margin-bottom: var(--margin-md);
            }
            
            .card {
                padding: var(--padding-sm);
            }
            
            .section-title {
                margin: var(--margin-md) 0 var(--margin-sm) 0;
            }
            
            /* Hide desktop table, show mobile cards */
            .table-wrapper {
                display: none;
            }
            
            .mobile-cards {
                display: block;
            }
            
            table th, table td {
                padding: 8px 6px;
                font-size: 12px;
            }
            
            .course-progress-bar {
                width: 50px;
                height: 5px;
            }
            
            .btn {
                padding: 5px 8px;
                font-size: 11px;
            }
        }
        
        /* Extra Small Mobile */
        @media (max-width: 480px) {
            .cards {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .main-content {
                padding: 10px;
            }
            
            .welcome-banner {
                padding: 15px;
            }
            
            .card {
                padding: 15px;
            }
            
            .mobile-card {
                padding: 15px;
                margin-bottom: 12px;
            }
            
            .mobile-card-header {
                font-size: 14px;
                flex-direction: column;
                gap: 8px;
                align-items: stretch;
            }
        }
        
        /* Landscape Mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .cards {
                grid-template-columns: repeat(4, 1fr);
            }
            
            .main-content {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <?php include 'stdnavbar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="welcome-banner">
            <h2>Welcome back, <?= htmlspecialchars($user_name) ?>! 👋</h2>
            <p>Ready to continue your learning journey? Keep up the great work!</p>
        </div>

        <!-- Stats Cards -->
        <div class="cards">
            <div class="card">
                <h3><?= $totalEnrolledCourses ?></h3>
                <p>Enrolled Courses</p>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 100%;"></div>
                </div>
            </div>
            <div class="card progress-card">
                <h3><?= round($averageProgress, 1) ?>%</h3>
                <p>Average Progress</p>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= $averageProgress ?>%;"></div>
                </div>
            </div>
            <div class="card achievement-card">
                <h3><?= $completedVideos ?></h3>
                <p>Videos Completed</p>
            </div>
            <div class="card time-card">
                <h3><?= $watchTimeFormatted ?></h3>
                <p>Total Watch Time</p>
            </div>
        </div>

        <!-- Course Progress -->
        <h2 class="section-title">My Course Progress</h2>
        <?php if ($courseProgress->num_rows > 0): ?>
        
        <!-- Desktop Table View -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Progress</th>
                        <th>Videos</th>
                        <th>Status</th>
                        <th>Enrolled</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $courseProgress->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['title']) ?></td>
                        <td>
                            <div class="course-progress-bar">
                                <div class="course-progress-fill" style="width: <?= $row['progress_percentage'] ?>%;"></div>
                            </div>
                            <span class="progress-text"><?= round($row['progress_percentage'], 1) ?>%</span>
                        </td>
                        <td><?= $row['completed_videos'] ?> / <?= $row['total_videos'] ?></td>
                        <td>
                            <?php if ($row['progress_percentage'] == 100): ?>
                                <span class="status-completed">✓ Completed</span>
                            <?php elseif ($row['progress_percentage'] > 0): ?>
                                <span class="status-in-progress">📚 In Progress</span>
                            <?php else: ?>
                                <span class="status-not-started">⭕ Not Started</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M j, Y', strtotime($row['enrolled_at'])) ?></td>
                        <td>
                            <a href="student_videos.php" class="btn">Continue</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View -->
        <div class="mobile-cards">
            <?php 
            $courseProgress->data_seek(0);
            while ($row = $courseProgress->fetch_assoc()): 
            ?>
            <div class="mobile-card">
                <div class="mobile-card-header">
                    <span><?= htmlspecialchars($row['title']) ?></span>
                    <a href="student_videos.php" class="btn">Continue</a>
                </div>
                <div class="mobile-card-body">
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Progress</span>
                        <span class="mobile-card-value">
                            <div class="course-progress-bar">
                                <div class="course-progress-fill" style="width: <?= $row['progress_percentage'] ?>%;"></div>
                            </div>
                            <?= round($row['progress_percentage'], 1) ?>%
                        </span>
                    </div>
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Videos</span>
                        <span class="mobile-card-value"><?= $row['completed_videos'] ?> / <?= $row['total_videos'] ?></span>
                    </div>
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Status</span>
                        <span class="mobile-card-value">
                            <?php if ($row['progress_percentage'] == 100): ?>
                                <span class="status-completed">✓ Completed</span>
                            <?php elseif ($row['progress_percentage'] > 0): ?>
                                <span class="status-in-progress">📚 In Progress</span>
                            <?php else: ?>
                                <span class="status-not-started">⭕ Not Started</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Enrolled</span>
                        <span class="mobile-card-value"><?= date('M j, Y', strtotime($row['enrolled_at'])) ?></span>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <?php else: ?>
        <div class="empty-state">
            <h3>No Courses Enrolled</h3>
            <p>Contact your administrator to get enrolled in courses.</p>
        </div>
        <?php endif; ?>

        <!-- Recent Activity -->
        <?php if ($recentActivity->num_rows > 0): ?>
        <h2 class="section-title">Recent Activity</h2>
        
        <!-- Desktop Table View -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Video</th>
                        <th>Course</th>
                        <th>Progress</th>
                        <th>Status</th>
                        <th>Last Watched</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $recentActivity->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['video_title']) ?></td>
                        <td><?= htmlspecialchars($row['course_title']) ?></td>
                        <td>
                            <div class="course-progress-bar">
                                <div class="course-progress-fill" style="width: <?= $row['watched_percentage'] ?>%;"></div>
                            </div>
                            <span class="progress-text"><?= round($row['watched_percentage'], 1) ?>%</span>
                        </td>
                        <td>
                            <?php if ($row['completed']): ?>
                                <span class="status-completed">✓ Completed</span>
                            <?php elseif ($row['watched_percentage'] > 0): ?>
                                <span class="status-in-progress">📺 Watching</span>
                            <?php else: ?>
                                <span class="status-not-started">⭕ Not Started</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M j, Y g:i A', strtotime($row['last_watched_at'])) ?></td>
                        <td>
                            <a href="student_videos.php?video=<?= $row['video_id'] ?>" class="btn">
                                <?= $row['completed'] ? 'Review' : 'Continue' ?>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View for Recent Activity -->
        <div class="mobile-cards">
            <?php 
            $recentActivity->data_seek(0);
            while ($row = $recentActivity->fetch_assoc()): 
            ?>
            <div class="mobile-card">
                <div class="mobile-card-header">
                    <span><?= htmlspecialchars($row['video_title']) ?></span>
                    <a href="student_videos.php?video=<?= $row['video_id'] ?>" class="btn">
                        <?= $row['completed'] ? 'Review' : 'Continue' ?>
                    </a>
                </div>
                <div class="mobile-card-body">
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Course</span>
                        <span class="mobile-card-value"><?= htmlspecialchars($row['course_title']) ?></span>
                    </div>
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Progress</span>
                        <span class="mobile-card-value">
                            <div class="course-progress-bar">
                                <div class="course-progress-fill" style="width: <?= $row['watched_percentage'] ?>%;"></div>
                            </div>
                            <?= round($row['watched_percentage'], 1) ?>%
                        </span>
                    </div>
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Status</span>
                        <span class="mobile-card-value">
                            <?php if ($row['completed']): ?>
                                <span class="status-completed">✓ Completed</span>
                            <?php elseif ($row['watched_percentage'] > 0): ?>
                                <span class="status-in-progress">📺 Watching</span>
                            <?php else: ?>
                                <span class="status-not-started">⭕ Not Started</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">Last Watched</span>
                        <span class="mobile-card-value"><?= date('M j, Y g:i A', strtotime($row['last_watched_at'])) ?></span>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Smooth scroll for progress bars animation on load
        window.addEventListener('load', function() {
            const progressBars = document.querySelectorAll('.progress-fill, .course-progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                setTimeout(() => {
                    bar.style.width = width;
                }, 500);
            });
        });

        // Touch-friendly interactions for mobile
        if ('ontouchstart' in window) {
            document.querySelectorAll('.card, .mobile-card').forEach(card => {
                card.addEventListener('touchstart', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                
                card.addEventListener('touchend', function() {
                    this.style.transform = '';
                });
            });
        }

        // Responsive table handling
        function handleResize() {
            const isMobile = window.innerWidth <= 768;
            const tables = document.querySelectorAll('.table-wrapper');
            const mobileCards = document.querySelectorAll('.mobile-cards');
            
            if (isMobile) {
                tables.forEach(table => table.style.display = 'none');
                mobileCards.forEach(cards => cards.style.display = 'block');
            } else {
                tables.forEach(table => table.style.display = 'block');
                mobileCards.forEach(cards => cards.style.display = 'none');
            }
        }

        // Initial check and resize listener
        handleResize();
        window.addEventListener('resize', handleResize);
    </script>
</body>
</html>
<?php $conn->close(); ?>
