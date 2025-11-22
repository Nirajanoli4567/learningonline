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

// Get enrolled courses with detailed information
$courses_query = $conn->query("
    SELECT 
        c.*,
        e.enrolled_at,
        u.name as instructor_name,
        -- Video statistics
        IFNULL(total_videos.video_count, 0) as total_videos,
        IFNULL(completed_videos.completed_count, 0) as completed_videos,
        IFNULL(in_progress_videos.progress_count, 0) as in_progress_videos,
        -- Progress calculation
        CASE 
            WHEN IFNULL(total_videos.video_count, 0) > 0 
            THEN (IFNULL(completed_videos.completed_count, 0) * 100.0 / total_videos.video_count)
            ELSE 0 
        END as progress_percentage,
        -- Total watch time for this course
        IFNULL(course_watch_time.total_minutes, 0) as total_watch_time,
        -- Last activity
        latest_activity.last_watched_at,
        latest_activity.last_video_title
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    LEFT JOIN users u ON c.created_by = u.id
    -- Count total videos in each course
    LEFT JOIN (
        SELECT course_id, COUNT(*) as video_count
        FROM videos 
        WHERE is_active = 1
        GROUP BY course_id
    ) total_videos ON c.id = total_videos.course_id
    -- Count completed videos per course
    LEFT JOIN (
        SELECT v.course_id, COUNT(*) as completed_count
        FROM video_progress vp
        JOIN videos v ON vp.video_id = v.id
        WHERE vp.user_id = $user_id AND vp.completed = 1
        GROUP BY v.course_id
    ) completed_videos ON c.id = completed_videos.course_id
    -- Count in-progress videos per course
    LEFT JOIN (
        SELECT v.course_id, COUNT(*) as progress_count
        FROM video_progress vp
        JOIN videos v ON vp.video_id = v.id
        WHERE vp.user_id = $user_id AND vp.completed = 0 AND vp.watched_percentage > 0
        GROUP BY v.course_id
    ) in_progress_videos ON c.id = in_progress_videos.course_id
    -- Calculate total watch time per course
    LEFT JOIN (
        SELECT 
            v.course_id,
            SUM(vp.watched_percentage * CAST(SUBSTRING_INDEX(v.duration, ':', 1) AS UNSIGNED) * 60 + 
                CAST(SUBSTRING_INDEX(v.duration, ':', -1) AS UNSIGNED)) / 100 as total_minutes
        FROM video_progress vp
        JOIN videos v ON vp.video_id = v.id
        WHERE vp.user_id = $user_id AND v.duration IS NOT NULL AND v.duration != ''
        GROUP BY v.course_id
    ) course_watch_time ON c.id = course_watch_time.course_id
    -- Get latest activity per course
    LEFT JOIN (
        SELECT 
            v.course_id,
            MAX(vp.last_watched_at) as last_watched_at,
            SUBSTRING_INDEX(GROUP_CONCAT(v.title ORDER BY vp.last_watched_at DESC), ',', 1) as last_video_title
        FROM video_progress vp
        JOIN videos v ON vp.video_id = v.id
        WHERE vp.user_id = $user_id
        GROUP BY v.course_id
    ) latest_activity ON c.id = latest_activity.course_id
    WHERE e.user_id = $user_id
    ORDER BY e.enrolled_at DESC
");
// Get user data for navbar profile photo
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Get overall statistics
$total_courses = $courses_query->num_rows;
$total_completed = 0;
$total_in_progress = 0;
$total_watch_minutes = 0;

// Calculate totals
$courses_data = [];
while ($course = $courses_query->fetch_assoc()) {
    $courses_data[] = $course;
    if ($course['progress_percentage'] == 100) {
        $total_completed++;
    } elseif ($course['progress_percentage'] > 0) {
        $total_in_progress++;
    }
    $total_watch_minutes += $course['total_watch_time'];
}

// Format total watch time
$total_hours = floor($total_watch_minutes / 60);
$remaining_minutes = $total_watch_minutes % 60;
$total_watch_formatted = $total_hours > 0 ? "{$total_hours}h {$remaining_minutes}m" : "{$remaining_minutes}m";

// Get recent achievements (mock data - you can implement a real achievements system)
$achievements = [
    ['title' => 'First Video', 'description' => 'Completed your first video', 'icon' => '🎬', 'earned' => true],
    ['title' => 'Quick Learner', 'description' => 'Completed 5 videos in a day', 'icon' => '⚡', 'earned' => true],
    ['title' => 'Course Completer', 'description' => 'Completed your first course', 'icon' => '🏆', 'earned' => $total_completed > 0],
    ['title' => 'Dedicated Student', 'description' => 'Watched 10+ hours of content', 'icon' => '📚', 'earned' => $total_hours >= 10],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - Learning Portal</title>
    <style>
        /* Main Content Styling */
        :root {
            --primary: #28a745;
            --secondary: #20c997;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
        }
        
        .main-content { 
            padding: 20px;
            background: var(--light);
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            animation: fadeInUp 0.6s ease;
        }
        
        .page-header h1 {
            margin: 0 0 8px 0;
            font-size: 28px;
            font-weight: 700;
        }
        
        .page-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 15px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: var(--white);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            text-align: center;
            animation: fadeInUp 0.6s ease;
            transition: all 0.3s ease;
            border-top: 4px solid var(--primary);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }
        
        .stat-card h3 {
            margin: 0 0 8px 0;
            color: var(--primary);
            font-size: 24px;
            font-weight: 700;
        }
        
        .stat-card p {
            margin: 0;
            color: #666;
            font-size: 13px;
            font-weight: 500;
        }
        
        .stat-card.completed { border-top-color: var(--success); }
        .stat-card.completed h3 { color: var(--success); }
        
        .stat-card.progress { border-top-color: var(--warning); }
        .stat-card.progress h3 { color: var(--warning); }
        
        .stat-card.time { border-top-color: var(--info); }
        .stat-card.time h3 { color: var(--info); }
        
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .course-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            animation: fadeInUp 0.8s ease;
            transition: all 0.3s ease;
        }
        
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }
        
        .course-thumbnail {
            height: 160px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .course-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .course-progress-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: rgba(0,0,0,0.3);
        }
        
        .course-progress-bar {
            height: 100%;
            background: var(--success);
            transition: width 0.8s ease;
        }
        
        .course-content {
            padding: 20px;
        }
        
        .course-title {
            margin: 0 0 8px 0;
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            line-height: 1.4;
        }
        
        .course-instructor {
            color: #666;
            font-size: 13px;
            margin-bottom: 12px;
        }
        
        .course-description {
            color: #555;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .course-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 15px;
        }
        
        .course-stat {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        
        .course-stat h4 {
            margin: 0 0 4px 0;
            color: var(--primary);
            font-size: 14px;
            font-weight: 600;
        }
        
        .course-stat p {
            margin: 0;
            color: #666;
            font-size: 11px;
        }
        
        .course-progress {
            margin-bottom: 15px;
        }
        
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }
        
        .progress-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .progress-percentage {
            font-size: 13px;
            font-weight: 600;
            color: var(--primary);
        }
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 3px;
            transition: width 0.8s ease;
        }
        
        .course-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #1e7e34;
            transform: translateY(-1px);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .achievements-section {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            padding: 20px;
            margin-bottom: 25px;
            animation: fadeInUp 0.8s ease;
        }
        
        .achievements-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
        }
        
        .achievements-header h2 {
            margin: 0;
            color: var(--dark);
            font-size: 20px;
            font-weight: 600;
        }
        
        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
        }
        
        .achievement-item {
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .achievement-item.earned {
            background: linear-gradient(135deg, var(--success), var(--info));
            color: white;
        }
        
        .achievement-item.locked {
            background: #f8f9fa;
            color: #666;
            opacity: 0.6;
        }
        
        .achievement-icon {
            font-size: 28px;
            margin-bottom: 8px;
            display: block;
        }
        
        .achievement-title {
            font-weight: 600;
            margin-bottom: 4px;
            font-size: 13px;
        }
        
        .achievement-description {
            font-size: 11px;
            opacity: 0.9;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
        }
        
        .empty-state h2 {
            margin: 0 0 12px 0;
            color: var(--dark);
            font-size: 22px;
        }
        
        .empty-state p {
            margin: 0 0 15px 0;
            color: #666;
            font-size: 14px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            overflow-x: auto;
            padding-bottom: 5px;
        }
        
        .filter-tab {
            padding: 8px 16px;
            background: var(--white);
            border: 2px solid #e9ecef;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 13px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        
        .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .filter-tab:hover {
            border-color: var(--primary);
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .page-header {
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .page-header h1 {
                font-size: 22px;
            }
            
            .page-header p {
                font-size: 14px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                gap: 15px;
                margin-bottom: 20px;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .stat-card h3 {
                font-size: 20px;
            }
            
            .courses-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .course-thumbnail {
                height: 140px;
                font-size: 36px;
            }
            
            .course-content {
                padding: 15px;
            }
            
            .course-stats {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            
            .achievements-section {
                padding: 15px;
            }
            
            .achievements-grid {
                grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
                gap: 10px;
            }
            
            .achievement-icon {
                font-size: 24px;
            }
            
            .filter-tabs {
                gap: 6px;
                margin-bottom: 15px;
            }
            
            .filter-tab {
                padding: 6px 12px;
                font-size: 12px;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 12px;
            }
            
            .page-header {
                padding: 15px;
            }
            
            .page-header h1 {
                font-size: 20px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .course-thumbnail {
                height: 120px;
                font-size: 32px;
            }
            
            .course-content {
                padding: 12px;
            }
            
            .course-actions {
                flex-direction: column;
                gap: 6px;
            }
            
            .btn {
                padding: 8px;
                font-size: 12px;
            }
            
            .achievements-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .achievement-item {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <?php include 'stdnavbar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1>My Learning Journey</h1>
            <p>Track your progress across all enrolled courses and continue your learning adventure</p>
        </div>

        <!-- Statistics Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?= $total_courses ?></h3>
                <p>Total Courses</p>
            </div>
            <div class="stat-card completed">
                <h3><?= $total_completed ?></h3>
                <p>Completed Courses</p>
            </div>
            <div class="stat-card progress">
                <h3><?= $total_in_progress ?></h3>
                <p>In Progress</p>
            </div>
            <div class="stat-card time">
                <h3><?= $total_watch_formatted ?></h3>
                <p>Total Watch Time</p>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <div class="filter-tab active" onclick="filterCourses('all')">All Courses</div>
            <div class="filter-tab" onclick="filterCourses('in-progress')">In Progress</div>
            <div class="filter-tab" onclick="filterCourses('completed')">Completed</div>
            <div class="filter-tab" onclick="filterCourses('not-started')">Not Started</div>
        </div>

        <?php if (!empty($courses_data)): ?>
        <!-- Courses Grid -->
        <div class="courses-grid">
            <?php foreach ($courses_data as $course): ?>
            <div class="course-card" data-status="<?= $course['progress_percentage'] == 100 ? 'completed' : ($course['progress_percentage'] > 0 ? 'in-progress' : 'not-started') ?>">
                <div class="course-thumbnail">
                    <?php if (!empty($course['thumbnail']) && file_exists($course['thumbnail'])): ?>
                        <img src="<?= htmlspecialchars($course['thumbnail']) ?>" alt="Course Thumbnail">
                    <?php else: ?>
                        📚
                    <?php endif; ?>
                    <div class="course-progress-overlay">
                        <div class="course-progress-bar" style="width: <?= $course['progress_percentage'] ?>%;"></div>
                    </div>
                </div>
                
                <div class="course-content">
                    <h3 class="course-title"><?= htmlspecialchars($course['title']) ?></h3>
                    <?php if ($course['instructor_name']): ?>
                    <div class="course-instructor">👨‍🏫 Instructor: <?= htmlspecialchars($course['instructor_name']) ?></div>
                    <?php endif; ?>
                    
                    <div class="course-description">
                        <?= htmlspecialchars($course['description']) ?>
                    </div>
                    
                    <div class="course-stats">
                        <div class="course-stat">
                            <h4><?= $course['completed_videos'] ?>/<?= $course['total_videos'] ?></h4>
                            <p>Videos Completed</p>
                        </div>
                        <div class="course-stat">
                            <h4><?= $course['total_watch_time'] > 0 ? (floor($course['total_watch_time'] / 60) > 0 ? floor($course['total_watch_time'] / 60) . 'h ' . ($course['total_watch_time'] % 60) . 'm' : ($course['total_watch_time'] % 60) . 'm') : '0m' ?></h4>
                            <p>Watch Time</p>
                        </div>
                    </div>
                    
                    <div class="course-progress">
                        <div class="progress-header">
                            <span class="progress-label">Progress</span>
                            <span class="progress-percentage"><?= round($course['progress_percentage'], 1) ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $course['progress_percentage'] ?>%;"></div>
                        </div>
                    </div>
                    
                    <?php if ($course['last_watched_at']): ?>
                    <div style="margin-bottom: 12px; font-size: 11px; color: #666;">
                        📺 Last watched: <?= htmlspecialchars($course['last_video_title']) ?><br>
                        🕒 <?= date('M j, Y g:i A', strtotime($course['last_watched_at'])) ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="course-actions">
                        <?php if ($course['progress_percentage'] > 0): ?>
                            <a href="videos.php" class="btn btn-primary">📚 Continue Learning</a>
                        <?php else: ?>
                            <a href="videos.php" class="btn btn-primary">🚀 Start Course</a>
                        <?php endif; ?>
                        <button class="btn btn-outline" onclick="viewCourseDetails(<?= $course['id'] ?>)">📋 Details</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <h2>📚 No Courses Yet</h2>
            <p>You haven't been enrolled in any courses yet. Contact your administrator to get started with your learning journey!</p>
            <a href="dashboard.php" class="btn btn-primary">Return to Dashboard</a>
        </div>
        <?php endif; ?>

        <!-- Achievements Section -->
        <div class="achievements-section">
            <div class="achievements-header">
                <h2>🏆 Your Achievements</h2>
            </div>
            <div class="achievements-grid">
                <?php foreach ($achievements as $achievement): ?>
                <div class="achievement-item <?= $achievement['earned'] ? 'earned' : 'locked' ?>">
                    <div class="achievement-icon"><?= $achievement['icon'] ?></div>
                    <div class="achievement-title"><?= htmlspecialchars($achievement['title']) ?></div>
                    <div class="achievement-description"><?= htmlspecialchars($achievement['description']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        function filterCourses(filter) {
            // Update active tab
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filter courses
            const courseCards = document.querySelectorAll('.course-card');
            courseCards.forEach(card => {
                const status = card.getAttribute('data-status');
                
                if (filter === 'all') {
                    card.style.display = 'block';
                } else if (filter === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Add animation
            setTimeout(() => {
                document.querySelectorAll('.course-card[style*="block"]').forEach((card, index) => {
                    card.style.animation = `fadeInUp 0.6s ease ${index * 0.1}s both`;
                });
            }, 50);
        }
        
        function viewCourseDetails(courseId) {
            // In a real application, this would open a modal or navigate to course details
            alert(`Course details for course ID: ${courseId}\n\nThis would show:\n- Full course description\n- Detailed syllabus\n- All video listings\n- Progress breakdown\n- Instructor information`);
        }
        
        // Initialize course cards animation on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.course-card').forEach((card, index) => {
                card.style.animation = `fadeInUp 0.6s ease ${index * 0.1}s both`;
            });
        });
        
        // Progress bar animation
        function animateProgressBars() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach((bar, index) => {
                setTimeout(() => {
                    const width = bar.style.width;
                    bar.style.width = '0%';
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 100);
                }, index * 200);
            });
        }
        
        // Animate progress bars when page loads
        window.addEventListener('load', () => {
            setTimeout(animateProgressBars, 500);
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>