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
    // Add new category
    if (isset($_POST['add_category'])) {
        $name = $conn->real_escape_string(trim($_POST['name']));
        $slug = $conn->real_escape_string(trim($_POST['slug']));
        $description = $conn->real_escape_string(trim($_POST['description']));
        $icon = $conn->real_escape_string(trim($_POST['icon']));
        $color = $conn->real_escape_string(trim($_POST['color']));
        $display_order = intval($_POST['display_order']);
        
        $check = $conn->query("SELECT id FROM categories WHERE name = '$name' OR slug = '$slug'");
        if ($check->num_rows > 0) {
            $error_message = "Category with this name or slug already exists!";
        } else {
            $sql = "INSERT INTO categories (name, slug, description, icon, color, display_order) 
                    VALUES ('$name', '$slug', '$description', '$icon', '$color', $display_order)";
            if ($conn->query($sql)) {
                $success_message = "Category added successfully!";
            } else {
                $error_message = "Error adding category: " . $conn->error;
            }
        }
    }
    
    // Update category
    if (isset($_POST['update_category'])) {
        $id = intval($_POST['category_id']);
        $name = $conn->real_escape_string(trim($_POST['name']));
        $slug = $conn->real_escape_string(trim($_POST['slug']));
        $description = $conn->real_escape_string(trim($_POST['description']));
        $icon = $conn->real_escape_string(trim($_POST['icon']));
        $color = $conn->real_escape_string(trim($_POST['color']));
        $display_order = intval($_POST['display_order']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $sql = "UPDATE categories SET 
                name = '$name', 
                slug = '$slug', 
                description = '$description', 
                icon = '$icon', 
                color = '$color', 
                display_order = $display_order,
                is_active = $is_active
                WHERE id = $id";
        
        if ($conn->query($sql)) {
            $success_message = "Category updated successfully!";
        } else {
            $error_message = "Error updating category: " . $conn->error;
        }
    }
    
    // Delete category
    if (isset($_POST['delete_category'])) {
        $id = intval($_POST['category_id']);
        
        // Check if category has courses
        $check = $conn->query("SELECT COUNT(*) as count FROM courses WHERE category_id = $id");
        $result = $check->fetch_assoc();
        
        if ($result['count'] > 0) {
            $error_message = "Cannot delete category with {$result['count']} associated course(s). Please reassign or delete the courses first.";
        } else {
            if ($conn->query("DELETE FROM categories WHERE id = $id")) {
                $success_message = "Category deleted successfully!";
            } else {
                $error_message = "Error deleting category: " . $conn->error;
            }
        }
    }
}

// Fetch all categories with course counts
$categories = $conn->query("
    SELECT 
        c.*,
        COUNT(co.id) as course_count
    FROM categories c
    LEFT JOIN courses co ON c.id = co.category_id
    GROUP BY c.id
    ORDER BY c.display_order ASC, c.name ASC
");

// Get category for editing if requested
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_result = $conn->query("SELECT * FROM categories WHERE id = $edit_id");
    if ($edit_result && $edit_result->num_rows > 0) {
        $edit_category = $edit_result->fetch_assoc();
    }
}

