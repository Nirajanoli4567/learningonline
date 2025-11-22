<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// $conn = new mysqli("localhost", "root", "", "online_teach");
// if ($conn->connect_error) {
//     die("Connection failed: " . $conn->connect_error);
// }
require "db.php"; 

$success_message = "";
$error_message = "";

// Handle Delete Notice
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_notice"])) {
    $notice_id = (int)$_POST["notice_id"];
    
    $stmt = $conn->prepare("DELETE FROM notices WHERE id = ?");
    $stmt->bind_param("i", $notice_id);
    
    if ($stmt->execute()) {
        $success_message = "Notice deleted successfully.";
    } else {
        $error_message = "Error deleting notice: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Delete All Notices
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_all_notices"])) {
    if ($conn->query("DELETE FROM notices")) {
        $success_message = "All notices deleted successfully.";
    } else {
        $error_message = "Error deleting all notices: " . $conn->error;
    }
}

// Handle Edit Notice
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_notice"])) {
    $notice_id = (int)$_POST["notice_id"];
    $title = $conn->real_escape_string($_POST["title"]);
    $content = $conn->real_escape_string($_POST["content"]);
    $course_id = !empty($_POST["course_id"]) ? (int)$_POST["course_id"] : NULL;
    $priority = $conn->real_escape_string($_POST["priority"]);
    $is_active = isset($_POST["is_active"]) ? 1 : 0;
    $expires_at = !empty($_POST["expires_at"]) ? $_POST["expires_at"] : NULL;
    
    if ($course_id === NULL) {
        $stmt = $conn->prepare("UPDATE notices SET title = ?, content = ?, course_id = NULL, priority = ?, is_active = ?, expires_at = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("sssisi", $title, $content, $priority, $is_active, $expires_at, $notice_id);
    } else {
        $stmt = $conn->prepare("UPDATE notices SET title = ?, content = ?, course_id = ?, priority = ?, is_active = ?, expires_at = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssisssi", $title, $content, $course_id, $priority, $is_active, $expires_at, $notice_id);
    }
    
    if ($stmt->execute()) {
        $success_message = "Notice updated successfully.";
    } else {
        $error_message = "Error updating notice: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Add Notice
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_notice"])) {
    $title = $conn->real_escape_string($_POST["title"]);
    $content = $conn->real_escape_string($_POST["content"]);
    $course_id = !empty($_POST["course_id"]) ? (int)$_POST["course_id"] : NULL;
    $priority = $conn->real_escape_string($_POST["priority"]);
    $expires_at = !empty($_POST["expires_at"]) ? $_POST["expires_at"] : NULL;
    $created_by = $_SESSION["user_id"];
    
    if ($course_id === NULL) {
        $stmt = $conn->prepare("INSERT INTO notices (title, content, course_id, priority, expires_at, created_by, created_at) VALUES (?, ?, NULL, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssi", $title, $content, $priority, $expires_at, $created_by);
    } else {
        $stmt = $conn->prepare("INSERT INTO notices (title, content, course_id, priority, expires_at, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssissi", $title, $content, $course_id, $priority, $expires_at, $created_by);
    }
    
    if ($stmt->execute()) {
        $success_message = "Notice created successfully.";
    } else {
        $error_message = "Error creating notice: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch notices with course information
$notices_query = $conn->query("
    SELECT n.*, c.title as course_title, u.name as created_by_name,
           (SELECT COUNT(*) FROM notice_read_status WHERE notice_id = n.id) as read_count,
           (SELECT COUNT(DISTINCT e.user_id) FROM enrollments e WHERE e.course_id = n.course_id) as total_students
    FROM notices n
    LEFT JOIN courses c ON n.course_id = c.id
    JOIN users u ON n.created_by = u.id
    ORDER BY n.created_at DESC
");

// Fetch courses for dropdown
$courses_query = $conn->query("SELECT id, title FROM courses ORDER BY title ASC");
$courses = [];
while ($course = $courses_query->fetch_assoc()) {
    $courses[] = $course;
}

function getPriorityBadgeClass($priority) {
    switch($priority) {
        case 'urgent': return 'badge-urgent';
        case 'high': return 'badge-high';
        case 'medium': return 'badge-medium';
        case 'low': return 'badge-low';
        default: return 'badge-default';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Notices</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f5f5f5; }
        .main-content { margin-left: 50px; padding: 20px; }
        .btn { 
            padding: 10px 15px; background: #2575fc; color: white; border: none; 
            border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 5px; 
        }
        .btn:hover { background: #1a5ed6; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }
        .btn-small { padding: 5px 10px; font-size: 0.9em; }
        
        .form-container { 
            display: none; margin: 20px 0; padding: 20px; border: 1px solid #ddd; 
            background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
        }
        .form-container.active { display: block; animation: fadeIn 0.4s ease; }
        
        label { display: block; margin-top: 10px; font-weight: bold; color: #333; }
        input[type=text], input[type=datetime-local], textarea, select { 
            width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; 
            border-radius: 4px; box-sizing: border-box; 
        }
        textarea { resize: vertical; min-height: 120px; }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .checkbox-container { display: flex; align-items: center; margin-top: 10px; }
        .checkbox-container input[type=checkbox] { width: auto; margin-right: 8px; margin-top: 0; }
        
        #searchInput { width: 50%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 6px; }
        
        table { 
            width: 100%; border-collapse: collapse; margin-top: 20px; background: white; 
            border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
        }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        tr:hover { background-color: #f5f5f5; }
        
        .notice-content-preview { 
            max-width: 300px; overflow: hidden; text-overflow: ellipsis; 
            white-space: nowrap; font-size: 0.9em; color: #666; 
        }
        
        .badge { 
            padding: 4px 8px; border-radius: 12px; font-size: 0.85em; 
            font-weight: 600; text-transform: uppercase; 
        }
        .badge-urgent { background: #fff5f5; color: #dc3545; border: 1px solid #fecaca; }
        .badge-high { background: #fff7ed; color: #ea580c; border: 1px solid #fed7aa; }
        .badge-medium { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
        .badge-low { background: #f0fdf4; color: #059669; border: 1px solid #bbf7d0; }
        
        .course-badge { 
            background: linear-gradient(135deg, #28a745, #20c997); 
            color: white; padding: 4px 8px; border-radius: 12px; 
            font-size: 0.85em; display: inline-block; 
        }
        .global-badge { 
            background: linear-gradient(135deg, #6f42c1, #5a32a3); 
            color: white; padding: 4px 8px; border-radius: 12px; 
            font-size: 0.85em; display: inline-block; 
        }
        
        .status-active { color: #28a745; font-weight: bold; }
        .status-inactive { color: #dc3545; font-weight: bold; }
        .status-expired { color: #ffc107; font-weight: bold; }
        
        .success-message { 
            background-color: #d4edda; color: #155724; padding: 10px; 
            border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px; 
        }
        .error-message { 
            background-color: #f8d7da; color: #721c24; padding: 10px; 
            border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 20px; 
        }
        
        .modal { 
            display: none; position: fixed; z-index: 1000; left: 0; top: 0; 
            width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); 
        }
        .modal-content { 
            background-color: #fefefe; margin: 3% auto; padding: 20px; 
            border-radius: 8px; width: 90%; max-width: 700px; max-height: 85vh; overflow-y: auto; 
        }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: black; }
        
        .info-text { font-size: 0.9em; color: #666; margin-top: 5px; }
        .stats-badge { 
            display: inline-block; background: #e9ecef; padding: 4px 8px; 
            border-radius: 4px; font-size: 0.85em; margin-right: 5px; 
        }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
            #searchInput { width: 100%; }
            table { font-size: 0.9em; }
            .notice-content-preview { max-width: 150px; }
        }
    </style>
</head>
<body>
    <?php include "navbarside.php"; ?>
    
    <div class="main-content">
        <h1>📢 Manage Notices</h1>

        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <button class="btn" onclick="toggleForm('addForm')">+ Create New Notice</button>
        <?php if ($notices_query->num_rows > 0): ?>
            <button class="btn btn-danger" onclick="confirmDeleteAll()">Delete All Notices</button>
        <?php endif; ?>

        <!-- Add Notice Form -->
        <div id="addForm" class="form-container">
            <h2>Create New Notice</h2>
            <form method="POST">
                <label>Notice Title *</label>
                <input type="text" name="title" required placeholder="Enter notice title">

                <label>Notice Content *</label>
                <textarea name="content" required placeholder="Enter the full notice content here..."></textarea>

                <div class="form-row">
                    <div>
                        <label>Target Audience</label>
                        <select name="course_id">
                            <option value="">All Students (Global Notice)</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="info-text">Leave as "All Students" to send to everyone</div>
                    </div>
                    <div>
                        <label>Priority Level *</label>
                        <select name="priority" required>
                            <option value="low">📝 Low - General Information</option>
                            <option value="medium" selected>📢 Medium - Important Update</option>
                            <option value="high">⚠️ High - Urgent Attention</option>
                            <option value="urgent">🚨 Urgent - Critical Alert</option>
                        </select>
                    </div>
                </div>

                <label>Expiration Date (Optional)</label>
                <input type="datetime-local" name="expires_at">
                <div class="info-text">Leave empty if notice doesn't expire</div>

                <br><br>
                <button type="submit" name="add_notice" class="btn">📤 Publish Notice</button>
                <button type="button" class="btn btn-danger" onclick="toggleForm('addForm')">Cancel</button>
            </form>
        </div>

        <input type="text" id="searchInput" placeholder="Search notices by title, content, or course...">

        <h2>Published Notices</h2>
        <table id="noticesTable">
            <thead>
                <tr>
                    <th>Notice</th>
                    <th>Target</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Engagement</th>
                    <th>Created By</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $notices_query->fetch_assoc()): 
                    $is_expired = $row['expires_at'] && strtotime($row['expires_at']) < time();
                    $total_audience = $row['course_id'] ? $row['total_students'] : 'All';
                ?>
                    <tr>
                        <td>
                            <strong><?= getPriorityIcon($row['priority']) ?> <?= htmlspecialchars($row['title']) ?></strong>
                            <div class="notice-content-preview"><?= htmlspecialchars($row['content']) ?></div>
                        </td>
                        <td>
                            <?php if ($row['course_id']): ?>
                                <span class="course-badge"><?= htmlspecialchars($row['course_title']) ?></span>
                            <?php else: ?>
                                <span class="global-badge">🌐 All Students</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= getPriorityBadgeClass($row['priority']) ?>">
                                <?= ucfirst($row['priority']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($is_expired): ?>
                                <span class="status-expired">⏰ Expired</span>
                            <?php elseif ($row['is_active']): ?>
                                <span class="status-active">✓ Active</span>
                            <?php else: ?>
                                <span class="status-inactive">✗ Inactive</span>
                            <?php endif; ?>
                            <?php if ($row['expires_at']): ?>
                                <div style="font-size: 0.8em; color: #666;">
                                    Expires: <?= date('M j, Y', strtotime($row['expires_at'])) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="stats-badge">📖 <?= $row['read_count'] ?> reads</span>
                            <?php if ($total_audience !== 'All'): ?>
                                <br><span class="stats-badge">👥 <?= $total_audience ?> students</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['created_by_name']) ?></td>
                        <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-warning btn-small" onclick="editNotice(
                                <?= $row['id'] ?>, 
                                '<?= addslashes($row['title']) ?>', 
                                '<?= addslashes($row['content']) ?>', 
                                <?= $row['course_id'] ? $row['course_id'] : 'null' ?>, 
                                '<?= $row['priority'] ?>', 
                                <?= $row['is_active'] ?>,
                                '<?= $row['expires_at'] ?>'
                            )">Edit</button>
                            <button class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>')">Delete</button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Edit Notice Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editModal')">&times;</span>
            <h2>Edit Notice</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="notice_id" id="edit_notice_id">
                
                <label>Notice Title *</label>
                <input type="text" name="title" id="edit_title" required>

                <label>Notice Content *</label>
                <textarea name="content" id="edit_content" required></textarea>

                <div class="form-row">
                    <div>
                        <label>Target Audience</label>
                        <select name="course_id" id="edit_course_id">
                            <option value="">All Students (Global Notice)</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Priority Level *</label>
                        <select name="priority" id="edit_priority" required>
                            <option value="low">📝 Low</option>
                            <option value="medium">📢 Medium</option>
                            <option value="high">⚠️ High</option>
                            <option value="urgent">🚨 Urgent</option>
                        </select>
                    </div>
                </div>

                <label>Expiration Date</label>
                <input type="datetime-local" name="expires_at" id="edit_expires_at">

                <div class="checkbox-container">
                    <input type="checkbox" name="is_active" id="edit_is_active" value="1">
                    <label for="edit_is_active">Active (visible to students)</label>
                </div>

                <br><br>
                <button type="submit" name="edit_notice" class="btn">Update Notice</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('editModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            <h2>⚠️ Confirm Delete</h2>
            <p>Are you sure you want to delete the notice <strong id="delete_notice_title"></strong>?</p>
            <p style="color: #dc3545;">This action cannot be undone. All read status data will also be deleted.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="notice_id" id="delete_notice_id">
                <button type="submit" name="delete_notice" class="btn btn-danger">Yes, Delete Notice</button>
                <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Delete All Confirmation Modal -->
    <div id="deleteAllModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteAllModal')">&times;</span>
            <h2>⚠️ Confirm Delete All</h2>
            <p>Are you sure you want to delete <strong>ALL</strong> notices?</p>
            <p style="color: #dc3545; font-weight: bold;">This action is irreversible and will remove all notices and their read history.</p>
            <form method="POST">
                <button type="submit" name="delete_all_notices" class="btn btn-danger">Yes, Delete All Notices</button>
                <button type="button" class="btn" onclick="closeModal('deleteAllModal')">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function toggleForm(formId) {
            const form = document.getElementById(formId);
            form.classList.toggle("active");
        }

        function editNotice(id, title, content, courseId, priority, isActive, expiresAt) {
            document.getElementById('edit_notice_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_content').value = content;
            document.getElementById('edit_course_id').value = courseId || '';
            document.getElementById('edit_priority').value = priority;
            document.getElementById('edit_is_active').checked = isActive == 1;
            
            // Format datetime for input
            if (expiresAt && expiresAt !== 'null') {
                const date = new Date(expiresAt);
                const formatted = date.getFullYear() + '-' + 
                    String(date.getMonth() + 1).padStart(2, '0') + '-' + 
                    String(date.getDate()).padStart(2, '0') + 'T' + 
                    String(date.getHours()).padStart(2, '0') + ':' + 
                    String(date.getMinutes()).padStart(2, '0');
                document.getElementById('edit_expires_at').value = formatted;
            } else {
                document.getElementById('edit_expires_at').value = '';
            }
            
            document.getElementById('editModal').style.display = 'block';
        }

        function confirmDelete(id, title) {
            document.getElementById('delete_notice_id').value = id;
            document.getElementById('delete_notice_title').textContent = title;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function confirmDeleteAll() {
            document.getElementById('deleteAllModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = ['editModal', 'deleteModal', 'deleteAllModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }

        // Search Function
        document.getElementById("searchInput").addEventListener("keyup", function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll("#noticesTable tbody tr");
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
