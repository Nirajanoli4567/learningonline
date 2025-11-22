<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "online_teach");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

// Function to extract YouTube video ID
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

// Function to generate YouTube thumbnail
function getYouTubeThumbnail($url) {
    $videoId = getYouTubeVideoId($url);
    return $videoId ? "https://img.youtube.com/vi/" . $videoId . "/maxresdefault.jpg" : null;
}

// Handle Add/Update Preview Video
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_preview"])) {
    $course_id = (int)$_POST["course_id"];
    $preview_video_url = $conn->real_escape_string($_POST["preview_video_url"]);
    
    // Validate YouTube URL
    if (!empty($preview_video_url) && !getYouTubeVideoId($preview_video_url)) {
        $error_message = "Please enter a valid YouTube URL.";
    } else {
        $stmt = $conn->prepare("UPDATE courses SET preview_video_url = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $preview_video_url, $course_id);
        
        if ($stmt->execute()) {
            $success_message = "Preview video updated successfully!";
        } else {
            $error_message = "Error updating preview video: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Delete Preview Video
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_preview"])) {
    $course_id = (int)$_POST["course_id"];
    
    $stmt = $conn->prepare("UPDATE courses SET preview_video_url = NULL, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    
    if ($stmt->execute()) {
        $success_message = "Preview video removed successfully!";
    } else {
        $error_message = "Error removing preview video: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch courses with preview video info
$courses_query = $conn->query("
    SELECT c.*, u.name as created_by_name,
           CASE WHEN c.preview_video_url IS NOT NULL AND c.preview_video_url != '' THEN 1 ELSE 0 END as has_preview
    FROM courses c
    JOIN users u ON c.created_by = u.id
    ORDER BY c.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Course Preview Videos</title>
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
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }
        .btn-small { padding: 5px 10px; font-size: 0.9em; }
        
        #searchInput { width: 50%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 6px; }
        
        table { 
            width: 100%; border-collapse: collapse; margin-top: 20px; background: white; 
            border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
        }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        tr:hover { background-color: #f5f5f5; }
        
        .course-info { display: flex; align-items: center; gap: 10px; }
        .course-thumbnail { width: 80px; height: 60px; object-fit: cover; border-radius: 4px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; }
        .course-details h4 { margin: 0 0 5px 0; font-size: 0.95em; }
        .course-details p { margin: 0; font-size: 0.85em; color: #666; }
        
        .video-preview { width: 120px; height: 68px; object-fit: cover; border-radius: 4px; }
        
        .status-has-preview { color: #28a745; font-weight: bold; }
        .status-no-preview { color: #dc3545; font-weight: bold; }
        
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
            border-radius: 8px; width: 90%; max-width: 700px; max-height: 85vh; overflow-y: auto; 
        }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: black; }
        
        .url-help { font-size: 0.9em; color: #666; margin-top: 5px; }
        
        .video-preview-box {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            display: none;
        }
        
        .video-preview-box.active {
            display: block;
        }
        
        .preview-iframe {
            width: 100%;
            height: 350px;
            border: none;
            border-radius: 8px;
        }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <?php include "navbarside.php"; ?>
    
    <div class="main-content">
        <h1>🎬 Manage Course Preview Videos</h1>

        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <input type="text" id="searchInput" placeholder="Search courses...">

        <h2>Course Preview Video Management</h2>
        <table id="coursesTable">
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Preview Video</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $courses_query->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="course-info">
                                <div class="course-thumbnail">
                                    <?php if ($row['thumbnail']): ?>
                                        <img src="<?= htmlspecialchars($row['thumbnail']) ?>" alt="Thumbnail" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;">
                                    <?php else: ?>
                                        📚
                                    <?php endif; ?>
                                </div>
                                <div class="course-details">
                                    <h4><?= htmlspecialchars($row['title']) ?></h4>
                                    <p>$<?= number_format($row['price'], 2) ?> • By <?= htmlspecialchars($row['created_by_name']) ?></p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($row['has_preview']): ?>
                                <img src="<?= getYouTubeThumbnail($row['preview_video_url']) ?>" alt="Preview" class="video-preview">
                            <?php else: ?>
                                <span style="color: #999;">No preview video</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['has_preview']): ?>
                                <span class="status-has-preview">✓ Has Preview</span>
                            <?php else: ?>
                                <span class="status-no-preview">✗ No Preview</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['has_preview']): ?>
                                <button class="btn btn-success btn-small" onclick="viewPreview('<?= addslashes($row['preview_video_url']) ?>')">▶ Watch</button>
                                <button class="btn btn-warning btn-small" onclick="openUpdateModal(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>', '<?= addslashes($row['preview_video_url']) ?>')">Edit</button>
                                <button class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>')">Remove</button>
                            <?php else: ?>
                                <button class="btn btn-small" onclick="openUpdateModal(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>', '')">+ Add Preview</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Update Preview Video Modal -->
    <div id="updateModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('updateModal')">&times;</span>
            <h2>Add/Update Preview Video</h2>
            <p id="modalCourseName" style="color: #666; margin-bottom: 20px; font-size: 1.1em;"></p>
            
            <form method="POST" id="updateForm">
                <input type="hidden" name="course_id" id="update_course_id">
                
                <label style="display: block; font-weight: bold; margin-bottom: 10px;">YouTube Video URL</label>
                <input type="url" name="preview_video_url" id="preview_video_url" placeholder="https://www.youtube.com/watch?v=..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;" required>
                <div class="url-help">Supported formats: youtube.com/watch?v=ID, youtu.be/ID, youtube.com/embed/ID</div>
                
                <button type="button" class="btn" style="margin-top: 15px;" onclick="previewVideo()">👁️ Preview Video</button>
                
                <div id="videoPreviewBox" class="video-preview-box">
                    <h4 style="margin-top: 0;">Video Preview:</h4>
                    <iframe id="previewIframe" class="preview-iframe" allowfullscreen></iframe>
                </div>

                <br><br>
                <button type="submit" name="update_preview" class="btn btn-success">✓ Save Preview Video</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('updateModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- View Preview Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('viewModal')">&times;</span>
            <h2>Preview Video</h2>
            <div style="margin-top: 20px;">
                <iframe id="viewIframe" class="preview-iframe" style="height: 400px;" allowfullscreen></iframe>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            <h2>⚠️ Confirm Remove</h2>
            <p>Are you sure you want to remove the preview video for:</p>
            <p style="font-weight: bold; color: #2575fc; font-size: 1.1em;" id="delete_course_title"></p>
            <p style="color: #666;">The course will no longer have a preview video on the landing page.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="course_id" id="delete_course_id">
                <button type="submit" name="delete_preview" class="btn btn-danger">Yes, Remove Preview</button>
                <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openUpdateModal(courseId, courseTitle, currentUrl) {
            document.getElementById('update_course_id').value = courseId;
            document.getElementById('modalCourseName').innerHTML = '<strong>Course:</strong> ' + courseTitle;
            document.getElementById('preview_video_url').value = currentUrl || '';
            document.getElementById('videoPreviewBox').classList.remove('active');
            document.getElementById('updateModal').style.display = 'block';
        }

        function confirmDelete(courseId, courseTitle) {
            document.getElementById('delete_course_id').value = courseId;
            document.getElementById('delete_course_title').textContent = courseTitle;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function viewPreview(videoUrl) {
            const videoId = extractYouTubeId(videoUrl);
            if (videoId) {
                document.getElementById('viewIframe').src = 'https://www.youtube.com/embed/' + videoId;
                document.getElementById('viewModal').style.display = 'block';
            }
        }

        function previewVideo() {
            const url = document.getElementById('preview_video_url').value;
            const videoId = extractYouTubeId(url);
            
            if (videoId) {
                document.getElementById('previewIframe').src = 'https://www.youtube.com/embed/' + videoId;
                document.getElementById('videoPreviewBox').classList.add('active');
            } else {
                alert('Please enter a valid YouTube URL');
            }
        }

        function extractYouTubeId(url) {
            const patterns = [
                /youtube\.com\/watch\?v=([^&]+)/,
                /youtu\.be\/([^?]+)/,
                /youtube\.com\/embed\/([^?]+)/,
                /youtube\.com\/v\/([^?]+)/
            ];
            
            for (let pattern of patterns) {
                const match = url.match(pattern);
                if (match) return match[1];
            }
            return null;
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            if (modalId === 'updateModal') {
                document.getElementById('updateForm').reset();
                document.getElementById('videoPreviewBox').classList.remove('active');
            }
            if (modalId === 'viewModal') {
                document.getElementById('viewIframe').src = '';
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = ['updateModal', 'deleteModal', 'viewModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    closeModal(modalId);
                }
            });
        }

        // Search Function
        document.getElementById("searchInput").addEventListener("keyup", function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll("#coursesTable tbody tr");
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
