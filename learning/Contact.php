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

// Handle Delete Contact
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_contact"])) {
    $contact_id = (int)$_POST["contact_id"];
    
    $stmt = $conn->prepare("DELETE FROM contacts WHERE id = ?");
    $stmt->bind_param("i", $contact_id);
    
    if ($stmt->execute()) {
        $success_message = "Contact message deleted successfully.";
    } else {
        $error_message = "Error deleting contact: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Mark as Read/Unread
if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
    $contact_id = (int)$_GET['toggle_status'];
    $stmt = $conn->prepare("UPDATE contacts SET status = IF(status = 'unread', 'read', 'unread') WHERE id = ?");
    $stmt->bind_param("i", $contact_id);
    
    if ($stmt->execute()) {
        $success_message = "Status updated successfully.";
    } else {
        $error_message = "Error updating status: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Bulk Delete
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["bulk_delete"])) {
    if (isset($_POST["selected_contacts"]) && is_array($_POST["selected_contacts"])) {
        $ids = array_map('intval', $_POST["selected_contacts"]);
        $ids_string = implode(',', $ids);
        
        $conn->query("DELETE FROM contacts WHERE id IN ($ids_string)");
        $success_message = count($ids) . " contact(s) deleted successfully.";
    } else {
        $error_message = "No contacts selected.";
    }
}

// Handle Mark All as Read
if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE contacts SET status = 'read' WHERE status = 'unread'");
    $success_message = "All messages marked as read.";
}

// Fetch contacts with filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where_clause = "";
if ($filter == 'unread') {
    $where_clause = "WHERE status = 'unread'";
} elseif ($filter == 'read') {
    $where_clause = "WHERE status = 'read'";
}

