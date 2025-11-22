<?php
session_start();
require "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// ====== Fetch Stats ======
$totalUsers = $conn->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()["cnt"];
$totalCourses = $conn->query("SELECT COUNT(*) AS cnt FROM courses")->fetch_assoc()["cnt"];
$totalRevenue = $conn->query("
    SELECT IFNULL(SUM(c.price),0) AS revenue 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id
")->fetch_assoc()["revenue"];
$pendingRequests = $conn->query("SELECT COUNT(*) AS cnt FROM payments WHERE status='pending'")->fetch_assoc()["cnt"];

// ====== Chart Data: User Growth (Last 6 Months) ======
$userGrowthData = [];
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthLabel = date('M Y', strtotime("-$i months"));
    $months[] = $monthLabel;
    
    $query = "SELECT COUNT(*) as cnt FROM users WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'";
    $result = $conn->query($query);
    $userGrowthData[] = $result ? $result->fetch_assoc()['cnt'] : 0;
}

// ====== Chart Data: Courses by Category ======
$categoryLabels = [];
$categoryData = [];
$catQuery = "SELECT c.name, COUNT(co.id) as cnt 
             FROM categories c 
             LEFT JOIN courses co ON c.id = co.category_id 
             GROUP BY c.id";
$catResult = $conn->query($catQuery);
while($row = $catResult->fetch_assoc()) {
    $categoryLabels[] = $row['name'];
    $categoryData[] = $row['cnt'];
}

// ====== Recent Registrations ======
$recentUsers = $conn->query("
    SELECT name, email, role, created_at 
    FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    :root {
      --primary: #4f46e5;
      --primary-dark: #4338ca;
      --secondary: #ec4899;
      --success: #10b981;
      --warning: #f59e0b;
      --info: #3b82f6;
      --dark: #1f2937;
      --light: #f3f4f6;
      --white: #ffffff;
      --gray: #9ca3af;
    }
    
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    body { 
        font-family: "Poppins", sans-serif; 
        background: var(--light); 
        color: var(--dark);
        display: flex; 
        min-height: 100vh; 
    }
    
    .main-content { 
        flex: 1; 
        padding: 30px; 
        overflow-y: auto;
    }
    
    .page-header {
        margin-bottom: 30px;
    }
    
    .page-header h1 {
        font-size: 1.8rem;
        color: var(--dark);
        font-weight: 700;
    }
    
    .page-header p {
        color: var(--gray);
        margin-top: 5px;
    }

    /* Stats Cards */
    .cards { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); 
        gap: 25px; 
        margin-bottom: 35px; 
    }
    
    .card { 
        background: var(--white); 
        padding: 25px; 
        border-radius: 16px; 
        box-shadow: 0 4px 20px rgba(0,0,0,0.05); 
        transition: transform 0.3s, box-shadow 0.3s; 
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .card:hover { 
        transform: translateY(-5px); 
        box-shadow: 0 10px 25px rgba(0,0,0,0.1); 
    }
    
    .card-info h3 { 
        font-size: 28px; 
        font-weight: 700; 
        color: var(--dark);
        margin-bottom: 5px;
    }
    
    .card-info p { 
        color: var(--gray); 
        font-size: 14px; 
        font-weight: 500;
    }
    
    .card-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    
    .card.blue .card-icon { background: rgba(59, 130, 246, 0.1); color: var(--info); }
    .card.purple .card-icon { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
    .card.green .card-icon { background: rgba(16, 185, 129, 0.1); color: var(--success); }
    .card.orange .card-icon { background: rgba(245, 158, 11, 0.1); color: var(--warning); }

    /* Charts Section */
    .charts-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 25px;
        margin-bottom: 35px;
    }
    
    .chart-container {
        background: var(--white);
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }
    
    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .chart-header h3 {
        font-size: 18px;
        font-weight: 600;
    }

    /* Recent Registrations Table */
    .table-container {
        background: var(--white);
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }
    
    .table-header {
        margin-bottom: 20px;
    }
    
    .table-header h3 {
        font-size: 18px;
        font-weight: 600;
    }
    
    table { 
        width: 100%; 
        border-collapse: collapse; 
    }
    
    table th { 
        text-align: left; 
        padding: 15px; 
        color: var(--gray);
        font-weight: 500;
        font-size: 14px;
        border-bottom: 1px solid #e5e7eb;
    }
    
    table td { 
        padding: 15px; 
        border-bottom: 1px solid #f3f4f6;
        color: var(--dark);
        font-size: 14px;
    }
    
    table tr:last-child td { border-bottom: none; }
    
    .user-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .user-avatar {
        width: 35px;
        height: 35px;
        background: var(--primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 600;
    }
    
    .role-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }
    
    .role-student { background: rgba(59, 130, 246, 0.1); color: var(--info); }
    .role-instructor { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
    .role-admin { background: rgba(236, 72, 153, 0.1); color: var(--secondary); }

    @media (max-width: 1024px) {
        .charts-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
    <?php include "navbarside.php"; ?>

    <div class="main-content">
        <div class="page-header">
            <h1>Dashboard</h1>
            <p>Welcome back, Admin! Here's what's happening today.</p>
        </div>

        <!-- Stats Cards -->
        <div class="cards">
            <div class="card blue">
                <div class="card-info">
                    <h3><?= $totalUsers ?></h3>
                    <p>Total Users</p>
                </div>
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="card purple">
                <div class="card-info">
                    <h3><?= $totalCourses ?></h3>
                    <p>Active Courses</p>
                </div>
                <div class="card-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
            </div>
            <div class="card green">
                <div class="card-info">
                    <h3>$<?= number_format($totalRevenue, 2) ?></h3>
                    <p>Total Revenue</p>
                </div>
                <div class="card-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
            <div class="card orange">
                <div class="card-info">
                    <h3><?= $pendingRequests ?></h3>
                    <p>Pending Requests</p>
                </div>
                <div class="card-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-grid">
            <div class="chart-container">
                <div class="chart-header">
                    <h3>User Growth</h3>
                </div>
                <canvas id="userGrowthChart"></canvas>
            </div>
            <div class="chart-container">
                <div class="chart-header">
                    <h3>Courses by Category</h3>
                </div>
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

        <!-- Recent Registrations -->
        <div class="table-container">
            <div class="table-header">
                <h3>Recent Registrations</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Date Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $recentUsers->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <div class="user-avatar">
                                        <?= strtoupper(substr($row['name'], 0, 1)) ?>
                                    </div>
                                    <?= htmlspecialchars($row['name']) ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td>
                                <span class="role-badge role-<?= strtolower($row['role']) ?>">
                                    <?= ucfirst(htmlspecialchars($row['role'])) ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // User Growth Chart
        const userCtx = document.getElementById('userGrowthChart').getContext('2d');
        new Chart(userCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($months) ?>,
                datasets: [{
                    label: 'New Users',
                    data: <?= json_encode($userGrowthData) ?>,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, grid: { display: false } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Category Chart
        const catCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($categoryLabels) ?>,
                datasets: [{
                    data: <?= json_encode($categoryData) ?>,
                    backgroundColor: [
                        '#4f46e5', '#ec4899', '#10b981', '#f59e0b', '#3b82f6', '#8b5cf6'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                },
                cutout: '70%'
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
