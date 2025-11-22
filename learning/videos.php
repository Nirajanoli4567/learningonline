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
$user_name = isset($_SESSION["user_name"]) ? $_SESSION["user_name"] : "Student";
$current_video = null;
$video_id = isset($_GET['video']) ? (int)$_GET['video'] : null;


function getYouTubeVideoId($url) {
    $patterns = [
        '/youtube\.com\/watch\?v=([^&]+)/',
        '/youtu\.be\/([^?]+)/',
        '/youtube\.com\/embed\/([^?]+)/',
        '/youtube\.com\/v\/([^?]+)/'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
    }
    return null;
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_progress"])) {
    $video_id_progress = (int)$_POST["video_id"];
    $watched_percentage = (float)$_POST["watched_percentage"];
    $completed = $watched_percentage >= 90 ? 1 : 0;
    
    $stmt = $conn->prepare("
        INSERT INTO video_progress (user_id, video_id, watched_percentage, completed) 
        VALUES (?, ?, ?, ?) 
        ON DUPLICATE KEY UPDATE 
        watched_percentage = GREATEST(watched_percentage, VALUES(watched_percentage)),
        completed = VALUES(completed),
        last_watched_at = NOW()
    ");
    $stmt->bind_param("iidi", $user_id, $video_id_progress, $watched_percentage, $completed);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode(['success' => true]);
    exit();
}

// Get user data for navbar profile photo
$user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
$enrolled_videos_query = $conn->query("
    SELECT v.*, c.title as course_title, c.id as course_id,
           vp.watched_percentage, vp.completed
    FROM videos v
    JOIN courses c ON v.course_id = c.id
    JOIN enrollments e ON c.id = e.course_id
    LEFT JOIN video_progress vp ON v.id = vp.video_id AND vp.user_id = $user_id
    WHERE e.user_id = $user_id
    ORDER BY c.title ASC, v.video_order ASC
");


$courses_with_videos = [];
while ($row = $enrolled_videos_query->fetch_assoc()) {
    $courses_with_videos[$row['course_title']][] = $row;
}


if ($video_id) {
    $current_video_query = $conn->prepare("
        SELECT v.*, c.title as course_title,
               vp.watched_percentage, vp.completed
        FROM videos v
        JOIN courses c ON v.course_id = c.id
        JOIN enrollments e ON c.id = e.course_id
        LEFT JOIN video_progress vp ON v.id = vp.video_id AND vp.user_id = ?
        WHERE v.id = ? AND e.user_id = ?
    ");
    $current_video_query->bind_param("iii", $user_id, $video_id, $user_id);
    $current_video_query->execute();
    $result = $current_video_query->get_result();
    $current_video = $result->fetch_assoc();
    $current_video_query->close();
}


if (!$current_video && !empty($courses_with_videos)) {
    $first_course = array_values($courses_with_videos)[0];
    $current_video = $first_course[0];
    $video_id = $current_video['id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Videos - Learning Platform</title>
    
    <!-- Plyr CSS -->
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
    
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
            --plyr-color-main: #28a745;
        }
        
        .main-content { 
            padding: 20px;
            background: var(--light);
        }
        
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
        }
        
        /* Video Page Specific Styles */
        .video-layout { 
            display: grid; 
            grid-template-columns: 1fr 320px; 
            gap: 20px; 
        }
        
        .video-player-section { 
            background: white; 
            border-radius: 12px; 
            overflow: hidden; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.08); 
        }
        
        .video-container { 
            position: relative; 
            width: 100%; 
            background: #000;
            border-radius: 12px 12px 0 0;
        }
        
        /* Plyr customization */
        .plyr {
            border-radius: 0;
        }
        
        .plyr--youtube .plyr__video-wrapper {
            background: #000;
        }
        
        /* CRITICAL: Hide YouTube's Share button and Info overlay */
        .plyr__video-wrapper::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 60px;
            background: transparent;
            z-index: 999999 !important;
            pointer-events: auto !important;
            cursor: default;
        }
        
        /* Hide YouTube title bar overlay */
        .plyr__video-wrapper::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 150px;
            height: 60px;
            background: transparent;
            z-index: 999998 !important;
            pointer-events: auto !important;
        }
        
        /* Additional overlay for fullscreen mode */
        .plyr--fullscreen .plyr__video-wrapper::after {
            width: 200px;
            height: 80px;
        }
        
        .plyr--fullscreen .plyr__video-wrapper::before {
            right: 200px;
            height: 80px;
        }
        
        /* Disable right-click on video */
        .plyr, .plyr__video-wrapper, .plyr__poster {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }
        
        /* Force hide any YouTube overlay buttons */
        .plyr iframe {
            pointer-events: none !important;
        }
        
        .plyr__controls {
            pointer-events: auto !important;
        }
        
        .video-info { 
            padding: 20px; 
        }
        
        .video-title { 
            font-size: 22px; 
            font-weight: 600; 
            color: #2c3e50; 
            margin: 0 0 8px 0; 
        }
        
        .video-meta { 
            color: #666; 
            font-size: 14px; 
            margin-bottom: 12px; 
        }
        
        .video-description { 
            color: #555; 
            line-height: 1.6; 
            font-size: 14px;
        }
        
        .video-sidebar { 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.08); 
            max-height: calc(100vh - 120px); 
            overflow-y: auto; 
        }
        
        .sidebar-header { 
            padding: 18px 20px; 
            border-bottom: 1px solid #e9ecef; 
            background: linear-gradient(135deg, var(--primary), var(--secondary)); 
            color: white; 
            border-radius: 12px 12px 0 0; 
        }
        
        .sidebar-header h3 { 
            margin: 0; 
            font-size: 16px; 
        }
        
        .course-section { 
            border-bottom: 1px solid #e9ecef; 
        }
        
        .course-header { 
            padding: 12px 18px; 
            background: #f8f9fa; 
            font-weight: 600; 
            color: #2c3e50; 
            border-bottom: 1px solid #e9ecef; 
            cursor: pointer; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            font-size: 14px;
        }
        
        .course-header:hover { 
            background: #e9ecef; 
        }
        
        .course-videos { 
            display: none; 
        }
        
        .course-videos.active { 
            display: block; 
        }
        
        .video-item { 
            padding: 12px 18px; 
            border-bottom: 1px solid #f1f3f4; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            display: flex; 
            align-items: center; 
            gap: 12px;
        }
        
        .video-item:hover { 
            background: #f8f9fa; 
        }
        
        .video-item.current { 
            background: #e8f5e8; 
            border-left: 4px solid var(--primary); 
        }
        
        .video-item.completed { 
            background: #d1ecf1; 
        }
        
        .video-thumbnail { 
            width: 50px; 
            height: 28px; 
            object-fit: cover; 
            border-radius: 4px; 
        }
        
        .video-details h4 { 
            margin: 0 0 4px 0; 
            font-size: 13px; 
            font-weight: 500; 
            color: #2c3e50; 
        }
        
        .video-details p { 
            margin: 0; 
            font-size: 11px; 
            color: #666; 
        }
        
        .progress-indicator { 
            width: 18px; 
            height: 18px; 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 10px; 
            margin-left: auto; 
        }
        
        .progress-indicator.completed { 
            background: var(--success); 
            color: white; 
        }
        
        .progress-indicator.in-progress { 
            background: var(--warning); 
            color: #212529; 
        }
        
        .progress-indicator.not-started { 
            background: #e9ecef; 
            color: #666; 
        }
        
        .no-videos { 
            text-align: center; 
            padding: 40px 20px; 
            color: #666; 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
        }
        
        .course-progress { 
            width: 100%; 
            height: 3px; 
            background: #e9ecef; 
            border-radius: 2px; 
            margin-top: 4px; 
            overflow: hidden; 
        }
        
        .course-progress-fill { 
            height: 100%; 
            background: linear-gradient(90deg, var(--primary), var(--secondary)); 
            border-radius: 2px; 
            transition: width 0.3s ease; 
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 12px;
            }
            
            .video-layout { 
                grid-template-columns: 1fr; 
                gap: 15px;
            }
            
            .video-sidebar {
                max-height: 400px;
            }
            
            .video-info {
                padding: 15px;
            }
            
            .video-title {
                font-size: 18px;
            }
            
            .video-meta {
                font-size: 13px;
            }
            
            .video-description {
                font-size: 13px;
            }
            
            .sidebar-header {
                padding: 15px;
            }
            
            .course-header {
                padding: 10px 15px;
                font-size: 13px;
            }
            
            .video-item {
                padding: 10px 15px;
                gap: 10px;
            }
            
            .video-thumbnail {
                width: 40px;
                height: 24px;
            }
            
            .video-details h4 {
                font-size: 12px;
            }
            
            .video-details p {
                font-size: 10px;
            }
            
            .progress-indicator {
                width: 16px;
                height: 16px;
                font-size: 9px;
            }
            
            .plyr__video-wrapper::after {
                width: 130px;
                height: 55px;
            }
            
            .plyr__video-wrapper::before {
                right: 130px;
                height: 55px;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 8px;
            }
            
            .video-layout {
                gap: 12px;
            }
            
            .video-info {
                padding: 12px;
            }
            
            .video-title {
                font-size: 16px;
            }
            
            .sidebar-header {
                padding: 12px;
            }
            
            .sidebar-header h3 {
                font-size: 14px;
            }
            
            .video-sidebar {
                max-height: 350px;
            }
            
            .course-header {
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .video-item {
                padding: 8px 12px;
                gap: 8px;
            }
            
            .video-thumbnail {
                width: 35px;
                height: 20px;
            }
            
            .plyr__video-wrapper::after {
                width: 120px;
                height: 50px;
            }
            
            .plyr__video-wrapper::before {
                right: 120px;
                height: 50px;
            }
        }
    </style>
