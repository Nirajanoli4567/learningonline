<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

// Handle AJAX requests
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header('Content-Type: application/json');
    
    if (isset($_POST["mark_read"])) {
        $notice_id = (int)$_POST["notice_id"];
        
        $stmt = $conn->prepare("
            INSERT INTO notice_read_status (notice_id, user_id)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE read_at = NOW()
        ");
        
        if ($stmt) {
            $stmt->bind_param("ii", $notice_id, $user_id);
            $success = $stmt->execute();
            $stmt->close();
            echo json_encode(['success' => $success]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        exit();
    }
    
    if (isset($_POST["mark_all_read"])) {
        $course_filter = isset($_POST["course_filter"]) ? (int)$_POST["course_filter"] : 0;
        
        if ($course_filter > 0) {
            // Mark all notices for specific course as read
            $stmt = $conn->prepare("
                INSERT IGNORE INTO notice_read_status (notice_id, user_id)
                SELECT n.id, ? FROM notices n
                JOIN enrollments e ON n.course_id = e.course_id
                WHERE e.user_id = ? AND n.course_id = ? AND n.is_active = 1
                AND (n.expires_at IS NULL OR n.expires_at > NOW())
            ");
            if ($stmt) {
                $stmt->bind_param("iii", $user_id, $user_id, $course_filter);
                $success = $stmt->execute();
                $stmt->close();
            } else {
                $success = false;
            }
        } elseif ($course_filter == -1) {
            // Mark all global notices as read
            $stmt = $conn->prepare("
                INSERT IGNORE INTO notice_read_status (notice_id, user_id)
                SELECT n.id, ? FROM notices n
                WHERE n.course_id IS NULL AND n.is_active = 1
                AND (n.expires_at IS NULL OR n.expires_at > NOW())
            ");
            if ($stmt) {
                $stmt->bind_param("i", $user_id);
                $success = $stmt->execute();
                $stmt->close();
            } else {
                $success = false;
            }
        } else {
            // Mark all notices as read
            $stmt = $conn->prepare("
                INSERT IGNORE INTO notice_read_status (notice_id, user_id)
                SELECT n.id, ? FROM notices n
                LEFT JOIN enrollments e ON n.course_id = e.course_id
                WHERE (e.user_id = ? OR n.course_id IS NULL) AND n.is_active = 1
                AND (n.expires_at IS NULL OR n.expires_at > NOW())
            ");
            if ($stmt) {
                $stmt->bind_param("ii", $user_id, $user_id);
                $success = $stmt->execute();
                $stmt->close();
            } else {
                $success = false;
            }
        }
        
        echo json_encode(['success' => isset($success) ? $success : false]);
        exit();
    }
}

// Get filter parameters
$course_filter = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build WHERE clause for filters
$where_conditions = ["n.is_active = 1", "(n.expires_at IS NULL OR n.expires_at > NOW())"];
$params = [];
$param_types = "";

// Course filter
if ($course_filter > 0) {
    $where_conditions[] = "n.course_id = ?";
    $params[] = $course_filter;
    $param_types .= "i";
} elseif ($course_filter == -1) {
    $where_conditions[] = "n.course_id IS NULL";
} else {
    // Show all notices (user's courses + global)
    $where_conditions[] = "(e.user_id = ? OR n.course_id IS NULL)";
    $params[] = $user_id;
    $param_types .= "i";
}

// Priority filter
if (!empty($priority_filter)) {
    $where_conditions[] = "n.priority = ?";
    $params[] = $priority_filter;
    $param_types .= "s";
}

// Status filter (read/unread)
if ($status_filter === 'unread') {
    $where_conditions[] = "nrs.read_at IS NULL";
} elseif ($status_filter === 'read') {
    $where_conditions[] = "nrs.read_at IS NOT NULL";
}

$where_clause = implode(" AND ", $where_conditions);

// Get notices with proper LEFT JOIN for all notices
$notices_query = "
    SELECT n.*, c.title as course_title, u.name as created_by_name,
           nrs.read_at as read_by_user,
           CASE WHEN nrs.read_at IS NOT NULL THEN 1 ELSE 0 END as is_read
    FROM notices n
    LEFT JOIN courses c ON n.course_id = c.id
    LEFT JOIN users u ON n.created_by = u.id
    LEFT JOIN enrollments e ON n.course_id = e.course_id AND e.user_id = ?
    LEFT JOIN notice_read_status nrs ON n.id = nrs.notice_id AND nrs.user_id = ?
    WHERE $where_clause
    GROUP BY n.id
    ORDER BY n.priority = 'urgent' DESC, n.priority = 'high' DESC, 
             n.priority = 'medium' DESC, n.created_at DESC
";

$stmt = $conn->prepare($notices_query);
if ($stmt) {
    $all_params = array_merge([$user_id, $user_id], $params);
    $all_param_types = "ii" . $param_types;
    $stmt->bind_param($all_param_types, ...$all_params);
    $stmt->execute();
    $notices_result = $stmt->get_result();
} else {
    die("Error preparing statement: " . $conn->error);
}

// Get enrolled courses for filter dropdown
$courses_query = $conn->prepare("
    SELECT DISTINCT c.id, c.title
    FROM courses c
    JOIN enrollments e ON c.id = e.course_id
    WHERE e.user_id = ?
    ORDER BY c.title
");
$courses_query->bind_param("i", $user_id);
$courses_query->execute();
$courses_result = $courses_query->get_result();

// Get notice statistics
$stats_query = $conn->prepare("
    SELECT 
        COUNT(DISTINCT n.id) as total_notices,
        COUNT(DISTINCT CASE WHEN nrs.read_at IS NULL THEN n.id END) as unread_notices,
        COUNT(DISTINCT CASE WHEN n.priority = 'urgent' AND nrs.read_at IS NULL THEN n.id END) as urgent_unread
    FROM notices n
    LEFT JOIN enrollments e ON n.course_id = e.course_id
    LEFT JOIN notice_read_status nrs ON n.id = nrs.notice_id AND nrs.user_id = ?
    WHERE (e.user_id = ? OR n.course_id IS NULL) 
    AND n.is_active = 1
    AND (n.expires_at IS NULL OR n.expires_at > NOW())
");
$stats_query->bind_param("ii", $user_id, $user_id);
$stats_query->execute();
$stats = $stats_query->get_result()->fetch_assoc();

// Get user data for navbar
$user_data_query = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_data_query->bind_param("i", $user_id);
$user_data_query->execute();
$user_data = $user_data_query->get_result()->fetch_assoc();

function getPriorityColor($priority) {
    switch($priority) {
        case 'urgent': return '#dc3545';
        case 'high': return '#fd7e14';
        case 'medium': return '#ffc107';
        case 'low': return '#28a745';
        default: return '#6c757d';
    }
}

function getPriorityIcon($priority) {
    switch($priority) {
        case 'urgent': return '🚨';
        case 'high': return '⚠️';
        case 'medium': return '📢';
        case 'low': return '📝';
        default: return '📄';
    }
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    return date('M j, Y', strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Notices - Learning Platform</title>
    <style>
        /* Base Styles & Variables */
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
            --purple: #6f42c1;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            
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

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--light);
            line-height: 1.6;
        }

        /* Main Content */
        .main-content {
            padding: var(--padding-md);
            background: var(--light);
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Header Section */
        .notices-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: var(--padding-lg);
            border-radius: var(--border-radius);
            margin-bottom: var(--margin-lg);
            box-shadow: var(--shadow);
            animation: fadeInUp 0.6s ease;
        }

        .notices-header h1 {
            margin: 0 0 10px 0;
            font-size: clamp(22px, 5vw, 28px);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notices-header p {
            margin: 0;
            opacity: 0.9;
            font-size: clamp(14px, 3vw, 16px);
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: var(--margin-lg);
        }

        .stat-card {
            background: var(--white);
            padding: var(--padding-md);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            text-align: center;
            animation: fadeInUp 0.6s ease;
            transition: transform 0.3s ease;
            border-top: 4px solid var(--primary);
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-card.urgent {
            border-top-color: var(--danger);
        }

        .stat-card.total {
            border-top-color: var(--info);
        }

        .stat-card h3 {
            margin: 0 0 5px 0;
            font-size: clamp(20px, 5vw, 24px);
            font-weight: 700;
            color: var(--primary);
        }

        .stat-card.urgent h3 {
            color: var(--danger);
        }

        .stat-card.total h3 {
            color: var(--info);
        }

        .stat-card p {
            margin: 0;
            color: var(--gray);
            font-size: clamp(12px, 3vw, 14px);
            font-weight: 500;
        }

        /* Filters Section */
        .filters-section {
            background: var(--white);
            padding: var(--padding-md);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: var(--margin-lg);
            animation: fadeInUp 0.8s ease;
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .filters-title {
            font-size: clamp(16px, 4vw, 18px);
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-group label {
            font-size: 13px;
            font-weight: 500;
            color: var(--gray);
        }

        .filter-group select {
            padding: 8px 12px;
            border: 2px solid var(--light-gray);
            border-radius: 8px;
            font-size: 14px;
            background: var(--white);
            transition: border-color 0.3s ease;
        }

        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #1e7e34;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: var(--light-gray);
            color: var(--dark);
        }

        .btn-secondary:hover {
            background: #dee2e6;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        /* Notices List */
        .notices-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .notice-card {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease;
            border-left: 5px solid var(--primary);
            cursor: pointer;
        }

        .notice-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .notice-card.unread {
            background: #f8fff8;
            border-left-color: var(--primary);
        }

        .notice-card.urgent {
            border-left-color: var(--danger);
        }

        .notice-card.urgent.unread {
            background: #fff5f5;
        }

        .notice-card.high {
            border-left-color: #fd7e14;
        }

        .notice-card.medium {
            border-left-color: var(--warning);
        }

        .notice-card.low {
            border-left-color: var(--success);
        }

        .notice-header {
            padding: var(--padding-md);
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
        }

        .notice-title-section {
            flex: 1;
            min-width: 0;
        }

        .notice-title {
            font-size: clamp(16px, 4vw, 18px);
            font-weight: 600;
            color: var(--dark);
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .notice-title .priority-icon {
            font-size: 18px;
        }

        .notice-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            font-size: 13px;
            color: var(--gray);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .notice-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: flex-end;
        }

        .priority-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .priority-urgent {
            background: #fff5f5;
            color: var(--danger);
            border: 1px solid #fecaca;
        }

        .priority-high {
            background: #fff7ed;
            color: #ea580c;
            border: 1px solid #fed7aa;
        }

        .priority-medium {
            background: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }

        .priority-low {
            background: #f0fdf4;
            color: #059669;
            border: 1px solid #bbf7d0;
        }

        .read-status {
            font-size: 12px;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 500;
        }

        .read-status.read {
            background: #e6f7ff;
            color: var(--info);
        }

        .read-status.unread {
            background: #fff2e8;
            color: #fa8c16;
        }

        .notice-content {
            padding: var(--padding-md);
            color: var(--dark);
            line-height: 1.6;
            font-size: clamp(14px, 3vw, 15px);
        }

        .notice-content.collapsed {
            display: none;
        }

        .course-tag {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 10px;
        }

        .global-notice {
            background: var(--purple);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }

        .empty-state .icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            margin: 0 0 10px 0;
            font-size: clamp(18px, 4vw, 20px);
            color: var(--dark);
        }

        .empty-state p {
            margin: 0;
            font-size: clamp(14px, 3vw, 16px);
        }

        /* Loading States */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .filters-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .stats-cards {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: var(--padding-sm);
            }

            .notices-header {
                padding: var(--padding-md);
            }

            .filters-section {
                padding: var(--padding-sm);
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .filters-header {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-actions {
                justify-content: stretch;
            }

            .filter-actions .btn {
                flex: 1;
                justify-content: center;
            }

            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .notice-header {
                padding: var(--padding-sm);
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .notice-actions {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }

            .notice-content {
                padding: var(--padding-sm);
            }

            .notice-meta {
                flex-direction: column;
                gap: 8px;
            }
        }

        @media (max-width: 480px) {
            .stats-cards {
                grid-template-columns: 1fr;
            }

            .notices-header h1 {
                font-size: 20px;
            }

            .filter-actions {
                flex-direction: column;
            }

            .notice-title {
                font-size: 16px;
            }

            .btn {
                padding: 10px 16px;
                font-size: 13px;
            }
        }

        /* Print Styles */
        @media print {
            .filters-section,
            .notice-actions,
            .filter-actions {
                display: none !important;
            }
            
            .notice-card {
                box-shadow: none;
                border: 1px solid #ddd;
                margin-bottom: 20px;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <?php include 'stdnavbar.php'; ?>

    <div class="main-content" id="mainContent">
        <div class="container">
            <!-- Header -->
            <div class="notices-header">
                <h1>📢 Course Notices</h1>
                <p>Stay updated with important announcements from your enrolled courses</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-cards">
                <div class="stat-card total">
                    <h3><?= $stats['total_notices'] ?></h3>
                    <p>Total Notices</p>
                </div>
                <div class="stat-card">
                    <h3><?= $stats['unread_notices'] ?></h3>
                    <p>Unread Notices</p>
                </div>
                <div class="stat-card urgent">
                    <h3><?= $stats['urgent_unread'] ?></h3>
                    <p>Urgent Unread</p>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="filters-section">
                <div class="filters-header">
                    <div class="filters-title">
                        🔍 Filter & Actions
                    </div>
                    <div class="filter-actions">
                        <button class="btn btn-outline" onclick="markAllAsRead()" id="markAllBtn">
                            ✓ Mark All Read
                        </button>
                        <button class="btn btn-secondary" onclick="toggleFilters()">
                            🎛️ Filters
                        </button>
                    </div>
                </div>

                <form method="GET" id="filtersForm">
                    <div class="filters-grid" id="filtersGrid">
                        <div class="filter-group">
                            <label>Course</label>
                            <select name="course" onchange="applyFilters()">
                                <option value="0">All Courses</option>
                                <option value="-1" <?= $course_filter == -1 ? 'selected' : '' ?>>Global Notices</option>
                                <?php 
                                $courses_result->data_seek(0);
                                while ($course = $courses_result->fetch_assoc()): 
                                ?>
                                    <option value="<?= $course['id'] ?>" <?= $course_filter == $course['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['title']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Priority</label>
                            <select name="priority" onchange="applyFilters()">
                                <option value="">All Priorities</option>
                                <option value="urgent" <?= $priority_filter == 'urgent' ? 'selected' : '' ?>>Urgent</option>
                                <option value="high" <?= $priority_filter == 'high' ? 'selected' : '' ?>>High</option>
                                <option value="medium" <?= $priority_filter == 'medium' ? 'selected' : '' ?>>Medium</option>
                                <option value="low" <?= $priority_filter == 'low' ? 'selected' : '' ?>>Low</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status" onchange="applyFilters()">
                                <option value="">All Status</option>
                                <option value="unread" <?= $status_filter == 'unread' ? 'selected' : '' ?>>Unread</option>
                                <option value="read" <?= $status_filter == 'read' ? 'selected' : '' ?>>Read</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Actions</label>
                            <div style="display: flex; gap: 8px;">
                                <button type="button" class="btn btn-secondary" onclick="clearFilters()">Clear</button>
                                <button type="submit" class="btn btn-primary">Apply</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Notices List -->
            <div class="notices-list" id="noticesList">
                <?php if ($notices_result && $notices_result->num_rows > 0): ?>
                    <?php while ($notice = $notices_result->fetch_assoc()): ?>
                        <div class="notice-card <?= $notice['is_read'] ? 'read' : 'unread' ?> <?= $notice['priority'] ?>" 
                             data-notice-id="<?= $notice['id'] ?>" 
                             onclick="toggleNotice(this, <?= $notice['id'] ?>)">
                            <div class="notice-header">
                                <div class="notice-title-section">
                                    <?php if ($notice['course_title']): ?>
                                        <div class="course-tag">
                                            <?= htmlspecialchars($notice['course_title']) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="course-tag global-notice">
                                            Global Notice
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h3 class="notice-title">
                                        <span class="priority-icon"><?= getPriorityIcon($notice['priority']) ?></span>
                                        <?= htmlspecialchars($notice['title']) ?>
                                    </h3>
                                    
                                    <div class="notice-meta">
                                        <div class="meta-item">
                                            <span>👤</span>
                                            <span><?= htmlspecialchars($notice['created_by_name']) ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <span>🕒</span>
                                            <span><?= timeAgo($notice['created_at']) ?></span>
                                        </div>
                                        <?php if ($notice['expires_at']): ?>
                                            <div class="meta-item">
                                                <span>⏰</span>
                                                <span>Expires: <?= date('M j, Y', strtotime($notice['expires_at'])) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="notice-actions">
                                    <div class="priority-badge priority-<?= $notice['priority'] ?>">
                                        <?= ucfirst($notice['priority']) ?>
                                    </div>
                                    <div class="read-status <?= $notice['is_read'] ? 'read' : 'unread' ?>">
                                        <?= $notice['is_read'] ? 'Read' : 'Unread' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="notice-content collapsed" id="content-<?= $notice['id'] ?>">
                                <?= nl2br(htmlspecialchars($notice['content'])) ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">📭</div>
                        <h3>No Notices Found</h3>
                        <p>
                            <?php if ($course_filter || $priority_filter || $status_filter): ?>
                                No notices match your current filters. Try adjusting the filters above.
                            <?php else: ?>
                                You don't have any notices at the moment. Check back later for updates from your courses.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        let filtersVisible = true;

        function toggleFilters() {
            const filtersGrid = document.getElementById('filtersGrid');
            filtersVisible = !filtersVisible;
            filtersGrid.style.display = filtersVisible ? 'grid' : 'none';
        }

        function applyFilters() {
            document.getElementById('filtersForm').submit();
        }

        function clearFilters() {
            const form = document.getElementById('filtersForm');
            const selects = form.querySelectorAll('select');
            selects.forEach(select => select.selectedIndex = 0);
            applyFilters();
        }

        function toggleNotice(element, noticeId) {
            const content = document.getElementById('content-' + noticeId);
            const isCollapsed = content.classList.contains('collapsed');
            
            if (isCollapsed) {
                content.classList.remove('collapsed');
                // Mark as read when expanded
                if (element.classList.contains('unread')) {
                    markAsRead(noticeId, element);
                }
            } else {
                content.classList.add('collapsed');
            }
        }

        function markAsRead(noticeId, element) {
            const formData = new FormData();
            formData.append('mark_read', '1');
            formData.append('notice_id', noticeId);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    element.classList.remove('unread');
                    element.classList.add('read');
                    
                    const readStatus = element.querySelector('.read-status');
                    readStatus.textContent = 'Read';
                    readStatus.classList.remove('unread');
                    readStatus.classList.add('read');
                    
                    updateStats();
                }
            })
            .catch(error => {
                console.error('Error marking notice as read:', error);
            });
        }

        function markAllAsRead() {
            const btn = document.getElementById('markAllBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner"></span> Marking...';
            btn.disabled = true;

            const formData = new FormData();
            formData.append('mark_all_read', '1');
            
            // Get current course filter
            const courseSelect = document.querySelector('select[name="course"]');
            if (courseSelect && courseSelect.value) {
                formData.append('course_filter', courseSelect.value);
            }

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    const unreadNotices = document.querySelectorAll('.notice-card.unread');
                    unreadNotices.forEach(notice => {
                        notice.classList.remove('unread');
                        notice.classList.add('read');
                        
                        const readStatus = notice.querySelector('.read-status');
                        readStatus.textContent = 'Read';
                        readStatus.classList.remove('unread');
                        readStatus.classList.add('read');
                    });
                    
                    updateStats();
                    showNotification('All notices marked as read!', 'success');
                }
            })
            .catch(error => {
                console.error('Error marking all as read:', error);
                showNotification('Error marking notices as read', 'error');
            })
            .finally(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        function updateStats() {
            // Update unread count in stats
            const unreadCount = document.querySelectorAll('.notice-card.unread').length;
            const urgentUnreadCount = document.querySelectorAll('.notice-card.unread.urgent').length;
            
            const statCards = document.querySelectorAll('.stat-card');
            if (statCards[1]) {
                statCards[1].querySelector('h3').textContent = unreadCount;
            }
            if (statCards[2]) {
                statCards[2].querySelector('h3').textContent = urgentUnreadCount;
            }
        }

        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                animation: slideInRight 0.3s ease;
                ${type === 'success' ? 'background: #28a745;' : 'background: #dc3545;'}
            `;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-expand urgent unread notices
            const urgentUnread = document.querySelectorAll('.notice-card.urgent.unread');
            urgentUnread.forEach(card => {
                const noticeId = card.dataset.noticeId;
                const content = document.getElementById('content-' + noticeId);
                if (content) {
                    content.classList.remove('collapsed');
                }
            });

            // Add CSS animation keyframes
            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>
<?php 
$conn->close(); 
?>
