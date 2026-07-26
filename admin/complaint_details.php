<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireAdmin();

$complaint_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$database = new Database();
$db = $database->getConnection();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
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
    
    $success_message = "Complaint updated successfully!";
}

// Get complaint details with user information
$query = "SELECT c.*, u.name as user_name, u.email as user_email, u.phone as user_phone, u.address as user_address 
          FROM complaints c 
          JOIN users u ON c.user_id = u.user_id 
          WHERE c.complaint_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$complaint_id]);

if ($stmt->rowCount() == 0) {
    header("Location: manage_complaints.php");
    exit();
}

$complaint = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Details - Admin NCGP</title>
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
        .detail-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
                    <h1 class="h2 text-white">Complaint Details</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="manage_complaints.php" class="btn btn-sm btn-light">
                            <i class="fas fa-arrow-left me-1"></i>Back to List
                        </a>
                    </div>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-8">
                        <!-- Complaint Details Card -->
                        <div class="card detail-card mb-4">
                            <div class="card-header bg-danger text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-file-alt me-2"></i>
                                    Complaint #<?php echo $complaint['complaint_id']; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <strong>Title:</strong>
                                        <p class="fs-5"><?php echo htmlspecialchars($complaint['title']); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Category:</strong>
                                        <p>
                                            <span class="badge bg-secondary fs-6">
                                                <?php echo htmlspecialchars($complaint['category']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <strong>Description:</strong>
                                    <div class="border rounded p-3 bg-light">
                                        <?php echo nl2br(htmlspecialchars($complaint['description'])); ?>
                                    </div>
                                </div>

                                <?php if ($complaint['attachment']): ?>
                                    <div class="mb-3">
                                        <strong>Attachment:</strong>
                                        <div class="mt-2">
                                            <?php
                                            $file_extension = pathinfo($complaint['attachment'], PATHINFO_EXTENSION);
                                            $is_image = in_array(strtolower($file_extension), ['jpg', 'jpeg', 'png', 'gif']);
                                            ?>
                                            
                                            <?php if ($is_image): ?>
                                                <img src="../uploads/<?php echo htmlspecialchars($complaint['attachment']); ?>" 
                                                     class="img-fluid rounded border" style="max-height: 400px;" 
                                                     alt="Complaint attachment">
                                            <?php else: ?>
                                                <a href="../uploads/<?php echo htmlspecialchars($complaint['attachment']); ?>" 
                                                   class="btn btn-outline-primary" target="_blank">
                                                    <i class="fas fa-download me-2"></i>Download Attachment
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Submitted:</strong>
                                        <p><?php echo date('F d, Y \a\t g:i A', strtotime($complaint['submission_date'])); ?></p>
                                    </div>
                                    <?php if ($complaint['resolved_date']): ?>
                                        <div class="col-md-6">
                                            <strong>Resolved:</strong>
                                            <p><?php echo date('F d, Y \a\t g:i A', strtotime($complaint['resolved_date'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Current Response Card -->
                        <div class="card detail-card">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0">
                                    <i class="fas fa-reply me-2"></i>Official Response
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if ($complaint['response']): ?>
                                    <div class="border rounded p-3 bg-light mb-3">
                                        <?php echo nl2br(htmlspecialchars($complaint['response'])); ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No response provided yet.</p>
                                <?php endif; ?>
                                
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#updateModal">
                                    <i class="fas fa-edit me-2"></i>Update Status & Response
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Status Card -->
                        <div class="card detail-card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-info-circle me-2"></i>Status Information
                                </h6>
                            </div>
                            <div class="card-body text-center">
                                <?php
                                $status_class = '';
                                $status_icon = '';
                                switch($complaint['status']) {
                                    case 'Pending': 
                                        $status_class = 'bg-warning'; 
                                        $status_icon = 'fas fa-clock';
                                        break;
                                    case 'In Progress': 
                                        $status_class = 'bg-info'; 
                                        $status_icon = 'fas fa-cog fa-spin';
                                        break;
                                    case 'Resolved': 
                                        $status_class = 'bg-success'; 
                                        $status_icon = 'fas fa-check-circle';
                                        break;
                                }
                                ?>
                                <div class="mb-3">
                                    <i class="<?php echo $status_icon; ?> fa-4x text-muted"></i>
                                </div>
                                <span class="badge <?php echo $status_class; ?> fs-5 px-3 py-2">
                                    <?php echo $complaint['status']; ?>
                                </span>
                            </div>
                        </div>

                        <!-- Citizen Information Card -->
                        <div class="card detail-card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-user me-2"></i>Citizen Information
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <strong>Name:</strong>
                                    <p><?php echo htmlspecialchars($complaint['user_name']); ?></p>
                                </div>
                                <div class="mb-2">
                                    <strong>Email:</strong>
                                    <p><a href="mailto:<?php echo htmlspecialchars($complaint['user_email']); ?>"><?php echo htmlspecialchars($complaint['user_email']); ?></a></p>
                                </div>
                                <?php if ($complaint['user_phone']): ?>
                                    <div class="mb-2">
                                        <strong>Phone:</strong>
                                        <p><a href="tel:<?php echo htmlspecialchars($complaint['user_phone']); ?>"><?php echo htmlspecialchars($complaint['user_phone']); ?></a></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($complaint['user_address']): ?>
                                    <div class="mb-2">
                                        <strong>Address:</strong>
                                        <p><?php echo htmlspecialchars($complaint['user_address']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Complaint #<?php echo $complaint['complaint_id']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="Pending" <?php echo $complaint['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="In Progress" <?php echo $complaint['status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="Resolved" <?php echo $complaint['status'] == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Response/Update</label>
                            <textarea class="form-control" name="response" rows="6" 
                                      placeholder="Provide an update or response to the citizen..."><?php echo htmlspecialchars($complaint['response']); ?></textarea>
                            <div class="form-text">This message will be visible to the citizen who submitted the complaint.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Complaint
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