</head>
<body>
    <?php include 'stdnavbar.php'; ?>
    
    <div class="main-content" id="mainContent">
        <div class="container">
            <?php if (empty($courses_with_videos)): ?>
                <div class="no-videos">
                    <h2>No Videos Available</h2>
                    <p>You are not enrolled in any courses with videos yet.</p>
                    <p>Please contact your administrator to get enrolled in courses.</p>
                </div>
            <?php else: ?>
                <div class="video-layout">
                    <div class="video-player-section">
                        <?php if ($current_video): ?>
                            <div class="video-container">
                                <div id="player" data-plyr-provider="youtube" data-plyr-embed-id="<?= getYouTubeVideoId($current_video['youtube_url']) ?>"></div>
                            </div>
                            <div class="video-info">
                                <h1 class="video-title"><?= htmlspecialchars($current_video['title']) ?></h1>
                                <div class="video-meta">
                                    Course: <strong><?= htmlspecialchars($current_video['course_title']) ?></strong>
                                    <?php if ($current_video['duration']): ?>
                                        • Duration: <?= htmlspecialchars($current_video['duration']) ?>
                                    <?php endif; ?>
                                    <?php if (isset($current_video['watched_percentage'])): ?>
                                        • Progress: <?= round($current_video['watched_percentage'], 1) ?>%
                                    <?php endif; ?>
                                </div>
                                <?php if ($current_video['description']): ?>
                                    <div class="video-description">
                                        <?= nl2br(htmlspecialchars($current_video['description'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="no-videos">
                                <h2>Video Not Found</h2>
                                <p>The requested video does not exist or you are not enrolled in its course.</p>
                            </div>
                        <?php endif; ?>
                    </div>
    
                    <div class="video-sidebar">
                        <div class="sidebar-header">
                            <h3>Course Content</h3>
                        </div>
                        <?php foreach ($courses_with_videos as $course_title => $videos): ?>
                            <div class="course-section">
                                <div class="course-header" onclick="toggleCourse(this)">
                                    <span><?= htmlspecialchars($course_title) ?></span>
                                    <span class="dropdown-icon">▼</span>
                                </div>
                                <div class="course-videos">
                                    <?php foreach ($videos as $video): ?>
                                        <a href="videos.php?video=<?= $video['id'] ?>" class="video-item <?= ($video['id'] == $video_id) ? 'current' : '' ?> <?= $video['completed'] ? 'completed' : '' ?>">
                                            <img src="https://img.youtube.com/vi/<?= getYouTubeVideoId($video['youtube_url']) ?>/hqdefault.jpg" alt="Video Thumbnail" class="video-thumbnail">
                                            <div class="video-details">
                                                <h4><?= htmlspecialchars($video['title']) ?></h4>
                                                <p>
                                                    <?php if ($video['watched_percentage'] > 0): ?>
                                                        Progress: <?= round($video['watched_percentage'], 1) ?>%
                                                    <?php else: ?>
                                                        Not Started
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                            <div class="progress-indicator <?= $video['completed'] ? 'completed' : ($video['watched_percentage'] > 0 ? 'in-progress' : 'not-started') ?>">
                                                <?= $video['completed'] ? '✓' : ($video['watched_percentage'] > 0 ? '••' : '○') ?>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Plyr JS -->
    <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
    
    <script>
        let player;
        let lastPercentage = 0;
        let updateInterval;
        
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Plyr with custom controls (no share button)
            const playerElement = document.querySelector('#player');
            
            if (playerElement) {
                player = new Plyr(playerElement, {
                    controls: [
                        'play-large',
                        'play',
                        'progress',
                        'current-time',
                        'duration',
                        'mute',
                        'volume',
                        'settings',
                        'fullscreen'
                    ],
                    youtube: {
                        noCookie: false,
                        rel: 0,
                        showinfo: 0,
                        iv_load_policy: 3,
                        modestbranding: 1
                    },
                    settings: ['quality', 'speed'],
                    speed: { selected: 1, options: [0.5, 0.75, 1, 1.25, 1.5, 2] },
                    quality: { default: 720, options: [4320, 2880, 2160, 1440, 1080, 720, 576, 480, 360, 240] },
                    clickToPlay: true
                });
                
                // Additional JavaScript overlay to block Share button
                player.on('ready', function() {
                    const videoWrapper = document.querySelector('.plyr__video-wrapper');
                    if (videoWrapper) {
                        // Create blocking overlay divs
                        const topRightBlocker = document.createElement('div');
                        topRightBlocker.style.cssText = 'position: absolute; top: 0; right: 0; width: 150px; height: 60px; z-index: 999999; pointer-events: auto; cursor: default; background: transparent;';
                        videoWrapper.appendChild(topRightBlocker);
                        
                        const topLeftBlocker = document.createElement('div');
                        topLeftBlocker.style.cssText = 'position: absolute; top: 0; left: 0; right: 150px; height: 60px; z-index: 999998; pointer-events: auto; background: transparent;';
                        videoWrapper.appendChild(topLeftBlocker);
                        
                        // Block clicks on these overlays
                        [topRightBlocker, topLeftBlocker].forEach(blocker => {
                            blocker.addEventListener('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                return false;
                            });
                            
                            blocker.addEventListener('mousedown', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                return false;
                            });
                        });
                    }
                });
                
                // Track video progress
                player.on('timeupdate', function() {
                    const currentTime = player.currentTime;
                    const duration = player.duration;
                    
                    if (duration > 0) {
                        const percentage = (currentTime / duration) * 100;
                        
                        if (percentage > lastPercentage && percentage - lastPercentage >= 1) {
                            lastPercentage = percentage;
                            updateProgress(percentage);
                        }
                    }
                });
                
                // Update on pause
                player.on('pause', function() {
                    const duration = player.duration;
                    const currentTime = player.currentTime;
                    if (duration > 0) {
                        const percentage = (currentTime / duration) * 100;
                        updateProgress(percentage);
                    }
                });
                
                // Update on end
                player.on('ended', function() {
                    updateProgress(100);
                });
                
                // Disable right-click on player
                playerElement.addEventListener('contextmenu', function(e) {
                    e.preventDefault();
                    return false;
                });
                
                // Capture and block all clicks on video wrapper
                const videoWrapper = document.querySelector('.plyr__video-wrapper');
                if (videoWrapper) {
                    videoWrapper.addEventListener('contextmenu', function(e) {
                        e.preventDefault();
                        return false;
                    });
                }
            }
            
            // Disable keyboard shortcuts for copying when focused on player
            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && (e.key === 'c' || e.key === 'C' || e.key === 'u' || e.key === 'U')) {
                    const playerContainer = document.querySelector('.video-container');
                    if (playerContainer && playerContainer.contains(document.activeElement)) {
                        e.preventDefault();
                        return false;
                    }
                }
            });
        });
        
        function updateProgress(percentage) {
            const formData = new FormData();
            formData.append('update_progress', '1');
            formData.append('video_id', '<?= $video_id ?>');
            formData.append('watched_percentage', percentage);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            }).then(response => response.json())
              .then(data => {
                  if (data.success) {
                      console.log('Progress updated: ' + Math.round(percentage) + '%');
                  }
              }).catch(error => {
                  console.error('Error updating progress:', error);
              });
        }
        
        function toggleCourse(element) {
            const courseVideos = element.nextElementSibling;
            const icon = element.querySelector('.dropdown-icon');
            courseVideos.classList.toggle('active');
            if (courseVideos.classList.contains('active')) {
                icon.textContent = '▲';
            } else {
                icon.textContent = '▼';
            }
        }

        // Auto-expand current course
        document.addEventListener('DOMContentLoaded', () => {
            const currentVideoItem = document.querySelector('.video-item.current');
            if (currentVideoItem) {
                const courseVideos = currentVideoItem.closest('.course-videos');
                if (courseVideos) {
                    courseVideos.classList.add('active');
                    courseVideos.previousElementSibling.querySelector('.dropdown-icon').textContent = '▲';
                }
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
