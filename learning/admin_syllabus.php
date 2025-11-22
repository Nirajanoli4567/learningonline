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

// Handle Upload Syllabus
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_syllabus"])) {
    $course_id = (int)$_POST["course_id"];
    
    if (isset($_FILES["syllabus_file"]) && $_FILES["syllabus_file"]["error"] === 0) {
        $allowed = ["pdf", "doc", "docx"];
        $filename = $_FILES["syllabus_file"]["name"];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        $filesize = $_FILES["syllabus_file"]["size"];
        
        // Check file size (10MB max)
        if ($filesize > 10 * 1024 * 1024) {
            $error_message = "File size exceeds 10MB limit.";
        } elseif (in_array(strtolower($filetype), $allowed)) {
            $upload_dir = "uploads/syllabus/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Delete old syllabus if exists
            $old_syllabus = $conn->query("SELECT syllabus FROM courses WHERE id = $course_id")->fetch_assoc();
            if ($old_syllabus && $old_syllabus['syllabus'] && file_exists($old_syllabus['syllabus'])) {
                unlink($old_syllabus['syllabus']);
            }
            
            $new_filename = "syllabus_" . $course_id . "_" . time() . "." . $filetype;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES["syllabus_file"]["tmp_name"], $upload_path)) {
                $stmt = $conn->prepare("UPDATE courses SET syllabus = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("si", $upload_path, $course_id);
                
                if ($stmt->execute()) {
                    $success_message = "Syllabus uploaded successfully!";
                } else {
                    $error_message = "Database error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $error_message = "Failed to upload file.";
            }
        } else {
            $error_message = "Invalid file type. Only PDF, DOC, and DOCX files are allowed.";
        }
    } else {
        $error_message = "No file uploaded or upload error occurred.";
    }
}

