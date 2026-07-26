<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $complaint_id = (int)$_POST['complaint_id'];
    $new_status = $_POST['status'];
    $response = trim($_POST['response']);
    
    $update_query = "UPDATE complaints SET status = ?, response = ?";
    $params = [$new_status, $response];
    
    if ($new_status == 'Resolved') {
        $update_query .= ", resolved_date = NOW()";
    }
    
    $update_query .= " WHERE complaint_id = ?";
    $params[] = $complaint_id;
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute($params);
    
    $success_message = "Complaint status updated successfully!";
}

// Handle filtering
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query with filters
$where_conditions = ["1=1"];
$params = [];

if (!empty($status_filter)) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status_filter;
}

if (!empty($category_filter)) {
    $where_conditions[] = "c.category = ?";
    $params[] = $category_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(c.title LIKE ? OR c.description LIKE ? OR u.name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = implode(" AND ", $where_conditions);

$query = "SELECT c.*, u.name as user_name, u.email as user_email 
          FROM complaints c 
          JOIN users u ON c.user_id = u.user_id 
          WHERE $where_clause 
          ORDER BY c.submission_date DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Complaints - NCGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
        }
        .admin-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }
        .complaint-row {
            transition: background-color 0.2s;
        }
        .complaint-row:hover {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Admin Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block admin-sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center text-white mb-4">
                        <i class="fas fa-shield-alt fa-3x mb-2"></i>
                        <h5><?php echo htmlspecialchars($_SESSION['admin_name']); ?></h5>
                        <small>Administrator</small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link text-white" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white active" href="manage_complaints.php">
                                <i class="fas fa-tasks me-2"></i>Manage Complaints
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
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
                <!-- Header -->
                <div class="admin-header d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                    <h1 class="h2 text-white">Manage Complaints</h1>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="status" class="form-label">Filter by Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="Resolved" <?php echo $status_filter == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                </select>
                            </div>
                            <div class="col-md-3">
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
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="Search by title, description, or citizen name">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Search
                                </button>
                                <a href="manage_complaints.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Complaints Table -->
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            All Complaints (<?php echo count($complaints); ?> found)
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($complaints)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No complaints found</h5>
                                <p class="text-muted">No complaints match your current filters.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Title</th>
                                            <th>Citizen</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($complaints as $complaint): ?>
                                            <tr class="complaint-row">
                                                <td><strong>#<?php echo $complaint['complaint_id']; ?></strong></td>
                                                <td>
                                                    <div class="fw-bold">
                                                        <?php echo htmlspecialchars(substr($complaint['title'], 0, 40)) . (strlen($complaint['title']) > 40 ? '...' : ''); ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars(substr($complaint['description'], 0, 60)) . (strlen($complaint['description']) > 60 ? '...' : ''); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div><?php echo htmlspecialchars($complaint['user_name']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($complaint['user_email']); ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary">
                                                        <?php echo htmlspecialchars($complaint['category']); ?>
                                                    </span>
                                                </td>
                                                <td>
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
                                                </td>
                                                <td>
                                                    <div><?php echo date('M d, Y', strtotime($complaint['submission_date'])); ?></div>
                                                    <small class="text-muted"><?php echo date('g:i A', strtotime($complaint['submission_date'])); ?></small>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="complaint_details.php?id=<?php echo $complaint['complaint_id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-outline-success" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#updateModal<?php echo $complaint['complaint_id']; ?>"
                                                                title="Update Status">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- Update Status Modal -->
                                            <div class="modal fade" id="updateModal<?php echo $complaint['complaint_id']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Update Complaint #<?php echo $complaint['complaint_id']; ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="complaint_id" value="<?php echo $complaint['complaint_id']; ?>">
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label">Current Status</label>
                                                                    <select class="form-select" name="status" required>
                                                                        <option value="Pending" <?php echo $complaint['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                                        <option value="In Progress" <?php echo $complaint['status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                                                        <option value="Resolved" <?php echo $complaint['status'] == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                                    </select>
                                                                </div>
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label">Response/Update</label>
                                                                    <textarea class="form-control" name="response" rows="4" 
                                                                              placeholder="Provide an update or response to the citizen..."><?php echo htmlspecialchars($complaint['response']); ?></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="update_status" class="btn btn-primary">Update Complaint</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
