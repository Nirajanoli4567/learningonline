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

// Handle Delete Testimonial
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_testimonial"])) {
    $testimonial_id = (int)$_POST["testimonial_id"];
    
    // Get avatar path before deleting
    $avatar_query = $conn->prepare("SELECT avatar FROM testimonials WHERE id = ?");
    $avatar_query->bind_param("i", $testimonial_id);
    $avatar_query->execute();
    $result = $avatar_query->get_result();
    $testimonial = $result->fetch_assoc();
    
    // Delete from database
    $stmt = $conn->prepare("DELETE FROM testimonials WHERE id = ?");
    $stmt->bind_param("i", $testimonial_id);
    
    if ($stmt->execute()) {
        // Delete avatar file if exists
        if ($testimonial['avatar'] && file_exists($testimonial['avatar'])) {
            unlink($testimonial['avatar']);
        }
        $success_message = "Testimonial deleted successfully.";
    } else {
        $error_message = "Error deleting testimonial: " . $stmt->error;
    }
    $stmt->close();
    $avatar_query->close();
}

// Handle Toggle Active Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $testimonial_id = (int)$_GET['toggle'];
    $stmt = $conn->prepare("UPDATE testimonials SET is_active = NOT is_active, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $testimonial_id);
    
    if ($stmt->execute()) {
        $success_message = "Testimonial status updated successfully.";
    } else {
        $error_message = "Error updating status: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Add Testimonial
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_testimonial"])) {
    $name = $conn->real_escape_string(trim($_POST["name"]));
    $position = $conn->real_escape_string(trim($_POST["position"]));
    $message = $conn->real_escape_string(trim($_POST["message"]));
    $rating = (int)$_POST["rating"];
    $is_active = isset($_POST["is_active"]) ? 1 : 0;
    $display_order = (int)$_POST["display_order"];
    
    // Handle avatar upload
    $avatar = '';
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        $upload_dir = 'uploads/testimonials/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_ext, $allowed_types)) {
            $new_filename = uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                $avatar = $upload_path;
            } else {
                $error_message = "Error uploading avatar image.";
            }
        } else {
            $error_message = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
    }
    
    if (empty($error_message)) {
        $stmt = $conn->prepare("INSERT INTO testimonials (name, position, message, avatar, rating, is_active, display_order, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssiis", $name, $position, $message, $avatar, $rating, $is_active, $display_order);
        
        if ($stmt->execute()) {
            $success_message = "Testimonial added successfully.";
        } else {
            $error_message = "Error adding testimonial: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Edit Testimonial
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_testimonial"])) {
    $testimonial_id = (int)$_POST["testimonial_id"];
    $name = $conn->real_escape_string(trim($_POST["name"]));
    $position = $conn->real_escape_string(trim($_POST["position"]));
    $message = $conn->real_escape_string(trim($_POST["message"]));
    $rating = (int)$_POST["rating"];
    $is_active = isset($_POST["is_active"]) ? 1 : 0;
    $display_order = (int)$_POST["display_order"];
    
    // Handle avatar upload
    $avatar = '';
    $update_avatar = false;
    
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        $upload_dir = 'uploads/testimonials/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_ext, $allowed_types)) {
            $new_filename = uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                $avatar = $upload_path;
                $update_avatar = true;
                
                // Delete old avatar
                $old_avatar_query = $conn->prepare("SELECT avatar FROM testimonials WHERE id = ?");
                $old_avatar_query->bind_param("i", $testimonial_id);
                $old_avatar_query->execute();
                $old_result = $old_avatar_query->get_result();
                $old_data = $old_result->fetch_assoc();
                
                if ($old_data['avatar'] && file_exists($old_data['avatar'])) {
                    unlink($old_data['avatar']);
                }
                $old_avatar_query->close();
            }
        }
    }
    
    if ($update_avatar) {
        $stmt = $conn->prepare("UPDATE testimonials SET name = ?, position = ?, message = ?, avatar = ?, rating = ?, is_active = ?, display_order = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssssiii", $name, $position, $message, $avatar, $rating, $is_active, $display_order, $testimonial_id);
    } else {
        $stmt = $conn->prepare("UPDATE testimonials SET name = ?, position = ?, message = ?, rating = ?, is_active = ?, display_order = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("sssiii", $name, $position, $message, $rating, $is_active, $display_order, $testimonial_id);
    }
    
    if ($stmt->execute()) {
        $success_message = "Testimonial updated successfully.";
    } else {
        $error_message = "Error updating testimonial: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all testimonials
$testimonials_query = $conn->query("
    SELECT * FROM testimonials 
    ORDER BY display_order ASC, created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Testimonials</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f5f5f5; }
    .main-content { margin-left: 50px; padding: 20px; }
    .btn { padding: 10px 15px; background: #2575fc; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 5px; }
    .btn:hover { background: #1a5ed6; }
    .btn-danger { background: #dc3545; }
    .btn-danger:hover { background: #c82333; }
    .btn-warning { background: #ffc107; color: #212529; }
    .btn-warning:hover { background: #e0a800; }
    .btn-success { background: #28a745; }
    .btn-success:hover { background: #218838; }
    .btn-small { padding: 5px 10px; font-size: 0.9em; }
    
    .form-container { display: none; margin: 20px 0; padding: 20px; border: 1px solid #ddd; background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .form-container.active { display: block; animation: fadeIn 0.4s ease; }
    
    label { display: block; margin-top: 10px; font-weight: bold; color: #333; }
    input[type=text], input[type=number], textarea, select { 
        width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; 
    }
    textarea { min-height: 100px; resize: vertical; }
    
    input[type=file] { margin-top: 5px; }
    
    .checkbox-label { display: flex; align-items: center; margin-top: 10px; }
    .checkbox-label input[type=checkbox] { width: auto; margin-right: 8px; }
    
    #searchInput { width: 50%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 6px; }
    
    table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #f8f9fa; font-weight: bold; }
    tr:nth-child(even) { background-color: #f9f9f9; }
    tr:hover { background-color: #f5f5f5; }
    
    .success-message { background-color: #d4edda; color: #155724; padding: 10px; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px; }
    .error-message { background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 20px; }
    
    .avatar-preview { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; }
    .rating-stars { color: #fbbf24; }
    .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: bold; }
    .status-active { background: #d4edda; color: #155724; }
    .status-inactive { background: #f8d7da; color: #721c24; }
    
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
    .modal-content { background-color: #fefefe; margin: 5% auto; padding: 20px; border-radius: 8px; width: 90%; max-width: 600px; max-height: 85vh; overflow-y: auto; }
    .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
    .close:hover { color: black; }
    
    .form-group { margin-bottom: 15px; }
    .rating-group { display: flex; gap: 5px; align-items: center; margin-top: 5px; }
    .star-btn { font-size: 24px; background: none; border: none; cursor: pointer; color: #ddd; transition: color 0.2s; }
    .star-btn.active { color: #fbbf24; }
    
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
  </style>
</head>
<body>
  <?php 
  if (file_exists("navbarside.php")) {
      include "navbarside.php";
  }
  ?>
  
  <div class="main-content">
    <h1>Manage Testimonials</h1>

    <?php if (!empty($success_message)): ?>
        <div class="success-message"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <button class="btn" onclick="toggleForm('addForm')">+ Add New Testimonial</button>

    <div id="addForm" class="form-container">
      <h2>Add New Testimonial</h2>
      <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label>Student Name *</label>
          <input type="text" name="name" required>
        </div>

        <div class="form-group">
          <label>Position/Title *</label>
          <input type="text" name="position" placeholder="e.g., Web Developer at Google" required>
        </div>

        <div class="form-group">
          <label>Testimonial Message *</label>
          <textarea name="message" required placeholder="Enter the testimonial text..."></textarea>
        </div>

        <div class="form-group">
          <label>Avatar Image (Optional)</label>
          <input type="file" name="avatar" accept="image/*">
          <small style="color: #666; display: block; margin-top: 5px;">Recommended: Square image (500x500px). Accepted formats: JPG, PNG, GIF</small>
        </div>

        <div class="form-group">
          <label>Rating *</label>
          <div class="rating-group" id="add_rating_group">
            <button type="button" class="star-btn" data-rating="1" onclick="setRating('add', 1)">★</button>
            <button type="button" class="star-btn" data-rating="2" onclick="setRating('add', 2)">★</button>
            <button type="button" class="star-btn" data-rating="3" onclick="setRating('add', 3)">★</button>
            <button type="button" class="star-btn" data-rating="4" onclick="setRating('add', 4)">★</button>
            <button type="button" class="star-btn" data-rating="5" onclick="setRating('add', 5)">★</button>
          </div>
          <input type="hidden" name="rating" id="add_rating" value="5">
        </div>

        <div class="form-group">
          <label>Display Order</label>
          <input type="number" name="display_order" value="0" min="0">
          <small style="color: #666; display: block; margin-top: 5px;">Lower numbers appear first</small>
        </div>

        <div class="checkbox-label">
          <input type="checkbox" name="is_active" id="add_is_active" checked>
          <label for="add_is_active" style="margin: 0; font-weight: normal;">Active (Show on website)</label>
        </div>
        <br>
        <button type="submit" name="add_testimonial" class="btn">Save Testimonial</button>
        <button type="button" class="btn btn-danger" onclick="toggleForm('addForm')">Cancel</button>
      </form>
    </div>

    <input type="text" id="searchInput" placeholder="Search testimonials...">

    <h2>Existing Testimonials</h2>
    <table id="testimonialsTable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Avatar</th>
          <th>Name</th>
          <th>Position</th>
          <th>Message</th>
          <th>Rating</th>
          <th>Order</th>
          <th>Status</th>
          <th>Created</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($testimonials_query && $testimonials_query->num_rows > 0): ?>
          <?php while ($row = $testimonials_query->fetch_assoc()): ?>
            <tr>
              <td><?= $row["id"] ?></td>
              <td>
                <?php if ($row["avatar"] && file_exists($row["avatar"])): ?>
                  <img src="<?= htmlspecialchars($row["avatar"]) ?>" alt="Avatar" class="avatar-preview">
                <?php else: ?>
                  <div class="avatar-preview" style="background: linear-gradient(135deg, #4f46e5, #06b6d4); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                    <?= strtoupper(substr($row["name"], 0, 1)) ?>
                  </div>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($row["name"]) ?></td>
              <td><?= htmlspecialchars($row["position"]) ?></td>
              <td><?= htmlspecialchars(substr($row["message"], 0, 100)) . (strlen($row["message"]) > 100 ? "..." : "") ?></td>
              <td>
                <span class="rating-stars">
                  <?php for ($i = 0; $i < $row["rating"]; $i++): ?>★<?php endfor; ?>
                </span>
                (<?= $row["rating"] ?>)
              </td>
              <td><?= $row["display_order"] ?></td>
              <td>
                <span class="status-badge <?= $row["is_active"] ? 'status-active' : 'status-inactive' ?>">
                  <?= $row["is_active"] ? "Active" : "Inactive" ?>
                </span>
              </td>
              <td><?= date('M j, Y', strtotime($row["created_at"])) ?></td>
              <td>
                <a href="?toggle=<?= $row['id'] ?>" class="btn <?= $row["is_active"] ? 'btn-warning' : 'btn-success' ?> btn-small">
                  <?= $row["is_active"] ? "Deactivate" : "Activate" ?>
                </a>
                <button class="btn btn-warning btn-small" onclick="editTestimonial(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', '<?= addslashes($row['position']) ?>', '<?= addslashes($row['message']) ?>', <?= $row['rating'] ?>, <?= $row['display_order'] ?>, <?= $row['is_active'] ?>, '<?= addslashes($row['avatar']) ?>')">Edit</button>
                <button class="btn btn-danger btn-small" onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>')">Delete</button>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="10" style="text-align: center;">No testimonials found</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Edit Testimonial Modal -->
  <div id="editModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('editModal')">&times;</span>
      <h2>Edit Testimonial</h2>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="testimonial_id" id="edit_testimonial_id">
        
        <div class="form-group">
          <label>Student Name *</label>
          <input type="text" name="name" id="edit_name" required>
        </div>

        <div class="form-group">
          <label>Position/Title *</label>
          <input type="text" name="position" id="edit_position" required>
        </div>

        <div class="form-group">
          <label>Testimonial Message *</label>
          <textarea name="message" id="edit_message" required></textarea>
        </div>

        <div class="form-group">
          <label>Current Avatar</label>
          <div id="current_avatar_preview"></div>
        </div>

        <div class="form-group">
          <label>Change Avatar (Optional)</label>
          <input type="file" name="avatar" accept="image/*">
        </div>

        <div class="form-group">
          <label>Rating *</label>
          <div class="rating-group" id="edit_rating_group">
            <button type="button" class="star-btn" data-rating="1" onclick="setRating('edit', 1)">★</button>
            <button type="button" class="star-btn" data-rating="2" onclick="setRating('edit', 2)">★</button>
            <button type="button" class="star-btn" data-rating="3" onclick="setRating('edit', 3)">★</button>
            <button type="button" class="star-btn" data-rating="4" onclick="setRating('edit', 4)">★</button>
            <button type="button" class="star-btn" data-rating="5" onclick="setRating('edit', 5)">★</button>
          </div>
          <input type="hidden" name="rating" id="edit_rating">
        </div>

        <div class="form-group">
          <label>Display Order</label>
          <input type="number" name="display_order" id="edit_display_order" min="0">
        </div>

        <div class="checkbox-label">
          <input type="checkbox" name="is_active" id="edit_is_active">
          <label for="edit_is_active" style="margin: 0; font-weight: normal;">Active (Show on website)</label>
        </div>
        <br>
        <button type="submit" name="edit_testimonial" class="btn">Update Testimonial</button>
        <button type="button" class="btn btn-danger" onclick="closeModal('editModal')">Cancel</button>
      </form>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal('deleteModal')">&times;</span>
      <h2>Confirm Delete</h2>
      <p>Are you sure you want to delete the testimonial from <strong id="delete_testimonial_name"></strong>?</p>
      <p style="color: #dc3545;">This action cannot be undone.</p>
      <form method="POST">
        <input type="hidden" name="testimonial_id" id="delete_testimonial_id">
        <button type="submit" name="delete_testimonial" class="btn btn-danger">Yes, Delete Testimonial</button>
        <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
      </form>
    </div>
  </div>

<script>
  // Initialize ratings on page load
  document.addEventListener('DOMContentLoaded', function() {
    setRating('add', 5);
  });

  function toggleForm(formId) {
    const form = document.getElementById(formId);
    form.classList.toggle("active");
  }

  function setRating(type, rating) {
    document.getElementById(type + '_rating').value = rating;
    const stars = document.querySelectorAll('#' + type + '_rating_group .star-btn');
    stars.forEach((star, index) => {
      if (index < rating) {
        star.classList.add('active');
      } else {
        star.classList.remove('active');
      }
    });
  }

  function editTestimonial(id, name, position, message, rating, displayOrder, isActive, avatar) {
    document.getElementById('edit_testimonial_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_position').value = position;
    document.getElementById('edit_message').value = message;
    document.getElementById('edit_display_order').value = displayOrder;
    document.getElementById('edit_is_active').checked = isActive == 1;
    
    setRating('edit', rating);
    
    // Show current avatar
    const avatarPreview = document.getElementById('current_avatar_preview');
    if (avatar) {
      avatarPreview.innerHTML = '<img src="' + avatar + '" alt="Current Avatar" style="max-width: 100px; border-radius: 8px; margin-top: 5px;">';
    } else {
      avatarPreview.innerHTML = '<p style="color: #666;">No avatar uploaded</p>';
    }
    
    document.getElementById('editModal').style.display = 'block';
  }

  function confirmDelete(id, name) {
    document.getElementById('delete_testimonial_id').value = id;
    document.getElementById('delete_testimonial_name').textContent = name;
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
    let rows = document.querySelectorAll("#testimonialsTable tbody tr");
    rows.forEach(row => {
      let text = row.innerText.toLowerCase();
      row.style.display = text.includes(filter) ? "" : "none";
    });
  });
</script>
</body>
</html>
<?php $conn->close(); ?>