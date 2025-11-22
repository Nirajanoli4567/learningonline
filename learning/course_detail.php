<?php
// No session required - public page
// $conn = new mysqli("localhost", "root", "", "online_teach");
// if ($conn->connect_error) {
//     die("Connection failed: " . $conn->connect_error);
// }
require "db.php"; 

$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Function to extract YouTube video ID (MUST be defined before use)
function getYouTubeVideoId($url) {
    if (empty($url)) return null;
    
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

// Fetch course details INCLUDING preview_video_url
$course_query = $conn->prepare("
    SELECT c.*, u.name as instructor_name,
           COUNT(DISTINCT e.id) as enrollment_count,
           COUNT(DISTINCT v.id) as video_count
    FROM courses c
    LEFT JOIN users u ON c.created_by = u.id
    LEFT JOIN enrollments e ON c.id = e.course_id
    LEFT JOIN videos v ON c.id = v.course_id AND v.is_active = 1
    WHERE c.id = ? AND c.is_active = 1
    GROUP BY c.id
");
$course_query->bind_param("i", $course_id);
$course_query->execute();
$course = $course_query->get_result()->fetch_assoc();

if (!$course) {
    header("Location: index.php");
    exit();
}

// Determine which video to show as preview
$preview_video = null;

// Priority 1: Check if course has a dedicated preview_video_url
if (!empty($course['preview_video_url'])) {
    $preview_video = [
        'title' => 'Course Preview',
        'youtube_url' => $course['preview_video_url'],
        'duration' => 'Preview',
        'description' => 'Get a sneak peek of what you will learn in this course'
    ];
} else {
    // Priority 2: Fallback to first video from videos table
    $preview_video_query = $conn->prepare("
        SELECT id, title, youtube_url, duration, description
        FROM videos
        WHERE course_id = ? AND is_active = 1
        ORDER BY video_order ASC
        LIMIT 1
    ");
    $preview_video_query->bind_param("i", $course_id);
    $preview_video_query->execute();
    $preview_video = $preview_video_query->get_result()->fetch_assoc();
}

// Fetch all course videos for the content list
$videos_query = $conn->prepare("
    SELECT id, title, duration, video_order, description
    FROM videos
    WHERE course_id = ? AND is_active = 1
    ORDER BY video_order ASC
");
$videos_query->bind_param("i", $course_id);
$videos_query->execute();
$videos = $videos_query->get_result();

// Fetch course inclusions
$inclusions_query = $conn->query("
    SELECT * FROM course_inclusions 
    WHERE is_active = 1 
    ORDER BY display_order ASC
");

// Fetch course learning outcomes
$learning_outcomes = $conn->query("
    SELECT * FROM course_learning_outcomes 
    WHERE is_active = 1 
    ORDER BY display_order ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['title']) ?> - Kaushalya Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --secondary: #06b6d4;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --bg-light: #f8fafc;
            --white: #ffffff;
            --success: #10b981;
            --border: #e5e7eb;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--text-dark);
            background: var(--bg-light);
        }

        /* Header */
        .header {
            background: var(--white);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            color: var(--text-dark);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: var(--primary);
        }

        .btn-login {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-login:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* Hero Section */
        .course-hero {
            background: linear-gradient(135deg, var(--primary), #764ba2);
            color: white;
            padding: 3rem 2rem;
        }

        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .breadcrumb {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .breadcrumb a {
            color: white;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .course-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .course-meta {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .course-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .course-main {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 2rem 0 1rem 0;
            color: var(--text-dark);
        }

        .section-title:first-child {
            margin-top: 0;
        }

        /* Demo Video Player */
        .demo-video-section {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .demo-video-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1.5rem 2rem;
            color: white;
        }

        .demo-video-header h3 {
            margin: 0 0 0.5rem 0;
            font-size: 1.3rem;
        }

        .demo-video-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .video-player-container {
            position: relative;
            padding-bottom: 56.25%; /* 16:9 Aspect Ratio */
            height: 0;
            overflow: hidden;
            background: #000;
        }

        .video-player-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }

        .video-info-bar {
            padding: 1.5rem 2rem;
            background: #f8fafc;
            border-top: 1px solid var(--border);
        }

        .video-info-bar p {
            margin: 0;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .feature-list {
            list-style: none;
            padding: 0;
        }

        .feature-list li {
            padding: 0.75rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-dark);
            border-bottom: 1px solid var(--border);
        }

        .feature-list li:last-child {
            border-bottom: none;
        }

        .check-icon {
            color: var(--success);
            font-size: 1.2rem;
        }

        /* Syllabus Container */
        .syllabus-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin: 2rem 0;
        }

        .syllabus-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .syllabus-info h3 {
            margin: 0 0 0.5rem 0;
            font-size: 1.3rem;
        }

        .syllabus-info p {
            margin: 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .btn-download-inline {
            background: white;
            color: var(--primary);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-download-inline:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        /* PDF Viewer */
        .pdf-viewer-container {
            position: relative;
            width: 100%;
            height: 700px;
            background: #f5f5f5;
        }

        .pdf-iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Syllabus Actions */
        .syllabus-actions {
            padding: 1.5rem 2rem;
            background: #f8fafc;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            border-top: 1px solid var(--border);
        }

        .btn-action {
            flex: 1;
            min-width: 200px;
            padding: 0.75rem 1.5rem;
            background: white;
            color: var(--text-dark);
            border: 2px solid var(--border);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            text-align: center;
            transition: all 0.3s;
        }

        .btn-action:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Video List */
        .video-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .video-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: var(--bg-light);
            border-radius: 8px;
            gap: 1rem;
            transition: all 0.3s;
        }

        .video-item:hover {
            background: #e0e7ff;
        }

        .video-number {
            width: 35px;
            height: 35px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            flex-shrink: 0;
        }

        .video-info {
            flex: 1;
        }

        .video-title {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }

        .video-duration {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .lock-icon {
            color: var(--text-light);
            font-size: 1.2rem;
        }

        /* Sidebar */
        .course-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }

        .enroll-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
        }

        .price {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--success);
            margin-bottom: 1rem;
        }

        .btn-enroll {
            background: var(--primary);
            color: white;
            padding: 1rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: block;
            transition: all 0.3s;
            margin-bottom: 1.5rem;
        }

        .btn-enroll:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .includes-title {
            margin-top: 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .includes-list {
            list-style: none;
            padding: 0;
            text-align: left;
        }

        .includes-list li {
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .course-layout {
                grid-template-columns: 1fr;
            }

            .course-title {
                font-size: 1.8rem;
            }

            .course-meta {
                gap: 1rem;
            }

            .nav-links {
                display: none;
            }

            .syllabus-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn-download-inline {
                width: 100%;
                justify-content: center;
            }
            
            .pdf-viewer-container {
                height: 500px;
            }
            
            .syllabus-actions {
                flex-direction: column;
            }
            
            .btn-action {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="nav-container">
            <a href="index.php" class="logo">
                🎓 Kaushalya Academy
            </a>
            <div class="nav-links">
        
                <a href="#features">Features</a>
                <a href="#courses">Courses</a>
                <a href="#categories">Categories</a>
                <a href="#about">About</a>
                <a href="#contact">Contact</a>
        
                <a href="login.php" class="btn-login">Login</a>
            </div>
        </nav>
    </header>

    <!-- Course Hero -->
    <section class="course-hero">
        <div class="hero-content">
            <div class="breadcrumb">
                <a href="index.php">Home</a>
                <span>/</span>
                <a href="index.php#courses">Courses</a>
                <span>/</span>
                <span><?= htmlspecialchars($course['title']) ?></span>
            </div>
            
            <h1 class="course-title"><?= htmlspecialchars($course['title']) ?></h1>
            <p><?= htmlspecialchars($course['description']) ?></p>
            
            <div class="course-meta">
                <div class="meta-item">
                    👤 <span><strong><?= htmlspecialchars($course['instructor_name']) ?></strong></span>
                </div>
                <div class="meta-item">
                    👥 <span><?= $course['enrollment_count'] ?> students enrolled</span>
                </div>
                <div class="meta-item">
                    🎬 <span><?= $course['video_count'] ?> video lectures</span>
                </div>
                <div class="meta-item">
                    ⏱️ <span>Self-paced learning</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Course Content -->
    <div class="container">
        <div class="course-layout">
            <div class="course-main">
                <?php if ($preview_video && !empty($preview_video['youtube_url'])): ?>
                <!-- Demo Video Section -->
                <div class="demo-video-section">
                    <div class="demo-video-header">
                        <h3>🎬 Course Preview</h3>
                        <p>Watch this preview to get a glimpse of what you'll learn in this course</p>
                    </div>
                    <div class="video-player-container">
                        <iframe 
                            src="https://www.youtube.com/embed/<?= getYouTubeVideoId($preview_video['youtube_url']) ?>?rel=0&modestbranding=1" 
                            allowfullscreen
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture">
                        </iframe>
                    </div>
                    <div class="video-info-bar">
                        <p><strong>Preview:</strong> <?= htmlspecialchars($preview_video['title']) ?> 
                        <?php if (!empty($preview_video['duration'])): ?>
                            • Duration: <?= htmlspecialchars($preview_video['duration']) ?>
                        <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <h2 class="section-title">What you'll learn</h2>
                <ul class="feature-list">
                    <?php if ($learning_outcomes && $learning_outcomes->num_rows > 0): ?>
                        <?php while ($outcome = $learning_outcomes->fetch_assoc()): ?>
                            <li><span class="check-icon">✓</span> <?= htmlspecialchars($outcome['title']) ?></li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <!-- Fallback if no outcomes in database -->
                        <li><span class="check-icon">✓</span> Complete understanding of the subject matter</li>
                        <li><span class="check-icon">✓</span> Hands-on practical projects and exercises</li>
                        <li><span class="check-icon">✓</span> Real-world applications and case studies</li>
                        <li><span class="check-icon">✓</span> Industry best practices and techniques</li>
                        <li><span class="check-icon">✓</span> Certificate upon successful completion</li>
                    <?php endif; ?>
                </ul>

                <?php if ($course['syllabus']): ?>
                <h2 class="section-title">Course Syllabus</h2>
                <div class="syllabus-container">
                    <div class="syllabus-header">
                        <div class="syllabus-info">
                            <h3>📄 Course Curriculum & Schedule</h3>
                            <p>View the complete syllabus with detailed course outline, learning objectives, and assessment criteria.</p>
                        </div>
                        <a href="<?= htmlspecialchars($course['syllabus']) ?>" target="_blank" class="btn-download-inline" download>
                            ⬇️ Download PDF
                        </a>
                    </div>
                    
                    <!-- PDF Viewer -->
                    <div class="pdf-viewer-container">
                        <iframe 
                            src="<?= htmlspecialchars($course['syllabus']) ?>#toolbar=1&navpanes=1&scrollbar=1" 
                            class="pdf-iframe"
                            type="application/pdf"
                            frameborder="0">
                            <p>Your browser does not support PDFs. 
                                <a href="<?= htmlspecialchars($course['syllabus']) ?>" target="_blank">Download the PDF</a>
                            </p>
                        </iframe>
                    </div>
                    
                    <div class="syllabus-actions">
                        <a href="<?= htmlspecialchars($course['syllabus']) ?>" target="_blank" class="btn-action">
                            🔍 View in Full Screen
                        </a>
                        <a href="<?= htmlspecialchars($course['syllabus']) ?>" download class="btn-action">
                            💾 Save to Device
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <h2 class="section-title">Course Content</h2>
                <p style="color: var(--text-light); margin-bottom: 1.5rem;">
                    <?= $course['video_count'] ?> lectures • Full lifetime access
                </p>
                <div class="video-list">
                    <?php 
                    $count = 1;
                    while ($video = $videos->fetch_assoc()): 
                    ?>
                        <div class="video-item">
                            <div class="video-number"><?= $count++ ?></div>
                            <div class="video-info">
                                <div class="video-title"><?= htmlspecialchars($video['title']) ?></div>
                                <?php if ($video['duration']): ?>
                                    <div class="video-duration">⏱️ <?= htmlspecialchars($video['duration']) ?></div>
                                <?php endif; ?>
                            </div>
                            <span class="lock-icon">🔒</span>
                        </div>
                    <?php endwhile; ?>
                </div>

                <?php if ($course['video_count'] == 0): ?>
                    <p style="text-align: center; color: var(--text-light); padding: 2rem;">
                        Course content will be available soon.
                    </p>
                <?php endif; ?>
            </div>

            <aside class="course-sidebar">
                <div class="enroll-card">
                    <div class="price">$<?= number_format($course['price'], 2) ?></div>
                    <a href="login.php" class="btn-enroll">
                        🎓 Enroll Now
                    </a>
                    
                    <div class="includes-title">This course includes:</div>
                    <ul class="includes-list">
                        <li>🎬 <?= $course['video_count'] ?> video lecture<?= $course['video_count'] != 1 ? 's' : '' ?></li>
                        <?php if ($inclusions_query && $inclusions_query->num_rows > 0): ?>
                            <?php while ($inclusion = $inclusions_query->fetch_assoc()): ?>
                                <li><?= htmlspecialchars($inclusion['icon']) ?> <?= htmlspecialchars($inclusion['title']) ?></li>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <!-- Fallback if no inclusions in database -->
                            <li>♾️ Lifetime access</li>
                            <li>📱 Access on mobile & desktop</li>
                            <li>📄 Downloadable resources</li>
                            <li>🏆 Certificate of completion</li>
                            <li>💬 Student community access</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </aside>
        </div>
    </div>

    <script>
        // Smooth animations on load
        document.addEventListener('DOMContentLoaded', function() {
            const videoItems = document.querySelectorAll('.video-item');
            videoItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    item.style.transition = 'all 0.5s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, index * 50);
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