// Handle Delete Syllabus
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_syllabus"])) {
    $course_id = (int)$_POST["course_id"];
    
    $course = $conn->query("SELECT syllabus FROM courses WHERE id = $course_id")->fetch_assoc();
    
    if ($course && $course['syllabus']) {
        if (file_exists($course['syllabus'])) {
            unlink($course['syllabus']);
        }
        
        $stmt = $conn->prepare("UPDATE courses SET syllabus = NULL, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $course_id);
        
        if ($stmt->execute()) {
            $success_message = "Syllabus deleted successfully!";
        } else {
            $error_message = "Error deleting syllabus: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch courses with syllabus AND preview video information
$courses_query = $conn->query("
    SELECT c.*, u.name as created_by_name,
           CASE WHEN c.syllabus IS NOT NULL AND c.syllabus != '' THEN 1 ELSE 0 END as has_syllabus,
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
    <title>Manage Course Syllabus</title>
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
        
        .video-preview-thumb { width: 100px; height: 56px; object-fit: cover; border-radius: 4px; }
        
        .status-uploaded { color: #28a745; font-weight: bold; }
        .status-missing { color: #dc3545; font-weight: bold; }
        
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
        
        .file-input-wrapper {
            position: relative;
            margin: 15px 0;
        }
        
        .file-input-wrapper input[type=file] {
            display: none;
        }
        
        .file-input-label {
            display: inline-block;
            padding: 10px 20px;
            background: #2575fc;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .file-input-label:hover {
            background: #1a5ed6;
        }
        
        .file-name {
            margin-left: 15px;
            font-style: italic;
            color: #666;
            font-size: 0.9em;
        }
        
        .file-info {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 0.9em;
            color: #666;
        }
        
        .file-preview {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: #e9ecef;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .file-icon {
            font-size: 32px;
            color: #dc3545;
        }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <?php include "navbarside.php"; ?>
    
    <div class="main-content">
        <h1>📄 Manage Course Syllabus</h1>

        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <input type="text" id="searchInput" placeholder="Search courses...">

        <h2>Course Syllabus & Preview Management</h2>
        <table id="coursesTable">
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Price</th>
                    <th>Preview Video</th>
                    <th>Syllabus Status</th>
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
                                    <p><?= htmlspecialchars(substr($row['description'], 0, 60)) ?><?= strlen($row['description']) > 60 ? '...' : '' ?></p>
                                </div>
                            </div>
                        </td>
                        <td>$<?= number_format($row['price'], 2) ?></td>
                        <td>
                            <?php if ($row['has_preview']): ?>
                                <img src="<?= getYouTubeThumbnail($row['preview_video_url']) ?>" alt="Preview" class="video-preview-thumb">
                                <br>
                                <small style="color: #28a745;">✓ Has Preview</small>
                            <?php else: ?>
                                <span style="color: #999;">No preview video</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['has_syllabus']): ?>
                                <span class="status-uploaded">✓ Uploaded</span>
                            <?php else: ?>
                                <span class="status-missing">✗ Not Uploaded</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['has_syllabus']): ?>
                                <a href="<?= htmlspecialchars($row['syllabus']) ?>" target="_blank" class="btn btn-success btn-small">📄 View</a>
                                <button class="btn btn-warning btn-small" onclick="openUploadModal(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>')">Replace</button>
                                <button class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>')">Delete</button>
                            <?php else: ?>
                                <button class="btn btn-small" onclick="openUploadModal(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>')">📤 Upload</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Upload Modal -->
    <div id="uploadModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('uploadModal')">&times;</span>
            <h2>Upload Course Syllabus</h2>
            <p id="modalCourseName" style="color: #666; margin-bottom: 20px; font-size: 1.1em;"></p>
            
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="course_id" id="upload_course_id">
                
                <label style="display: block; font-weight: bold; margin-bottom: 10px;">Select Syllabus File</label>
                
                <div class="file-input-wrapper">
                    <input type="file" name="syllabus_file" id="syllabusFile" accept=".pdf,.doc,.docx" required onchange="showFileName()">
                    <label for="syllabusFile" class="file-input-label">
                        📁 Choose File
                    </label>
                    <span class="file-name" id="fileName">No file chosen</span>
                </div>
                
                <div id="filePreview" class="file-preview" style="display: none;">
                    <div class="file-icon">📄</div>
                    <div>
                        <strong id="selectedFileName"></strong>
                        <br>
                        <small id="selectedFileSize"></small>
                    </div>
                </div>
                
                <div class="file-info">
                    <strong>📌 Requirements:</strong><br>
                    • Maximum file size: 10MB<br>
                    • Allowed formats: PDF, DOC, DOCX<br>
                    • File will replace existing syllabus if any
                </div>

                <br>
                <button type="submit" name="upload_syllabus" class="btn btn-success">✓ Upload Syllabus</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('uploadModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            <h2>⚠️ Confirm Delete</h2>
            <p>Are you sure you want to delete the syllabus for:</p>
            <p style="font-weight: bold; color: #2575fc; font-size: 1.1em;" id="delete_course_title"></p>
            <p style="color: #dc3545; font-weight: 500;">This action cannot be undone. Students will no longer be able to download this syllabus.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="course_id" id="delete_course_id">
                <button type="submit" name="delete_syllabus" class="btn btn-danger">Yes, Delete Syllabus</button>
                <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openUploadModal(courseId, courseTitle) {
            document.getElementById('upload_course_id').value = courseId;
            document.getElementById('modalCourseName').innerHTML = '<strong>Course:</strong> ' + courseTitle;
            document.getElementById('uploadModal').style.display = 'block';
        }

        function confirmDelete(courseId, courseTitle) {
            document.getElementById('delete_course_id').value = courseId;
            document.getElementById('delete_course_title').textContent = courseTitle;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            if (modalId === 'uploadModal') {
                document.getElementById('uploadForm').reset();
                document.getElementById('fileName').textContent = 'No file chosen';
                document.getElementById('filePreview').style.display = 'none';
            }
        }

        function showFileName() {
            const input = document.getElementById('syllabusFile');
            const fileNameDisplay = document.getElementById('fileName');
            const filePreview = document.getElementById('filePreview');
            const selectedFileName = document.getElementById('selectedFileName');
            const selectedFileSize = document.getElementById('selectedFileSize');
            
            if (input.files.length > 0) {
                const file = input.files[0];
                const fileName = file.name;
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                
                fileNameDisplay.textContent = fileName;
                selectedFileName.textContent = fileName;
                selectedFileSize.textContent = fileSize + ' MB';
                filePreview.style.display = 'flex';
                
                if (file.size > 10 * 1024 * 1024) {
                    alert('File size exceeds 10MB limit!');
                    input.value = '';
                    fileNameDisplay.textContent = 'No file chosen';
                    filePreview.style.display = 'none';
                }
            } else {
                fileNameDisplay.textContent = 'No file chosen';
                filePreview.style.display = 'none';
            }
        }

        window.onclick = function(event) {
            const modals = ['uploadModal', 'deleteModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }

        document.getElementById("searchInput").addEventListener("keyup", function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll("#coursesTable tbody tr");
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });
        });

        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('syllabusFile');
            if (!fileInput.files.length) {
                e.preventDefault();
                alert('Please select a file to upload!');
                return false;
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
