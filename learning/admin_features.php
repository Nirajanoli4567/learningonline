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
    // Add new feature
    if (isset($_POST['add_feature'])) {
        $title = $conn->real_escape_string(trim($_POST['title']));
        $description = $conn->real_escape_string(trim($_POST['description']));
        $icon = $conn->real_escape_string(trim($_POST['icon']));
        $display_order = intval($_POST['display_order']);
        
        $sql = "INSERT INTO homepage_features (title, description, icon, display_order) 
                VALUES ('$title', '$description', '$icon', $display_order)";
        if ($conn->query($sql)) {
            $success_message = "Feature added successfully!";
        } else {
            $error_message = "Error adding feature: " . $conn->error;
        }
    }
    
    // Update feature
    if (isset($_POST['update_feature'])) {
        $id = intval($_POST['feature_id']);
        $title = $conn->real_escape_string(trim($_POST['title']));
        $description = $conn->real_escape_string(trim($_POST['description']));
        $icon = $conn->real_escape_string(trim($_POST['icon']));
        $display_order = intval($_POST['display_order']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $sql = "UPDATE homepage_features SET 
                title = '$title', 
                description = '$description', 
                icon = '$icon', 
                display_order = $display_order,
                is_active = $is_active
                WHERE id = $id";
        
        if ($conn->query($sql)) {
            $success_message = "Feature updated successfully!";
        } else {
            $error_message = "Error updating feature: " . $conn->error;
        }
    }
    
    // Delete feature
    if (isset($_POST['delete_feature'])) {
        $id = intval($_POST['feature_id']);
        if ($conn->query("DELETE FROM homepage_features WHERE id = $id")) {
            $success_message = "Feature deleted successfully!";
        } else {
            $error_message = "Error deleting feature: " . $conn->error;
        }
    }
}

// Fetch all features
$features = $conn->query("
    SELECT * FROM homepage_features 
    ORDER BY display_order ASC, id ASC
");

// Get statistics
$total_features = $features->num_rows;
$features->data_seek(0);
$active_count = 0;
while($feat = $features->fetch_assoc()) {
    if ($feat['is_active']) $active_count++;
}
$features->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage Features - Admin</title>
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
            grid-template-columns: repeat(2, 1fr);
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
        
        .features-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .features-table thead {
            background: #2563eb;
            color: white;
        }
        
        .features-table th,
        .features-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .features-table th {
            font-weight: 600;
            font-size: 14px;
        }
        
        .features-table tbody tr:hover {
            background: #f9fafb;
        }
        
        .feature-preview {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .feature-icon-preview {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }
        
        .feature-info h4 {
            margin-bottom: 4px;
            color: #1f2937;
        }
        
        .feature-info p {
            font-size: 13px;
            color: #6b7280;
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
            min-height: 100px;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #6b7280;
            font-size: 12px;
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
            <h1>✨ Homepage Features</h1>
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
                <h2><?= $total_features ?></h2>
                <p>Total Features</p>
            </div>
            <div class="stat-card green">
                <h2><?= $active_count ?></h2>
                <p>Active Features</p>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="content-card">
            <div class="toolbar">
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add New Feature
                </button>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search features..." onkeyup="searchFeatures()">
                </div>
            </div>
            
            <h2 style="margin-bottom: 20px; color: #1f2937; font-size: 1.3rem;">Features Library</h2>
            
            <table class="features-table" id="featuresTable">
                <thead>
                    <tr>
                        <th>Feature</th>
                        <th>Icon</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($feature = $features->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="feature-preview">
                                <div class="feature-icon-preview">
                                    <i class="<?= htmlspecialchars($feature['icon']) ?>"></i>
                                </div>
                                <div class="feature-info">
                                    <h4><?= htmlspecialchars($feature['title']) ?></h4>
                                    <p><?= htmlspecialchars($feature['description']) ?></p>
                                </div>
                            </div>
                        </td>
                        <td><code><?= htmlspecialchars($feature['icon']) ?></code></td>
                        <td><strong><?= $feature['display_order'] ?></strong></td>
                        <td>
                            <span class="status-badge <?= $feature['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $feature['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-warning btn-sm" onclick='openEditModal(<?= json_encode($feature) ?>)'>
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this feature?');">
                                    <input type="hidden" name="feature_id" value="<?= $feature['id'] ?>">
                                    <button type="submit" name="delete_feature" class="btn btn-danger btn-sm">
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
    
    <!-- Add/Edit Modal -->
    <div id="featureModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Feature</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form method="POST" id="featureForm">
                <input type="hidden" name="feature_id" id="feature_id">
                
                <div class="form-group">
                    <label for="title">Feature Title *</label>
                    <input type="text" id="title" name="title" required placeholder="e.g., Expert Instructors">
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" required placeholder="Brief description of this feature"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="icon">Icon Class *</label>
                    <input type="text" id="icon" name="icon" required value="fas fa-star" placeholder="fas fa-star">
                    <small><a href="https://fontawesome.com/icons" target="_blank">Browse FontAwesome icons</a></small>
                </div>
                
                <div class="form-group">
                    <label for="display_order">Display Order</label>
                    <input type="number" id="display_order" name="display_order" min="0" value="0">
                    <small>Lower numbers appear first</small>
                </div>
                
                <div class="form-group" id="activeCheckboxGroup" style="display: none;">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="is_active" name="is_active">
                        <label for="is_active" style="margin: 0;">Active (Show on homepage)</label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_feature" id="submitBtn" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> <span id="submitText">Add Feature</span>
                    </button>
                    <button type="button" class="btn btn-danger" onclick="closeModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Open Add Modal
        function openAddModal() {
            document.getElementById('featureModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Add New Feature';
            document.getElementById('featureForm').reset();
            document.getElementById('feature_id').value = '';
            document.getElementById('submitBtn').name = 'add_feature';
            document.getElementById('submitText').textContent = 'Add Feature';
            document.getElementById('activeCheckboxGroup').style.display = 'none';
        }
        
        // Open Edit Modal
        function openEditModal(feature) {
            document.getElementById('featureModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Edit Feature';
            document.getElementById('feature_id').value = feature.id;
            document.getElementById('title').value = feature.title;
            document.getElementById('description').value = feature.description;
            document.getElementById('icon').value = feature.icon;
            document.getElementById('display_order').value = feature.display_order;
            document.getElementById('is_active').checked = feature.is_active == 1;
            document.getElementById('submitBtn').name = 'update_feature';
            document.getElementById('submitText').textContent = 'Update Feature';
            document.getElementById('activeCheckboxGroup').style.display = 'block';
        }
        
        // Close Modal
        function closeModal() {
            document.getElementById('featureModal').classList.remove('active');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('featureModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Search features
        function searchFeatures() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('featuresTable');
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
