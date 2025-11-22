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
    // Add new inclusion
    if (isset($_POST['add_inclusion'])) {
        $title = $conn->real_escape_string(trim($_POST['title']));
        $icon = $conn->real_escape_string(trim($_POST['icon']));
        $display_order = intval($_POST['display_order']);
        
        $sql = "INSERT INTO course_inclusions (title, icon, display_order) 
                VALUES ('$title', '$icon', $display_order)";
        if ($conn->query($sql)) {
            $success_message = "Course inclusion added successfully!";
        } else {
            $error_message = "Error adding inclusion: " . $conn->error;
        }
    }
    
    // Update inclusion
    if (isset($_POST['update_inclusion'])) {
        $id = intval($_POST['inclusion_id']);
        $title = $conn->real_escape_string(trim($_POST['title']));
        $icon = $conn->real_escape_string(trim($_POST['icon']));
        $display_order = intval($_POST['display_order']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $sql = "UPDATE course_inclusions SET 
                title = '$title', 
                icon = '$icon', 
                display_order = $display_order,
                is_active = $is_active
                WHERE id = $id";
        
        if ($conn->query($sql)) {
            $success_message = "Course inclusion updated successfully!";
        } else {
            $error_message = "Error updating inclusion: " . $conn->error;
        }
    }
    
    // Delete inclusion
    if (isset($_POST['delete_inclusion'])) {
        $id = intval($_POST['inclusion_id']);
        if ($conn->query("DELETE FROM course_inclusions WHERE id = $id")) {
            $success_message = "Course inclusion deleted successfully!";
        } else {
            $error_message = "Error deleting inclusion: " . $conn->error;
        }
    }
}

// Fetch all inclusions
$inclusions = $conn->query("
    SELECT * FROM course_inclusions 
    ORDER BY display_order ASC, id ASC
");

// Get statistics
$total_inclusions = $inclusions->num_rows;
$inclusions->data_seek(0);
$active_count = 0;
while($inc = $inclusions->fetch_assoc()) {
    if ($inc['is_active']) $active_count++;
}
$inclusions->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Inclusions - Admin</title>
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
        
        .info-box {
            background: #dbeafe;
            border-left: 4px solid #2563eb;
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 6px;
        }
        
        .info-box p {
            margin: 5px 0;
            color: #1e40af;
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
        
        .inclusions-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .inclusions-table thead {
            background: #2563eb;
            color: white;
        }
        
        .inclusions-table th,
        .inclusions-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .inclusions-table th {
            font-weight: 600;
            font-size: 14px;
        }
        
        .inclusions-table tbody tr:hover {
            background: #f9fafb;
        }
        
        .inclusion-preview {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .inclusion-icon {
            font-size: 24px;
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
        
        .form-group input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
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
            <h1>🎯 Course Inclusions</h1>
        </div>
        
        <div class="info-box">
            <p><strong>ℹ️ What are Course Inclusions?</strong></p>
            <p>These are the benefits shown on every course detail page under "This course includes:" section.</p>
            <p>Examples: Lifetime access, Certificate of completion, Mobile access, etc.</p>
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
                <h2><?= $total_inclusions ?></h2>
                <p>Total Inclusions</p>
            </div>
            <div class="stat-card green">
                <h2><?= $active_count ?></h2>
                <p>Active Inclusions</p>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="content-card">
            <div class="toolbar">
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add New Inclusion
                </button>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search inclusions..." onkeyup="searchInclusions()">
                </div>
            </div>
            
            <h2 style="margin-bottom: 20px; color: #1f2937; font-size: 1.3rem;">Course Benefits Library</h2>
            
            <table class="inclusions-table" id="inclusionsTable">
                <thead>
                    <tr>
                        <th>Inclusion</th>
                        <th>Icon</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($inclusion = $inclusions->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="inclusion-preview">
                                <span class="inclusion-icon"><?= htmlspecialchars($inclusion['icon']) ?></span>
                                <strong><?= htmlspecialchars($inclusion['title']) ?></strong>
                            </div>
                        </td>
                        <td><code><?= htmlspecialchars($inclusion['icon']) ?></code></td>
                        <td><strong><?= $inclusion['display_order'] ?></strong></td>
                        <td>
                            <span class="status-badge <?= $inclusion['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $inclusion['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-warning btn-sm" onclick='openEditModal(<?= json_encode($inclusion) ?>)'>
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this inclusion?');">
                                    <input type="hidden" name="inclusion_id" value="<?= $inclusion['id'] ?>">
                                    <button type="submit" name="delete_inclusion" class="btn btn-danger btn-sm">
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
    <div id="inclusionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Inclusion</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form method="POST" id="inclusionForm">
                <input type="hidden" name="inclusion_id" id="inclusion_id">
                
                <div class="form-group">
                    <label for="title">Inclusion Title *</label>
                    <input type="text" id="title" name="title" required placeholder="e.g., Lifetime access">
                </div>
                
                <div class="form-group">
                    <label for="icon">Icon (Emoji or Symbol) *</label>
                    <input type="text" id="icon" name="icon" required value="✓" placeholder="♾️">
                    <small>Use emoji or Unicode symbols. Examples: ♾️ 📱 📄 🏆 💬 ✓ ⭐</small>
                </div>
                
                <div class="form-group">
                    <label for="display_order">Display Order</label>
                    <input type="number" id="display_order" name="display_order" min="0" value="0">
                    <small>Lower numbers appear first</small>
                </div>
                
                <div class="form-group" id="activeCheckboxGroup" style="display: none;">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="is_active" name="is_active">
                        <label for="is_active" style="margin: 0;">Active (Show on course pages)</label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_inclusion" id="submitBtn" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> <span id="submitText">Add Inclusion</span>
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
            document.getElementById('inclusionModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Add New Inclusion';
            document.getElementById('inclusionForm').reset();
            document.getElementById('inclusion_id').value = '';
            document.getElementById('submitBtn').name = 'add_inclusion';
            document.getElementById('submitText').textContent = 'Add Inclusion';
            document.getElementById('activeCheckboxGroup').style.display = 'none';
        }
        
        // Open Edit Modal
        function openEditModal(inclusion) {
            document.getElementById('inclusionModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Edit Inclusion';
            document.getElementById('inclusion_id').value = inclusion.id;
            document.getElementById('title').value = inclusion.title;
            document.getElementById('icon').value = inclusion.icon;
            document.getElementById('display_order').value = inclusion.display_order;
            document.getElementById('is_active').checked = inclusion.is_active == 1;
            document.getElementById('submitBtn').name = 'update_inclusion';
            document.getElementById('submitText').textContent = 'Update Inclusion';
            document.getElementById('activeCheckboxGroup').style.display = 'block';
        }
        
        // Close Modal
        function closeModal() {
            document.getElementById('inclusionModal').classList.remove('active');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('inclusionModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Search inclusions
        function searchInclusions() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('inclusionsTable');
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
