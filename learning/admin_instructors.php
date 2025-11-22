<?php
session_start();
require "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add new instructor
    if (isset($_POST['add_instructor'])) {
        $name = $conn->real_escape_string(trim($_POST['name']));
        $email = $conn->real_escape_string(trim($_POST['email']));
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $bio = $conn->real_escape_string(trim($_POST['bio']));
        $expertise = $conn->real_escape_string(trim($_POST['expertise']));
        
        // Check if email already exists
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $error_message = "Email already exists!";
        } else {
            $sql = "INSERT INTO users (name, email, password_hash, role, bio, expertise) 
                    VALUES ('$name', '$email', '$password', 'instructor', '$bio', '$expertise')";
            if ($conn->query($sql)) {
                $success_message = "Instructor added successfully!";
            } else {
                $error_message = "Error adding instructor: " . $conn->error;
            }
        }
    }
    
    // Update instructor
    if (isset($_POST['update_instructor'])) {
        $id = intval($_POST['instructor_id']);
        $name = $conn->real_escape_string(trim($_POST['name']));
        $email = $conn->real_escape_string(trim($_POST['email']));
        $bio = $conn->real_escape_string(trim($_POST['bio']));
        $expertise = $conn->real_escape_string(trim($_POST['expertise']));
        
        // Check if email exists for other users
        $check = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != $id");
        if ($check->num_rows > 0) {
            $error_message = "Email already exists!";
        } else {
            $sql = "UPDATE users SET 
                    name = '$name', 
                    email = '$email', 
                    bio = '$bio', 
                    expertise = '$expertise'
                    WHERE id = $id";
            
            if ($conn->query($sql)) {
                $success_message = "Instructor updated successfully!";
            } else {
                $error_message = "Error updating instructor: " . $conn->error;
            }
        }
    }
    
    // Reset password
    if (isset($_POST['reset_password'])) {
        $id = intval($_POST['instructor_id']);
        $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        
        if ($conn->query("UPDATE users SET password = '$new_password' WHERE id = $id")) {
            $success_message = "Password reset successfully!";
        } else {
            $error_message = "Error resetting password: " . $conn->error;
        }
    }
    
    // Delete instructor
    if (isset($_POST['delete_instructor'])) {
        $id = intval($_POST['instructor_id']);
        
        // Check if instructor has courses
        $check = $conn->query("SELECT COUNT(*) as count FROM courses WHERE created_by = $id");
        $result = $check->fetch_assoc();
        
        if ($result['count'] > 0) {
            $error_message = "Cannot delete instructor with assigned courses! Reassign courses first.";
        } else {
            if ($conn->query("DELETE FROM users WHERE id = $id AND role = 'instructor'")) {
                $success_message = "Instructor deleted successfully!";
            } else {
                $error_message = "Error deleting instructor: " . $conn->error;
            }
        }
    }
}

