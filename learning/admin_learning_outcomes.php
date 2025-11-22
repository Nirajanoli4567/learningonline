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
    // Add new learning outcome
    if (isset($_POST['add_outcome'])) {
        $title = $conn->real_escape_string(trim($_POST['title']));
        $display_order = intval($_POST['display_order']);
        
        $sql = "INSERT INTO course_learning_outcomes (title, display_order) 
                VALUES ('$title', $display_order)";
        if ($conn->query($sql)) {
            $success_message = "Learning outcome added successfully!";
        } else {
            $error_message = "Error adding outcome: " . $conn->error;
        }
    }
    
    // Update learning outcome
    if (isset($_POST['update_outcome'])) {
        $id = intval($_POST['outcome_id']);
        $title = $conn->real_escape_string(trim($_POST['title']));
        $display_order = intval($_POST['display_order']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $sql = "UPDATE course_learning_outcomes SET 
                title = '$title', 
                display_order = $display_order,
                is_active = $is_active
                WHERE id = $id";
        
        if ($conn->query($sql)) {
            $success_message = "Learning outcome updated successfully!";
        } else {
            $error_message = "Error updating outcome: " . $conn->error;
        }
    }
    
    // Delete learning outcome
    if (isset($_POST['delete_outcome'])) {
        $id = intval($_POST['outcome_id']);
        if ($conn->query("DELETE FROM course_learning_outcomes WHERE id = $id")) {
            $success_message = "Learning outcome deleted successfully!";
        } else {
            $error_message = "Error deleting outcome: " . $conn->error;
        }
    }
}

// Fetch all learning outcomes
$outcomes = $conn->query("
    SELECT * FROM course_learning_outcomes 
    ORDER BY display_order ASC, id ASC
");

// Get statistics
$total_outcomes = $outcomes->num_rows;
$outcomes->data_seek(0);
$active_count = 0;
while($out = $outcomes->fetch_assoc()) {
    if ($out['is_active']) $active_count++;
}
$outcomes->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Outcomes - Admin</title>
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
        
        .outcomes-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .outcomes-table thead {
            background: #2563eb;
            color: white;
        }
        
        .outcomes-table th,
        .outcomes-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .outcomes-table th {
            font-weight: 600;
            font-size: 14px;
        }
        
        .outcomes-table tbody tr:hover {
            background: #f9fafb;
        }
        
        .outcome-preview {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .check-icon {
            color: #10b981;
            font-size: 18px;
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
            <h1>📚 Learning Outcomes</h1>
        </div>
        
        <div class="info-box">
            <p><strong>ℹ️ What are Learning Outcomes?</strong></p>
            <p>These are the key learning points shown on every course detail page under "What you'll learn" section.</p>
            <p>Examples: Complete understanding of the subject matter, Hands-on practical projects, etc.</p>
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
                <h2><?= $total_outcomes ?></h2>
                <p>Total Outcomes</p>
            </div>
            <div class="stat-card green">
                <h2><?= $active_count ?></h2>
                <p>Active Outcomes</p>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="content-card">
            <div class="toolbar">
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add New Outcome
                </button>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search outcomes..." onkeyup="searchOutcomes()">
                </div>
            </div>
            
            <h2 style="margin-bottom: 20px; color: #1f2937; font-size: 1.3rem;">Learning Outcomes Library</h2>
            
            <table class="outcomes-table" id="outcomesTable">
                <thead>
                    <tr>
                        <th>Learning Outcome</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($outcome = $outcomes->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="outcome-preview">
                                <span class="check-icon">✓</span>
                                <span><?= htmlspecialchars($outcome['title']) ?></span>
                            </div>
                        </td>
                        <td><strong><?= $outcome['display_order'] ?></strong></td>
                        <td>
                            <span class="status-badge <?= $outcome['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $outcome['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-warning btn-sm" onclick='openEditModal(<?= json_encode($outcome) ?>)'>
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this outcome?');">
                                    <input type="hidden" name="outcome_id" value="<?= $outcome['id'] ?>">
                                    <button type="submit" name="delete_outcome" class="btn btn-danger btn-sm">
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
    <div id="outcomeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Learning Outcome</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form method="POST" id="outcomeForm">
                <input type="hidden" name="outcome_id" id="outcome_id">
                
                <div class="form-group">
                    <label for="title">Learning Outcome *</label>
                    <textarea id="title" name="title" required placeholder="e.g., Complete understanding of the subject matter"></textarea>
                    <small>Describe what students will learn or achieve</small>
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
                    <button type="submit" name="add_outcome" id="submitBtn" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> <span id="submitText">Add Outcome</span>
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
            document.getElementById('outcomeModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Add New Learning Outcome';
            document.getElementById('outcomeForm').reset();
            document.getElementById('outcome_id').value = '';
            document.getElementById('submitBtn').name = 'add_outcome';
            document.getElementById('submitText').textContent = 'Add Outcome';
            document.getElementById('activeCheckboxGroup').style.display = 'none';
        }
        
        // Open Edit Modal
        function openEditModal(outcome) {
            document.getElementById('outcomeModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Edit Learning Outcome';
            document.getElementById('outcome_id').value = outcome.id;
            document.getElementById('title').value = outcome.title;
            document.getElementById('display_order').value = outcome.display_order;
            document.getElementById('is_active').checked = outcome.is_active == 1;
            document.getElementById('submitBtn').name = 'update_outcome';
            document.getElementById('submitText').textContent = 'Update Outcome';
            document.getElementById('activeCheckboxGroup').style.display = 'block';
        }
        
        // Close Modal
        function closeModal() {
            document.getElementById('outcomeModal').classList.remove('active');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('outcomeModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Search outcomes
        function searchOutcomes() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('outcomesTable');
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
