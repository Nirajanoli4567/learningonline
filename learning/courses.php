<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

require "db.php"; 

// Create upload directories if they don't exist
$upload_dirs = ['uploads/thumbnails/', 'uploads/syllabi/'];
foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Function to handle file uploads
function upload_file($file_input_name, $upload_dir) {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES[$file_input_name];
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $unique_name = uniqid() . '.' . $file_extension;
        $target_file = $upload_dir . $unique_name;

        // Validate file types
        $allowed_image_types = ['jpg', 'jpeg', 'png', 'gif'];
        $allowed_document_types = ['pdf'];
        
        if ($file_input_name === 'thumbnail' && !in_array(strtolower($file_extension), $allowed_image_types)) {
            return false;
        }
        
        if ($file_input_name === 'syllabus' && !in_array(strtolower($file_extension), $allowed_document_types)) {
            return false;
        }

        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            return $target_file;
        }
    }
    return null;
}

$success_message = "";
$error_message = "";

// Handle Delete Course
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_course"])) {
    $course_id = (int)$_POST["course_id"];
    
    // Get file paths before deleting
    $file_query = $conn->prepare("SELECT thumbnail, syllabus FROM courses WHERE id = ?");
    $file_query->bind_param("i", $course_id);
    $file_query->execute();
    $result = $file_query->get_result();
    $course_files = $result->fetch_assoc();
    
    // Delete course from database
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    
    if ($stmt->execute()) {
        // Delete associated files
        if ($course_files['thumbnail'] && file_exists($course_files['thumbnail'])) {
            unlink($course_files['thumbnail']);
        }
        if ($course_files['syllabus'] && file_exists($course_files['syllabus'])) {
            unlink($course_files['syllabus']);
        }
        $success_message = "Course deleted successfully!";
    } else {
        $error_message = "Error deleting course: " . $stmt->error;
    }
    $stmt->close();
    $file_query->close();
}