// Fetch all instructors
$instructors = $conn->query("
    SELECT u.*, COUNT(c.id) as course_count 
    FROM users u 
    LEFT JOIN courses c ON u.id = c.created_by 
    WHERE u.role = 'instructor' 
    GROUP BY u.id 
    ORDER BY u.name ASC
");

// Get statistics
$total_instructors = $instructors->num_rows;
$instructors->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructors - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
            color: #2c3e50;
        }
        
        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 25px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .page-header h1 {
            font-size: 1.8rem;
            color: #2c3e50;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .stat-card.purple {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stat-card.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        
        .stat-card.orange {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        
        .stat-card h2 {
            font-size: 2.5rem;
            margin-bottom: 8px;
        }
        
        .stat-card p {
            font-size: 0.95rem;
            opacity: 0.95;
        }
        
        .content-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #2563eb;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        
        .btn-info {
            background: #06b6d4;
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .search-box {
            flex: 1;
            max-width: 400px;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #2563eb;
        }
        
        .instructors-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .instructors-table thead {
            background: #2563eb;
            color: white;
        }
        
        .instructors-table th,
        .instructors-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .instructors-table th {
            font-weight: 600;
            font-size: 14px;
        }
        
        .instructors-table tbody tr:hover {
            background: #f9fafb;
        }
        
        .instructor-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .instructor-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s;
        }
        
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .modal-header h2 {
            color: #2563eb;
            font-size: 1.5rem;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #6b7280;
        }
        
        .close-modal:hover {
            color: #ef4444;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: #374151;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2563eb;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #6b7280;
            font-size: 12px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <?php include "navbarside.php"; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>👨‍🏫 Instructors Management</h1>
        </div>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $success_message ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card purple">
                <h2><?= $total_instructors ?></h2>
                <p>Total Instructors</p>
            </div>
            <div class="stat-card green">
                <h2><?php 
                    $instructors->data_seek(0);
                    $total_courses = 0;
                    while($i = $instructors->fetch_assoc()) {
                        $total_courses += $i['course_count'];
                    }
                    echo $total_courses;
                ?></h2>
                <p>Total Courses</p>
            </div>
            <div class="stat-card orange">
                <h2><?php 
                    $instructors->data_seek(0);
                    echo $total_instructors > 0 ? round($total_courses / $total_instructors, 1) : 0;
                ?></h2>
                <p>Avg Courses/Instructor</p>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="content-card">
            <div class="toolbar">
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add New Instructor
                </button>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search instructors..." onkeyup="searchInstructors()">
                </div>
            </div>
            
            <h2 style="margin-bottom: 20px; color: #1f2937; font-size: 1.3rem;">Instructors List</h2>
            
            <table class="instructors-table" id="instructorsTable">
                <thead>
                    <tr>
                        <th>Instructor</th>
                        <th>Email</th>
                        <th>Expertise</th>
                        <th>Courses</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $instructors->data_seek(0);
                    while($instructor = $instructors->fetch_assoc()): 
                    ?>
                    <tr>
                        <td>
                            <div class="instructor-info">
                                <div class="instructor-avatar">
                                    <?= strtoupper(substr($instructor['name'], 0, 2)) ?>
                                </div>
                                <div>
                                    <strong><?= htmlspecialchars($instructor['name']) ?></strong>
                                    <?php if ($instructor['bio']): ?>
                                        <br><small style="color: #6b7280;"><?= htmlspecialchars(substr($instructor['bio'], 0, 50)) ?>...</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($instructor['email']) ?></td>
                        <td><?= htmlspecialchars($instructor['expertise'] ?: 'N/A') ?></td>
                        <td><strong><?= $instructor['course_count'] ?></strong> courses</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-warning btn-sm" onclick='openEditModal(<?= json_encode($instructor) ?>)'>
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-info btn-sm" onclick='openPasswordModal(<?= $instructor["id"] ?>, "<?= addslashes($instructor["name"]) ?>")'>
                                    <i class="fas fa-key"></i> Reset Password
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure? This instructor has <?= $instructor['course_count'] ?> course(s).');">
                                    <input type="hidden" name="instructor_id" value="<?= $instructor['id'] ?>">
                                    <button type="submit" name="delete_instructor" class="btn btn-danger btn-sm" <?= $instructor['course_count'] > 0 ? 'disabled title="Cannot delete instructor with courses"' : '' ?>>
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Instructor Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Instructor</h2>
                <button class="close-modal" onclick="closeModal('addModal')">&times;</button>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required minlength="6">
                    <small>Minimum 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label for="expertise">Expertise</label>
                    <input type="text" id="expertise" name="expertise" placeholder="e.g., Web Development, Data Science">
                </div>
                
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" placeholder="Short bio about the instructor"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_instructor" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Add Instructor
                    </button>
                    <button type="button" class="btn btn-danger" onclick="closeModal('addModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Instructor Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Instructor</h2>
                <button class="close-modal" onclick="closeModal('editModal')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="instructor_id" id="edit_id">
                
                <div class="form-group">
                    <label for="edit_name">Full Name *</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Email *</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_expertise">Expertise</label>
                    <input type="text" id="edit_expertise" name="expertise">
                </div>
                
                <div class="form-group">
                    <label for="edit_bio">Bio</label>
                    <textarea id="edit_bio" name="bio"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_instructor" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Update Instructor
                    </button>
                    <button type="button" class="btn btn-danger" onclick="closeModal('editModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Reset Password</h2>
                <button class="close-modal" onclick="closeModal('passwordModal')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="instructor_id" id="password_id">
                
                <p style="margin-bottom: 20px;">Reset password for <strong id="password_name"></strong></p>
                
                <div class="form-group">
                    <label for="new_password">New Password *</label>
                    <input type="password" id="new_password" name="new_password" required minlength="6">
                    <small>Minimum 6 characters</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="reset_password" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                    <button type="button" class="btn btn-danger" onclick="closeModal('passwordModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }
        
        function openEditModal(instructor) {
            document.getElementById('editModal').classList.add('active');
            document.getElementById('edit_id').value = instructor.id;
            document.getElementById('edit_name').value = instructor.name;
            document.getElementById('edit_email').value = instructor.email;
            document.getElementById('edit_expertise').value = instructor.expertise || '';
            document.getElementById('edit_bio').value = instructor.bio || '';
        }
        
        function openPasswordModal(id, name) {
            document.getElementById('passwordModal').classList.add('active');
            document.getElementById('password_id').value = id;
            document.getElementById('password_name').textContent = name;
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        window.onclick = function(event) {
            const modals = ['addModal', 'editModal', 'passwordModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    closeModal(modalId);
                }
            });
        }
        
        function searchInstructors() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('instructorsTable');
            const rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