$contacts_query = $conn->query("
    SELECT * FROM contacts 
    $where_clause
    ORDER BY created_at DESC
");

// Get stats
$total_contacts = $conn->query("SELECT COUNT(*) as count FROM contacts")->fetch_assoc()['count'];
$unread_contacts = $conn->query("SELECT COUNT(*) as count FROM contacts WHERE status = 'unread'")->fetch_assoc()['count'];
$read_contacts = $conn->query("SELECT COUNT(*) as count FROM contacts WHERE status = 'read'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Contact Messages</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f5f5f5; }
    .main-content { margin-left: 50px; padding: 20px; }
    
    .stats-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
    .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
    .stat-card h3 { margin: 0; font-size: 2em; color: #2575fc; }
    .stat-card p { margin: 5px 0 0; color: #666; }
    
    .btn { padding: 10px 15px; background: #2575fc; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 5px; }
    .btn:hover { background: #1a5ed6; }
    .btn-danger { background: #dc3545; }
    .btn-danger:hover { background: #c82333; }
    .btn-success { background: #28a745; }
    .btn-success:hover { background: #218838; }
    .btn-warning { background: #ffc107; color: #212529; }
    .btn-warning:hover { background: #e0a800; }
    .btn-small { padding: 5px 10px; font-size: 0.9em; }
    
    .filter-tabs { display: flex; gap: 10px; margin: 20px 0; border-bottom: 2px solid #ddd; }
    .filter-tab { padding: 10px 20px; background: transparent; border: none; cursor: pointer; font-weight: 500; color: #666; border-bottom: 3px solid transparent; }
    .filter-tab.active { color: #2575fc; border-bottom-color: #2575fc; }
    
    .actions-bar { display: flex; justify-content: space-between; align-items: center; margin: 20px 0; flex-wrap: wrap; gap: 10px; }
    
    #searchInput { width: 100%; max-width: 400px; padding: 10px; border: 1px solid #ccc; border-radius: 6px; }
    
    table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #f8f9fa; font-weight: bold; }
    tr:nth-child(even) { background-color: #f9f9f9; }
    tr:hover { background-color: #f5f5f5; }
    tr.unread { background-color: #e3f2fd; font-weight: 500; }
    
    .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: bold; }
    .status-unread { background: #fff3cd; color: #856404; }
    .status-read { background: #d4edda; color: #155724; }
    
    .success-message { background-color: #d4edda; color: #155724; padding: 10px; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px; }
    .error-message { background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 20px; }
    
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
    .modal-content { background-color: #fefefe; margin: 5% auto; padding: 20px; border-radius: 8px; width: 90%; max-width: 600px; max-height: 80vh; overflow-y: auto; }
    .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
    .close:hover { color: black; }
    
    .message-detail { margin: 15px 0; }
    .message-detail strong { display: block; margin-bottom: 5px; color: #333; }
    .message-detail p { margin: 0; padding: 10px; background: #f8f9fa; border-radius: 4px; }
    
    .checkbox-col { width: 40px; text-align: center; }
    
    @media (max-width: 768px) {
      .stats-cards { grid-template-columns: 1fr; }
      .actions-bar { flex-direction: column; align-items: stretch; }
      #searchInput { max-width: 100%; }
    }
  </style>
</head>
<body>
  <?php 
  if (file_exists("navbarside.php")) {
      include "navbarside.php";
  }
  ?>
  
  <div class="main-content">
    <h1>Contact Messages</h1>

    <?php if (!empty($success_message)): ?>
        <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="stats-cards">
      <div class="stat-card">
        <h3><?= $total_contacts ?></h3>
        <p>Total Messages</p>
      </div>
      <div class="stat-card">
        <h3><?= $unread_contacts ?></h3>
        <p>Unread Messages</p>
      </div>
      <div class="stat-card">
        <h3><?= $read_contacts ?></h3>
        <p>Read Messages</p>
      </div>
    </div>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
      <button class="filter-tab <?= $filter == 'all' ? 'active' : '' ?>" onclick="location.href='?filter=all'">
        All (<?= $total_contacts ?>)
      </button>
      <button class="filter-tab <?= $filter == 'unread' ? 'active' : '' ?>" onclick="location.href='?filter=unread'">
        Unread (<?= $unread_contacts ?>)
      </button>
      <button class="filter-tab <?= $filter == 'read' ? 'active' : '' ?>" onclick="location.href='?filter=read'">
        Read (<?= $read_contacts ?>)
      </button>
    </div>

    <!-- Actions Bar -->
    <div class="actions-bar">
      <div>
        <input type="text" id="searchInput" placeholder="Search by name, email, subject...">
      </div>
      <div>
        <?php if ($unread_contacts > 0): ?>
          <a href="?mark_all_read=1" class="btn btn-success">Mark All as Read</a>
        <?php endif; ?>
        <button class="btn btn-danger" onclick="bulkDelete()">Delete Selected</button>
      </div>
    </div>

    <form method="POST" id="bulkForm">
      <table id="contactsTable">
        <thead>
          <tr>
            <th class="checkbox-col">
              <input type="checkbox" id="selectAll" onclick="toggleSelectAll()">
            </th>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Subject</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($contacts_query && $contacts_query->num_rows > 0): ?>
            <?php while ($row = $contacts_query->fetch_assoc()): ?>
              <tr class="<?= $row['status'] == 'unread' ? 'unread' : '' ?>">
                <td class="checkbox-col">
                  <input type="checkbox" name="selected_contacts[]" value="<?= $row['id'] ?>" class="contact-checkbox">
                </td>
                <td><?= $row["id"] ?></td>
                <td><?= htmlspecialchars($row["name"]) ?></td>
                <td><?= htmlspecialchars($row["email"]) ?></td>
                <td><?= htmlspecialchars($row["phone"] ?: 'N/A') ?></td>
                <td><?= htmlspecialchars(substr($row["subject"], 0, 50)) . (strlen($row["subject"]) > 50 ? "..." : "") ?></td>
                <td>
                  <span class="status-badge status-<?= $row['status'] ?>">
                    <?= ucfirst($row['status']) ?>
                  </span>
                </td>
                <td><?= date('M j, Y g:i A', strtotime($row["created_at"])) ?></td>
                <td>
                  <button type="button" class="btn btn-small" onclick="viewMessage(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', '<?= addslashes($row['email']) ?>', '<?= addslashes($row['phone']) ?>', '<?= addslashes($row['subject']) ?>', '<?= addslashes($row['message']) ?>', '<?= $row['created_at'] ?>')">View</button>
                  <a href="?toggle_status=<?= $row['id'] ?>&filter=<?= $filter ?>" class="btn btn-warning btn-small">
                    <?= $row['status'] == 'unread' ? 'Mark Read' : 'Mark Unread' ?>
                  </a>
                  <button type="button" class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>')">Delete</button>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="9" style="text-align: center;">No contact messages found</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </form>
  </div>

  <!-- View Message Modal -->
  <div id="viewModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('viewModal')">&times;</span>
      <h2>Contact Message Details</h2>
      
      <div class="message-detail">
        <strong>From:</strong>
        <p id="view_name"></p>
      </div>
      
      <div class="message-detail">
        <strong>Email:</strong>
        <p id="view_email"></p>
      </div>
      
      <div class="message-detail">
        <strong>Phone:</strong>
        <p id="view_phone"></p>
      </div>
      
      <div class="message-detail">
        <strong>Subject:</strong>
        <p id="view_subject"></p>
      </div>
      
      <div class="message-detail">
        <strong>Message:</strong>
        <p id="view_message" style="white-space: pre-wrap;"></p>
      </div>
      
      <div class="message-detail">
        <strong>Received:</strong>
        <p id="view_date"></p>
      </div>
      
      <button type="button" class="btn" onclick="closeModal('viewModal')">Close</button>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('deleteModal')">&times;</span>
      <h2>Confirm Delete</h2>
      <p>Are you sure you want to delete the message from <strong id="delete_contact_name"></strong>?</p>
      <p style="color: #dc3545;">This action cannot be undone.</p>
      <form method="POST">
        <input type="hidden" name="contact_id" id="delete_contact_id">
        <button type="submit" name="delete_contact" class="btn btn-danger">Yes, Delete Message</button>
        <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
      </form>
    </div>
  </div>

<script>
  function viewMessage(id, name, email, phone, subject, message, date) {
    document.getElementById('view_name').textContent = name;
    document.getElementById('view_email').textContent = email;
    document.getElementById('view_phone').textContent = phone || 'Not provided';
    document.getElementById('view_subject').textContent = subject;
    document.getElementById('view_message').textContent = message;
    document.getElementById('view_date').textContent = new Date(date).toLocaleString();
    
    document.getElementById('viewModal').style.display = 'block';
  }

  function confirmDelete(id, name) {
    document.getElementById('delete_contact_id').value = id;
    document.getElementById('delete_contact_name').textContent = name;
    document.getElementById('deleteModal').style.display = 'block';
  }

  function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
  }

  function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.contact-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
  }

  function bulkDelete() {
    const checkboxes = document.querySelectorAll('.contact-checkbox:checked');
    if (checkboxes.length === 0) {
      alert('Please select at least one message to delete.');
      return;
    }
    
    if (confirm('Are you sure you want to delete ' + checkboxes.length + ' selected message(s)?')) {
      const form = document.getElementById('bulkForm');
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'bulk_delete';
      input.value = '1';
      form.appendChild(input);
      form.submit();
    }
  }

  // Close modal when clicking outside
  window.onclick = function(event) {
    const modals = ['viewModal', 'deleteModal'];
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
    let rows = document.querySelectorAll("#contactsTable tbody tr");
    rows.forEach(row => {
      let text = row.innerText.toLowerCase();
      row.style.display = text.includes(filter) ? "" : "none";
    });
  });
</script>
</body>
</html>
<?php $conn->close(); ?>