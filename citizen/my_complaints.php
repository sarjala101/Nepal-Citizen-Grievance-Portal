<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireLogin();
if (!isUser()) {
    header("Location: ../admin_login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Handle filtering
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

// Build query with filters
$where_conditions = ["user_id = ?"];
$params = [$user_id];

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
}

$where_clause = implode(" AND ", $where_conditions);

$query = "SELECT * FROM complaints WHERE $where_clause ORDER BY submission_date DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Complaints - NCGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .complaint-card {
            transition: transform 0.2s;
            border-left: 4px solid #dee2e6;
        }
        .complaint-card:hover {
            transform: translateY(-2px);
        }
        .complaint-card.pending { border-left-color: #ffc107; }
        .complaint-card.in-progress { border-left-color: #17a2b8; }
        .complaint-card.resolved { border-left-color: #28a745; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center text-white mb-4">
                        <i class="fas fa-user-circle fa-3x mb-2"></i>
                        <h5><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
                        <small><?php echo htmlspecialchars($_SESSION['user_email']); ?></small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link text-white" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="submit_complaint.php">
                                <i class="fas fa-plus-circle me-2"></i>Submit Complaint
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white active" href="my_complaints.php">
                                <i class="fas fa-list me-2"></i>My Complaints
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="profile.php">
                                <i class="fas fa-user-edit me-2"></i>Profile
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-white" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Complaints</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="submit_complaint.php" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>New Complaint
                        </a>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="status" class="form-label">Filter by Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="Resolved" <?php echo $status_filter == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="category" class="form-label">Filter by Category</label>
                                <select class="form-select" id="category" name="category">
                                    <option value="">All Categories</option>
                                    <option value="Water & Sanitation" <?php echo $category_filter == 'Water & Sanitation' ? 'selected' : ''; ?>>Water & Sanitation</option>
                                    <option value="Electricity & Streetlights" <?php echo $category_filter == 'Electricity & Streetlights' ? 'selected' : ''; ?>>Electricity & Streetlights</option>
                                    <option value="Roads & Infrastructure" <?php echo $category_filter == 'Roads & Infrastructure' ? 'selected' : ''; ?>>Roads & Infrastructure</option>
                                    <option value="Waste Management" <?php echo $category_filter == 'Waste Management' ? 'selected' : ''; ?>>Waste Management</option>
                                    <option value="Public Facilities" <?php echo $category_filter == 'Public Facilities' ? 'selected' : ''; ?>>Public Facilities</option>
                                    <option value="Other Issues" <?php echo $category_filter == 'Other Issues' ? 'selected' : ''; ?>>Other Issues</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="my_complaints.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Complaints List -->
                <?php if (empty($complaints)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No complaints found</h4>
                        <p class="text-muted">You haven't submitted any complaints yet or no complaints match your filters.</p>
                        <a href="submit_complaint.php" class="btn btn-primary">Submit Your First Complaint</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($complaints as $complaint): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card complaint-card <?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?> h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">
                                                #<?php echo $complaint['complaint_id']; ?> - <?php echo htmlspecialchars($complaint['title']); ?>
                                            </h6>
                                            <?php
                                            $status_class = '';
                                            switch($complaint['status']) {
                                                case 'Pending': $status_class = 'bg-warning'; break;
                                                case 'In Progress': $status_class = 'bg-info'; break;
                                                case 'Resolved': $status_class = 'bg-success'; break;
                                            }
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo $complaint['status']; ?>
                                            </span>
                                        </div>
                                        
                                        <p class="card-text text-muted small mb-2">
                                            <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($complaint['category']); ?>
                                        </p>
                                        
                                        <p class="card-text">
                                            <?php echo htmlspecialchars(substr($complaint['description'], 0, 100)) . (strlen($complaint['description']) > 100 ? '...' : ''); ?>
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('M d, Y', strtotime($complaint['submission_date'])); ?>
                                            </small>
                                            <a href="complaint_details.php?id=<?php echo $complaint['complaint_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i>View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