// Get statistics
$total_categories = $categories->num_rows;
$categories->data_seek(0);
$active_count = 0;
while($cat = $categories->fetch_assoc()) {
    if ($cat['is_active']) $active_count++;
}
$categories->data_seek(0);
$total_courses = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management - Admin</title>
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
        
        .category-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .category-table thead {
            background: #2563eb;
            color: white;
        }
        
        .category-table th,
        .category-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .category-table th {
            font-weight: 600;
            font-size: 14px;
        }
        
        .category-table tbody tr:hover {
            background: #f9fafb;
        }
        
        .category-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            color: white;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .color-input-wrapper {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .color-input-wrapper input[type="color"] {
            width: 60px;
            height: 45px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        
        .color-input-wrapper input[type="text"] {
            flex: 1;
        }
        
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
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
            <h1>📂 Category Management</h1>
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
                <h2><?= $total_categories ?></h2>
                <p>Total Categories</p>
            </div>
            <div class="stat-card green">
                <h2><?= $active_count ?></h2>
                <p>Active Categories</p>
            </div>
            <div class="stat-card orange">
                <h2><?= $total_courses ?></h2>
                <p>Total Courses</p>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="content-card">
            <div class="toolbar">
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add New Category
                </button>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search categories..." onkeyup="searchCategories()">
                </div>
            </div>
            
            <h2 style="margin-bottom: 20px; color: #1f2937; font-size: 1.3rem;">Category Library</h2>
            
            <table class="category-table" id="categoryTable">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Order</th>
                        <th>Courses</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($category = $categories->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="category-badge" style="background: <?= htmlspecialchars($category['color']) ?>;">
                                <i class="<?= htmlspecialchars($category['icon']) ?>"></i>
                                <?= htmlspecialchars($category['name']) ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($category['slug']) ?></td>
                        <td><strong><?= $category['display_order'] ?></strong></td>
                        <td><?= $category['course_count'] ?></td>
                        <td>
                            <span class="status-badge <?= $category['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $category['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= date('M d, Y', strtotime($category['created_at'])) ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-warning btn-sm" onclick='openEditModal(<?= json_encode($category) ?>)'>
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <?php if ($category['course_count'] == 0): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                    <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                                    <button type="submit" name="delete_category" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Category</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form method="POST" id="categoryForm">
                <input type="hidden" name="category_id" id="category_id">
                
                <div class="form-group">
                    <label for="name">Category Name *</label>
                    <input type="text" id="name" name="name" required placeholder="e.g., Web Development">
                </div>
                
                <div class="form-group">
                    <label for="slug">Slug *</label>
                    <input type="text" id="slug" name="slug" required placeholder="e.g., web-development">
                    <small>URL-friendly version (lowercase, hyphens only)</small>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Brief description of this category"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="icon">Icon Class</label>
                        <input type="text" id="icon" name="icon" value="fas fa-book" placeholder="fas fa-book">
                        <small><a href="https://fontawesome.com/icons" target="_blank">Browse icons</a></small>
                    </div>
                    
                    <div class="form-group">
                        <label for="display_order">Display Order</label>
                        <input type="number" id="display_order" name="display_order" min="0" value="0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="color">Color</label>
                    <div class="color-input-wrapper">
                        <input type="color" id="color_picker" value="#2563eb" 
                               onchange="document.getElementById('color').value = this.value">
                        <input type="text" id="color" name="color" value="#2563eb" placeholder="#2563eb"
                               onchange="document.getElementById('color_picker').value = this.value">
                    </div>
                </div>
                
                <div class="form-group" id="activeCheckboxGroup" style="display: none;">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="is_active" name="is_active">
                        <label for="is_active" style="margin: 0;">Active</label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_category" id="submitBtn" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> <span id="submitText">Add Category</span>
                    </button>
                    <button type="button" class="btn btn-danger" onclick="closeModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Auto-generate slug from name
        document.getElementById('name').addEventListener('input', function() {
            const slug = this.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
            document.getElementById('slug').value = slug;
        });
        
        // Open Add Modal
        function openAddModal() {
            document.getElementById('categoryModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Add New Category';
            document.getElementById('categoryForm').reset();
            document.getElementById('category_id').value = '';
            document.getElementById('submitBtn').name = 'add_category';
            document.getElementById('submitText').textContent = 'Add Category';
            document.getElementById('activeCheckboxGroup').style.display = 'none';
            document.getElementById('color_picker').value = '#2563eb';
            document.getElementById('color').value = '#2563eb';
        }
        
        // Open Edit Modal
        function openEditModal(category) {
            document.getElementById('categoryModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Edit Category';
            document.getElementById('category_id').value = category.id;
            document.getElementById('name').value = category.name;
            document.getElementById('slug').value = category.slug;
            document.getElementById('description').value = category.description || '';
            document.getElementById('icon').value = category.icon;
            document.getElementById('color').value = category.color;
            document.getElementById('color_picker').value = category.color;
            document.getElementById('display_order').value = category.display_order;
            document.getElementById('is_active').checked = category.is_active == 1;
            document.getElementById('submitBtn').name = 'update_category';
            document.getElementById('submitText').textContent = 'Update Category';
            document.getElementById('activeCheckboxGroup').style.display = 'block';
        }
        
        // Close Modal
        function closeModal() {
            document.getElementById('categoryModal').classList.remove('active');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('categoryModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Search categories
        function searchCategories() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('categoryTable');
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
