<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

require "db.php"; 
$success_message = "";
$error_message = "";

// Function to extract YouTube video ID from URL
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

// Function to generate YouTube embed URL
function getYouTubeEmbedUrl($url) {
    $videoId = getYouTubeVideoId($url);
    return $videoId ? "https://www.youtube.com/embed/" . $videoId : null;
}

// Function to generate YouTube thumbnail URL
function getYouTubeThumbnail($url) {
    $videoId = getYouTubeVideoId($url);
    return $videoId ? "https://img.youtube.com/vi/" . $videoId . "/maxresdefault.jpg" : null;
}

// Handle Delete Video
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_video"])) {
    $video_id = (int)$_POST["video_id"];
    
    $stmt = $conn->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->bind_param("i", $video_id);
    
    if ($stmt->execute()) {
        $success_message = "Video deleted successfully.";
    } else {
        $error_message = "Error deleting video: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Edit Video
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_video"])) {
    $video_id = (int)$_POST["video_id"];
    $title = $conn->real_escape_string($_POST["title"]);
    $description = $conn->real_escape_string($_POST["description"]);
    $youtube_url = $conn->real_escape_string($_POST["youtube_url"]);
    $course_id = (int)$_POST["course_id"];
    $video_order = (int)$_POST["video_order"];
    $duration = $conn->real_escape_string($_POST["duration"]);
    $is_active = isset($_POST["is_active"]) ? 1 : 0;
    
    // Generate thumbnail URL
    $thumbnail_url = getYouTubeThumbnail($youtube_url);
    
    $stmt = $conn->prepare("UPDATE videos SET title = ?, description = ?, youtube_url = ?, course_id = ?, video_order = ?, duration = ?, thumbnail_url = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("sssiiisii", $title, $description, $youtube_url, $course_id, $video_order, $duration, $thumbnail_url, $is_active, $video_id);
    
    if ($stmt->execute()) {
        $success_message = "Video updated successfully.";
    } else {
        $error_message = "Error updating video: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Add Video
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_video"])) {
    $title = $conn->real_escape_string($_POST["title"]);
    $description = $conn->real_escape_string($_POST["description"]);
    $youtube_url = $conn->real_escape_string($_POST["youtube_url"]);
    $course_id = (int)$_POST["course_id"];
    $video_order = (int)$_POST["video_order"];
    $duration = $conn->real_escape_string($_POST["duration"]);
    $created_by = $_SESSION["user_id"];
    
    // Validate YouTube URL
    if (!getYouTubeVideoId($youtube_url)) {
        $error_message = "Please enter a valid YouTube URL.";
    } else {
        // Generate thumbnail URL
        $thumbnail_url = getYouTubeThumbnail($youtube_url);
        
        $stmt = $conn->prepare("INSERT INTO videos (title, description, youtube_url, course_id, video_order, duration, thumbnail_url, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssiissi", $title, $description, $youtube_url, $course_id, $video_order, $duration, $thumbnail_url, $created_by);
        
        if ($stmt->execute()) {
            $success_message = "Video added successfully.";
        } else {
            $error_message = "Error adding video: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch videos with course information
$videos_query = $conn->query("
    SELECT v.*, c.title as course_title, u.name as created_by_name
    FROM videos v
    JOIN courses c ON v.course_id = c.id
    JOIN users u ON v.created_by = u.id
    ORDER BY c.title ASC, v.video_order ASC
");

// Fetch courses for dropdown
$courses_query = $conn->query("SELECT id, title FROM courses ORDER BY title ASC");
$courses = [];
while ($course = $courses_query->fetch_assoc()) {
    $courses[] = $course;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Videos</title>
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
        input[type=text], input[type=number], input[type=url], textarea, select { 
            width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; 
            border-radius: 4px; box-sizing: border-box; 
        }
        textarea { resize: vertical; min-height: 80px; }
        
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
        
        .video-thumbnail { width: 120px; height: 68px; object-fit: cover; border-radius: 4px; }
        .video-preview { display: flex; align-items: center; gap: 10px; }
        .video-info h4 { margin: 0 0 5px 0; font-size: 0.9em; }
        .video-info p { margin: 0; font-size: 0.8em; color: #666; }
        
        .status-active { color: #28a745; font-weight: bold; }
        .status-inactive { color: #dc3545; font-weight: bold; }
        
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
            background-color: #fefefe; margin: 5% auto; padding: 20px; 
            border-radius: 8px; width: 90%; max-width: 600px; max-height: 80vh; overflow-y: auto; 
        }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: black; }
        
        .url-help { font-size: 0.9em; color: #666; margin-top: 5px; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <?php // 
    include "navbarside.php"; ?>
    
    <div class="main-content">
        <h1>Manage Videos</h1>

        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <button class="btn" onclick="toggleForm('addForm')">+ Add New Video</button>

        <!-- Add Video Form -->
        <div id="addForm" class="form-container">
            <h2>Add New Video</h2>
            <form method="POST">
                <label>Video Title</label>
                <input type="text" name="title" required>

                <label>Description</label>
                <textarea name="description" placeholder="Brief description of the video content"></textarea>

                <label>YouTube URL</label>
                <input type="url" name="youtube_url" required placeholder="https://www.youtube.com/watch?v=...">
                <div class="url-help">Supported formats: youtube.com/watch?v=ID, youtu.be/ID, youtube.com/embed/ID</div>

                <div class="form-row">
                    <div>
                        <label>Course</label>
                        <select name="course_id" required>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Video Order</label>
                        <input type="number" name="video_order" value="1" min="1" required>
                    </div>
                </div>

                <label>Duration (optional)</label>
                <input type="text" name="duration" placeholder="e.g., 15:30 or 25 minutes">

                <br><br>
                <button type="submit" name="add_video" class="btn">Save Video</button>
                <button type="button" class="btn btn-danger" onclick="toggleForm('addForm')">Cancel</button>
            </form>
        </div>

        <input type="text" id="searchInput" placeholder="Search videos...">

        <h2>Video Library</h2>
        <table id="videosTable">
            <thead>
                <tr>
                    <th>Video</th>
                    <th>Course</th>
                    <th>Order</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $videos_query->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="video-preview">
                                <?php if ($row['thumbnail_url']): ?>
                                    <img src="<?= htmlspecialchars($row['thumbnail_url']) ?>" alt="Thumbnail" class="video-thumbnail">
                                <?php endif; ?>
                                <div class="video-info">
                                    <h4><?= htmlspecialchars($row['title']) ?></h4>
                                    <p><?= htmlspecialchars(substr($row['description'], 0, 100)) ?><?= strlen($row['description']) > 100 ? '...' : '' ?></p>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($row['course_title']) ?></td>
                        <td><?= $row['video_order'] ?></td>
                        <td><?= htmlspecialchars($row['duration'] ?: 'N/A') ?></td>
                        <td>
                            <span class="<?= $row['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $row['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['created_by_name']) ?></td>
                        <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-warning btn-small" onclick="editVideo(
                                <?= $row['id'] ?>, 
                                '<?= addslashes($row['title']) ?>', 
                                '<?= addslashes($row['description']) ?>', 
                                '<?= addslashes($row['youtube_url']) ?>', 
                                <?= $row['course_id'] ?>, 
                                <?= $row['video_order'] ?>, 
                                '<?= addslashes($row['duration']) ?>', 
                                <?= $row['is_active'] ?>
                            )">Edit</button>
                            <button class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>')">Delete</button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Edit Video Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editModal')">&times;</span>
            <h2>Edit Video</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="video_id" id="edit_video_id">
                
                <label>Video Title</label>
                <input type="text" name="title" id="edit_title" required>

                <label>Description</label>
                <textarea name="description" id="edit_description"></textarea>

                <label>YouTube URL</label>
                <input type="url" name="youtube_url" id="edit_youtube_url" required>

                <div class="form-row">
                    <div>
                        <label>Course</label>
                        <select name="course_id" id="edit_course_id" required>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Video Order</label>
                        <input type="number" name="video_order" id="edit_video_order" min="1" required>
                    </div>
                </div>

                <label>Duration</label>
                <input type="text" name="duration" id="edit_duration">

                <div class="checkbox-container">
                    <input type="checkbox" name="is_active" id="edit_is_active" value="1">
                    <label for="edit_is_active">Active (visible to students)</label>
                </div>

                <br><br>
                <button type="submit" name="edit_video" class="btn">Update Video</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('editModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            <h2>Confirm Delete</h2>
            <p>Are you sure you want to delete the video <strong id="delete_video_title"></strong>?</p>
            <p style="color: #dc3545;">This action cannot be undone.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="video_id" id="delete_video_id">
                <button type="submit" name="delete_video" class="btn btn-danger">Yes, Delete Video</button>
                <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function toggleForm(formId) {
            const form = document.getElementById(formId);
            form.classList.toggle("active");
        }

        function editVideo(id, title, description, youtubeUrl, courseId, videoOrder, duration, isActive) {
            document.getElementById('edit_video_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_youtube_url').value = youtubeUrl;
            document.getElementById('edit_course_id').value = courseId;
            document.getElementById('edit_video_order').value = videoOrder;
            document.getElementById('edit_duration').value = duration;
            document.getElementById('edit_is_active').checked = isActive == 1;
            
            document.getElementById('editModal').style.display = 'block';
        }

        function confirmDelete(id, title) {
            document.getElementById('delete_video_id').value = id;
            document.getElementById('delete_video_title').textContent = title;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = ['editModal', 'deleteModal'];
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
            let rows = document.querySelectorAll("#videosTable tbody tr");
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>