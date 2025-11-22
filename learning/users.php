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

// Handle Delete User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_user"])) {
    $user_id = (int)$_POST["user_id"];
    
    // Don't allow deleting the current admin user
    if ($user_id == $_SESSION["user_id"]) {
        $error_message = "You cannot delete your own account.";
    } else {
        // Delete user (foreign key constraints will handle related data)
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $success_message = "User deleted successfully.";
        } else {
            $error_message = "Error deleting user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Edit User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_user"])) {
    $user_id = (int)$_POST["user_id"];
    $name = $conn->real_escape_string(trim($_POST["name"]));
    $email = $conn->real_escape_string(trim($_POST["email"]));
    $role = $conn->real_escape_string($_POST["role"]);
    $expiry_date = empty($_POST["expiry_date"]) ? NULL : $_POST["expiry_date"];
    
    // Check if email is already taken by another user
    $email_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $email_check->bind_param("si", $email, $user_id);
    $email_check->execute();
    $email_result = $email_check->get_result();
    
    if ($email_result->num_rows > 0) {
        $error_message = "Email address is already taken by another user.";
    } else {
        // Update password only if provided
        if (!empty($_POST["password"])) {
            $password = password_hash($_POST["password"], PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password_hash = ?, role = ?, expiry_date = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssssi", $name, $email, $password, $role, $expiry_date, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, expiry_date = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("ssssi", $name, $email, $role, $expiry_date, $user_id);
        }
        
        if ($stmt->execute()) {
            // Update enrollments - First, delete existing enrollments
            $delete_stmt = $conn->prepare("DELETE FROM enrollments WHERE user_id = ?");
            $delete_stmt->bind_param("i", $user_id);
            $delete_stmt->execute();
            $delete_stmt->close();
            
            // Delete existing user_courses relationships
            $delete_uc_stmt = $conn->prepare("DELETE FROM user_courses WHERE user_id = ?");
            $delete_uc_stmt->bind_param("i", $user_id);
            $delete_uc_stmt->execute();
            $delete_uc_stmt->close();
            
            // Then, add new enrollments
            if (isset($_POST["courses"]) && is_array($_POST["courses"])) {
                $enroll_stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
                $uc_stmt = $conn->prepare("INSERT INTO user_courses (user_id, course_id) VALUES (?, ?)");
                
                foreach ($_POST["courses"] as $courseId) {
                    $courseId = (int)$courseId;
                    if ($courseId > 0) {
                        // Insert into enrollments
                        $enroll_stmt->bind_param("ii", $user_id, $courseId);
                        $enroll_stmt->execute();
                        
                        // Insert into user_courses
                        $uc_stmt->bind_param("ii", $user_id, $courseId);
                        $uc_stmt->execute();
                    }
                }
                $enroll_stmt->close();
                $uc_stmt->close();
            }
            
            $success_message = "User updated successfully.";
        } else {
            $error_message = "Error updating user: " . $stmt->error;
        }
        $stmt->close();
    }
    $email_check->close();
}

// Handle Add User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_user"])) {
    $name = $conn->real_escape_string(trim($_POST["name"]));
    $email = $conn->real_escape_string(trim($_POST["email"]));
    $password = password_hash($_POST["password"], PASSWORD_BCRYPT);
    $role = "student"; // Always student for new users from this form
    $expiry_date = !empty($_POST["expiry_date"]) ? $_POST["expiry_date"] : NULL;
    
    // Check if email already exists
    $email_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $email_check->bind_param("s", $email);
    $email_check->execute();
    $email_result = $email_check->get_result();
    
    if ($email_result->num_rows > 0) {
        $error_message = "Email address already exists. Please use a different email.";
    } else {
        // Fixed SQL query - removed user_id from bind_param
        $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role, expiry_date, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssss", $name, $email, $password, $role, $expiry_date);
        
        if ($stmt->execute()) {
            $newUserId = $stmt->insert_id;
            
            // Insert courses into the 'enrollments' and 'user_courses' tables
            if (isset($_POST["courses"]) && is_array($_POST["courses"]) && $newUserId) {
                $stmt_enroll = $conn->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
                $stmt_uc = $conn->prepare("INSERT INTO user_courses (user_id, course_id) VALUES (?, ?)");
                
                foreach ($_POST["courses"] as $courseId) {
                    $courseId = (int)$courseId;
                    if ($courseId > 0) {
                        // Insert enrollment
                        $stmt_enroll->bind_param("ii", $newUserId, $courseId);
                        $stmt_enroll->execute();
                        
                        // Insert user_courses relationship
                        $stmt_uc->bind_param("ii", $newUserId, $courseId);
                        $stmt_uc->execute();
                    }
                }
                $stmt_enroll->close();
                $stmt_uc->close();
            }
            $success_message = "User added successfully.";
        } else {
            $error_message = "Error adding user: " . $stmt->error;
        }
        $stmt->close();
    }
    $email_check->close();
}