// Handle Edit Course
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_course"])) {
    $course_id = (int)$_POST["course_id"];
    $title = $conn->real_escape_string(trim($_POST["title"]));
    $description = $conn->real_escape_string(trim($_POST["description"]));
    $price = (float)$_POST["price"];
    $created_by = (int)$_POST["created_by"];
    $is_active = isset($_POST["is_active"]) ? 1 : 0;
    
    // Handle file uploads
    $thumbnail_path = upload_file('thumbnail', 'uploads/thumbnails/');
    $syllabus_path = upload_file('syllabus', 'uploads/syllabi/');
    
    // Build update query based on whether files were uploaded
    if ($thumbnail_path && $syllabus_path) {
        // Delete old files
        $old_files = $conn->query("SELECT thumbnail, syllabus FROM courses WHERE id = $course_id")->fetch_assoc();
        if ($old_files['thumbnail'] && file_exists($old_files['thumbnail'])) unlink($old_files['thumbnail']);
        if ($old_files['syllabus'] && file_exists($old_files['syllabus'])) unlink($old_files['syllabus']);
        
        $stmt = $conn->prepare("UPDATE courses SET title = ?, description = ?, price = ?, thumbnail = ?, syllabus = ?, created_by = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssdssiiii", $title, $description, $price, $thumbnail_path, $syllabus_path, $created_by, $is_active, $course_id);
    } elseif ($thumbnail_path) {
        $old_thumb = $conn->query("SELECT thumbnail FROM courses WHERE id = $course_id")->fetch_assoc();
        if ($old_thumb['thumbnail'] && file_exists($old_thumb['thumbnail'])) unlink($old_thumb['thumbnail']);
        
        $stmt = $conn->prepare("UPDATE courses SET title = ?, description = ?, price = ?, thumbnail = ?, created_by = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssdsiiii", $title, $description, $price, $thumbnail_path, $created_by, $is_active, $course_id);
    } elseif ($syllabus_path) {
        $old_syl = $conn->query("SELECT syllabus FROM courses WHERE id = $course_id")->fetch_assoc();
        if ($old_syl['syllabus'] && file_exists($old_syl['syllabus'])) unlink($old_syl['syllabus']);
        
        $stmt = $conn->prepare("UPDATE courses SET title = ?, description = ?, price = ?, syllabus = ?, created_by = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssdsiiii", $title, $description, $price, $syllabus_path, $created_by, $is_active, $course_id);
    } else {
        $stmt = $conn->prepare("UPDATE courses SET title = ?, description = ?, price = ?, created_by = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssdiii", $title, $description, $price, $created_by, $is_active, $course_id);
    }
    
    if ($stmt->execute()) {
        $success_message = "Course updated successfully!";
    } else {
        $error_message = "Error updating course: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Add Course
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_course"])) {
    if (empty($_POST["title"]) || empty($_POST["description"]) || !isset($_POST["price"])) {
        $error_message = "Please fill in all required fields.";
    } else {
        $title = $conn->real_escape_string(trim($_POST["title"]));
        $description = $conn->real_escape_string(trim($_POST["description"]));
        $price = (float)$_POST["price"];
        $created_by = $_SESSION["user_id"];

        $thumbnail_path = upload_file('thumbnail', 'uploads/thumbnails/');
        $syllabus_path = upload_file('syllabus', 'uploads/syllabi/');
        
        $stmt = $conn->prepare("INSERT INTO courses (title, description, price, created_by, thumbnail, syllabus, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        
        if ($stmt) {
            $stmt->bind_param("ssdiss", $title, $description, $price, $created_by, $thumbnail_path, $syllabus_path);
            
            if ($stmt->execute()) {
                $success_message = "Course added successfully!";
                header("Location: courses.php?success=1");
                exit();
            } else {
                $error_message = "Error adding course: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error_message = "Error preparing statement: " . $conn->error;
        }
    }
}

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Course added successfully!";
}

// Fetch all instructors for dropdown
$instructors = $conn->query("SELECT id, name FROM users WHERE role = 'instructor' OR role = 'admin' ORDER BY name ASC");

// Fetch existing courses with instructor name
$courses_result = $conn->query("SELECT courses.*, users.name AS instructor_name FROM courses JOIN users ON courses.created_by = users.id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }
        .main-content {
            margin-left: 50px;
            padding: 20px;
        }
        .btn {
            padding: 10px 15px;
            background: #2575fc;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-right: 5px;
        }
        .btn:hover {
            background: #1a5ed6;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background: #e0a800;
        }
        .btn-small {
            padding: 5px 10px;
            font-size: 0.9em;
        }
        .form-container {
            display: none; /* Hidden by default */
            margin: 20px 0;
            padding: 20px;
            border: 1px solid #ddd;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-container.active {
            display: block;
            animation: fadeIn 0.4s ease;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
            color: #333;
        }
        input[type=text], input[type=number], textarea, input[type=file] {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        .thumbnail {
            max-width: 100px;
            height: auto;
            border-radius: 4px;
        }
        
        #searchInput { width: 50%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 6px; }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .file-info {
            font-size: 0.9em;
            color: #666;
            margin-top: 2px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 85vh;
            overflow-y: auto;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            margin-top: 10px;
        }
        .checkbox-label input[type=checkbox] {
            width: auto;
            margin-right: 8px;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: bold;
        }
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <?php include "navbarside.php"; ?>

    <div class="main-content">
        <h1>Manage Courses</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <button class="btn" onclick="toggleForm('addForm')">+ Add New Course</button>

        <div id="addForm" class="form-container">
            <h2>Add New Course</h2>
            <form method="POST" enctype="multipart/form-data">
                <label for="title">Course Title *</label>
                <input type="text" id="title" name="title" required maxlength="200">

                <label for="description">Description *</label>
                <textarea id="description" name="description" rows="5" required></textarea>

                <label for="price">Price ($) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0" value="0.00" required>
                
                <label for="thumbnail">Thumbnail Image</label>
                <input type="file" id="thumbnail" name="thumbnail" accept="image/*">
                <div class="file-info">Accepted formats: JPG, JPEG, PNG, GIF</div>
                
                <label for="syllabus">Syllabus (PDF)</label>
                <input type="file" id="syllabus" name="syllabus" accept=".pdf">
                <div class="file-info">Accepted format: PDF only</div>

                <br><br>
                <button type="submit" name="add_course" class="btn">Save Course</button>
                <button type="button" class="btn btn-danger" onclick="toggleForm('addForm')">Cancel</button>
            </form>
        </div>

        <input type="text" id="searchInput" placeholder="Search courses...">

        <h2>Existing Courses</h2>
        <?php if ($courses_result && $courses_result->num_rows > 0): ?>
        <table id="coursesTable">
            <thead>
                <tr>
                    <th>Thumbnail</th>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Price</th>
                    <th>Instructor</th>
                    <th>Syllabus</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $courses_result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php if (!empty($row['thumbnail']) && file_exists($row['thumbnail'])): ?>
                            <img src="<?= htmlspecialchars($row['thumbnail']) ?>" alt="Thumbnail" class="thumbnail">
                        <?php else: ?>
                            <span style="color: #999;">No Image</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= htmlspecialchars(substr($row['description'], 0, 100)) ?>...</td>
                    <td>$<?= number_format($row['price'], 2) ?></td>
                    <td><?= htmlspecialchars($row['instructor_name']) ?></td>
                    <td>
                        <?php if (!empty($row['syllabus']) && file_exists($row['syllabus'])): ?>
                            <a href="<?= htmlspecialchars($row['syllabus']) ?>" target="_blank" class="btn btn-small">View</a>
                        <?php else: ?>
                            <span style="color: #999;">No Syllabus</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status-badge <?= $row['is_active'] ? 'status-active' : 'status-inactive' ?>">
                            <?= $row['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <button class="btn btn-warning btn-small" onclick="editCourse(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>', '<?= addslashes($row['description']) ?>', <?= $row['price'] ?>, <?= $row['created_by'] ?>, <?= $row['is_active'] ?>)">Edit</button>
                        <button class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['title']) ?>')">Delete</button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>No courses found. Add your first course using the form above.</p>
        <?php endif; ?>
    </div>

    <!-- Edit Course Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editModal')">&times;</span>
            <h2>Edit Course</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="course_id" id="edit_course_id">
                
                <label for="edit_title">Course Title *</label>
                <input type="text" id="edit_title" name="title" required>

                <label for="edit_description">Description *</label>
                <textarea id="edit_description" name="description" rows="5" required></textarea>

                <label for="edit_price">Price ($) *</label>
                <input type="number" id="edit_price" name="price" step="0.01" min="0" required>
                
                <label for="edit_created_by">Instructor *</label>
                <select id="edit_created_by" name="created_by" required style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;">
                    <?php 
                    $instructors->data_seek(0);
                    while ($instructor = $instructors->fetch_assoc()): 
                    ?>
                        <option value="<?= $instructor['id'] ?>"><?= htmlspecialchars($instructor['name']) ?></option>
                    <?php endwhile; ?>
                </select>
                
                <label for="edit_thumbnail">Change Thumbnail (Optional)</label>
                <input type="file" id="edit_thumbnail" name="thumbnail" accept="image/*">
                <div class="file-info">Leave empty to keep current thumbnail</div>
                
                <label for="edit_syllabus">Change Syllabus (Optional)</label>
                <input type="file" id="edit_syllabus" name="syllabus" accept=".pdf">
                <div class="file-info">Leave empty to keep current syllabus</div>

                <div class="checkbox-label">
                    <input type="checkbox" name="is_active" id="edit_is_active" checked>
                    <label for="edit_is_active" style="margin: 0; font-weight: normal;">Active (Show on website)</label>
                </div>

                <br>
                <button type="submit" name="edit_course" class="btn">Update Course</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('editModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            <h2>Confirm Delete</h2>
            <p>Are you sure you want to delete the course <strong id="delete_course_name"></strong>?</p>
            <p style="color: #dc3545;">This action cannot be undone and will remove all associated data including enrollments.</p>
            <form method="POST">
                <input type="hidden" name="course_id" id="delete_course_id">
                <button type="submit" name="delete_course" class="btn btn-danger">Yes, Delete Course</button>
                <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function toggleForm(formId) {
            const form = document.getElementById(formId);
            form.classList.toggle("active");
        }

        function editCourse(id, title, description, price, createdBy, isActive) {
            document.getElementById('edit_course_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_created_by').value = createdBy;
            document.getElementById('edit_is_active').checked = isActive == 1;
            
            document.getElementById('editModal').style.display = 'block';
        }

        function confirmDelete(id, title) {
            document.getElementById('delete_course_id').value = id;
            document.getElementById('delete_course_name').textContent = title;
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
            let rows = document.querySelectorAll("#coursesTable tbody tr");
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>