// Check for success message from URL
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Operation completed successfully.";
}

// Fetch users with their enrolled courses
$users_query = $conn->query("
    SELECT u.id, u.name, u.email, u.role, u.created_at, u.expiry_date,
           GROUP_CONCAT(DISTINCT c.title ORDER BY c.title SEPARATOR ', ') as enrolled_courses,
           GROUP_CONCAT(DISTINCT c.id ORDER BY c.id) as course_ids
    FROM users u
    LEFT JOIN enrollments e ON u.id = e.user_id
    LEFT JOIN courses c ON e.course_id = c.id
    GROUP BY u.id, u.name, u.email, u.role, u.created_at, u.expiry_date
    ORDER BY u.created_at DESC
");

// Fetch courses to display in forms
$courses_query = $conn->query("SELECT id, title FROM courses ORDER BY title ASC");
$courses = [];
if ($courses_query) {
    while ($course = $courses_query->fetch_assoc()) {
        $courses[] = $course;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f5f5f5; }
    .main-content { margin-left: 50px; padding: 20px; }
    .btn { padding: 10px 15px; background: #2575fc; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 5px; }
    .btn:hover { background: #1a5ed6; }
    .btn-danger { background: #dc3545; }
    .btn-danger:hover { background: #c82333; }
    .btn-warning { background: #ffc107; color: #212529; }
    .btn-warning:hover { background: #e0a800; }
    .btn-small { padding: 5px 10px; font-size: 0.9em; }
    
    .form-container { display: none; margin: 20px 0; padding: 20px; border: 1px solid #ddd; background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .form-container.active { display: block; animation: fadeIn 0.4s ease; }
    
    label { display: block; margin-top: 10px; font-weight: bold; color: #333; }
    input[type=text], input[type=email], input[type=password], input[type=date], select { 
        width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; 
    }
    
    .course-checkbox-group { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 10px; max-height: 150px; overflow-y: auto; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
    .course-checkbox-item { display: flex; align-items: center; min-width: 200px; }
    .course-checkbox-item input[type=checkbox] { width: auto; margin-right: 8px; }
    .course-checkbox-item label { margin-top: 0; font-weight: normal; }
    
    #searchInput { width: 50%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 6px; }
    
    table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #f8f9fa; font-weight: bold; }
    tr:nth-child(even) { background-color: #f9f9f9; }
    tr:hover { background-color: #f5f5f5; }
    
    .success-message { background-color: #d4edda; color: #155724; padding: 10px; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px; }
    .error-message { background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 20px; }
    
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
    .modal-content { background-color: #fefefe; margin: 10% auto; padding: 20px; border-radius: 8px; width: 90%; max-width: 600px; max-height: 80vh; overflow-y: auto; }
    .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
    .close:hover { color: black; }
    
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
  </style>
</head>
<body>
  <?php 
  // Include navbar if it exists
  if (file_exists("navbarside.php")) {
      include "navbarside.php";
  }
  ?>
  
  <div class="main-content">
    <h1>Manage Users</h1>

    <?php if (!empty($success_message)): ?>
        <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <button class="btn" onclick="toggleForm('addForm')">+ Add New Student</button>

    <div id="addForm" class="form-container">
      <h2>Add New Student</h2>
      <form method="POST">
        <label>Full Name *</label>
        <input type="text" name="name" required>

        <label>Email *</label>
        <input type="email" name="email" required>

        <label>Password *</label>
        <input type="password" name="password" required minlength="6">

        <label>Login Expiry Date (Optional)</label>
        <input type="date" name="expiry_date">

        <label>Select Courses (Optional)</label>
        <div class="course-checkbox-group">
          <?php if (!empty($courses)): ?>
            <?php foreach ($courses as $course): ?>
              <div class="course-checkbox-item">
                <input type="checkbox" id="add_course_<?= $course['id'] ?>" name="courses[]" value="<?= $course['id'] ?>">
                <label for="add_course_<?= $course['id'] ?>"><?= htmlspecialchars($course['title']) ?></label>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p>No courses available yet.</p>
          <?php endif; ?>
        </div>
        <br>
        <button type="submit" name="add_user" class="btn">Save Student</button>
        <button type="button" class="btn btn-danger" onclick="toggleForm('addForm')">Cancel</button>
      </form>
    </div>

    <input type="text" id="searchInput" placeholder="Search users...">

    <h2>Existing Users</h2>
    <table id="usersTable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Enrolled Courses</th>
          <th>Joined</th>
          <th>Expiry Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($users_query && $users_query->num_rows > 0): ?>
          <?php while ($row = $users_query->fetch_assoc()): ?>
            <tr>
              <td><?= $row["id"] ?></td>
              <td><?= htmlspecialchars($row["name"]) ?></td>
              <td><?= htmlspecialchars($row["email"]) ?></td>
              <td><?= ucfirst($row["role"]) ?></td>
              <td><?= $row["enrolled_courses"] ? htmlspecialchars($row["enrolled_courses"]) : "None" ?></td>
              <td><?= date('M j, Y', strtotime($row["created_at"])) ?></td>
              <td><?= $row["expiry_date"] ? date('M j, Y', strtotime($row["expiry_date"])) : "N/A" ?></td>
              <td>
                <button class="btn btn-warning btn-small" onclick="editUser(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', '<?= addslashes($row['email']) ?>', '<?= $row['role'] ?>', '<?= $row['expiry_date'] ?>', '<?= $row['course_ids'] ?>')">Edit</button>
                <?php if ($row["id"] != $_SESSION["user_id"]): ?>
                  <button class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>')">Delete</button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" style="text-align: center;">No users found</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Edit User Modal -->
  <div id="editModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('editModal')">&times;</span>
      <h2>Edit User</h2>
      <form method="POST" id="editForm">
        <input type="hidden" name="user_id" id="edit_user_id">
        
        <label>Full Name *</label>
        <input type="text" name="name" id="edit_name" required>

        <label>Email *</label>
        <input type="email" name="email" id="edit_email" required>

        <label>Password (leave blank to keep current)</label>
        <input type="password" name="password" id="edit_password" minlength="6">

        <label>Role</label>
        <select name="role" id="edit_role">
          <option value="student">Student</option>
          <option value="instructor">Instructor</option>
          <option value="admin">Admin</option>
        </select>

        <label>Login Expiry Date</label>
        <input type="date" name="expiry_date" id="edit_expiry_date">

        <label>Select Courses</label>
        <div class="course-checkbox-group" id="edit_courses_container">
          <?php if (!empty($courses)): ?>
            <?php foreach ($courses as $course): ?>
              <div class="course-checkbox-item">
                <input type="checkbox" id="edit_course_<?= $course['id'] ?>" name="courses[]" value="<?= $course['id'] ?>">
                <label for="edit_course_<?= $course['id'] ?>"><?= htmlspecialchars($course['title']) ?></label>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p>No courses available.</p>
          <?php endif; ?>
        </div>
        <br>
        <button type="submit" name="edit_user" class="btn">Update User</button>
        <button type="button" class="btn btn-danger" onclick="closeModal('editModal')">Cancel</button>
      </form>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('deleteModal')">&times;</span>
      <h2>Confirm Delete</h2>
      <p>Are you sure you want to delete user <strong id="delete_user_name"></strong>?</p>
      <p style="color: #dc3545;">This action cannot be undone and will remove all associated data.</p>
      <form method="POST" id="deleteForm">
        <input type="hidden" name="user_id" id="delete_user_id">
        <button type="submit" name="delete_user" class="btn btn-danger">Yes, Delete User</button>
        <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
      </form>
    </div>
  </div>

<script>
  function toggleForm(formId) {
    const form = document.getElementById(formId);
    form.classList.toggle("active");
  }

  function editUser(id, name, email, role, expiryDate, courseIds) {
    document.getElementById('edit_user_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_role').value = role;
    document.getElementById('edit_expiry_date').value = expiryDate || '';
    
    // Clear all checkboxes first
    const checkboxes = document.querySelectorAll('#edit_courses_container input[type="checkbox"]');
    checkboxes.forEach(cb => cb.checked = false);
    
    // Check the appropriate courses
    if (courseIds) {
      const enrolledCourses = courseIds.split(',');
      enrolledCourses.forEach(courseId => {
        const checkbox = document.getElementById('edit_course_' + courseId.trim());
        if (checkbox) checkbox.checked = true;
      });
    }
    
    document.getElementById('editModal').style.display = 'block';
  }

  function confirmDelete(id, name) {
    document.getElementById('delete_user_id').value = id;
    document.getElementById('delete_user_name').textContent = name;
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
    let rows = document.querySelectorAll("#usersTable tbody tr");
    rows.forEach(row => {
      let text = row.innerText.toLowerCase();
      row.style.display = text.includes(filter) ? "" : "none";
    });
  });

  // Form validation
  document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
      form.addEventListener('submit', function(e) {
        const passwordFields = form.querySelectorAll('input[type="password"]');
        passwordFields.forEach(field => {
          if (field.value && field.value.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long');
            return false;
          }
        });
      });
    });
  });
</script>
</body>
</html>
<?php $conn->close(); ?>