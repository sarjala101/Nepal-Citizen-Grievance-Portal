<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireLogin();
if (!isUser()) {
    header("Location: ../admin_login.php");
    exit();
}

$complaint_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

$database = new Database();
$db = $database->getConnection();

// Get complaint details (only for the logged-in user)
$query = "SELECT * FROM complaints WHERE complaint_id = ? AND user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$complaint_id, $user_id]);

if ($stmt->rowCount() == 0) {
    header("Location: my_complaints.php");
    exit();
}

$complaint = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Details - NCGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .detail-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .status-timeline {
            position: relative;
            padding-left: 30px;
        }
        .status-timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -25px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #28a745;
            border: 2px solid #fff;
            box-shadow: 0 0 0 2px #28a745;
        }
        .timeline-item.pending::before {
            background: #ffc107;
            box-shadow: 0 0 0 2px #ffc107;
        }
        .timeline-item.in-progress::before {
            background: #17a2b8;
            box-shadow: 0 0 0 2px #17a2b8;
        }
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
                    <h1 class="h2">Complaint Details</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="my_complaints.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Back to List
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <!-- Complaint Details Card -->
                        <div class="card detail-card mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-file-alt me-2"></i>
                                    Complaint #<?php echo $complaint['complaint_id']; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Title:</strong>
                                        <p><?php echo htmlspecialchars($complaint['title']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Category:</strong>
                                        <p>
                                            <span class="badge bg-secondary">
                                                <?php echo htmlspecialchars($complaint['category']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <strong>Description:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($complaint['description'])); ?></p>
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
                                                     class="img-fluid rounded" style="max-height: 300px;" 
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

                        <!-- Admin Response Card -->
                        <?php if ($complaint['response']): ?>
                            <div class="card detail-card">
                                <div class="card-header bg-success text-white">
                                    <h6 class="mb-0">
                                        <i class="fas fa-reply me-2"></i>Official Response
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <p><?php echo nl2br(htmlspecialchars($complaint['response'])); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-lg-4">
                        <!-- Status Card -->
                        <div class="card detail-card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-info-circle me-2"></i>Status Information
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-3">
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
                                    <div class="mb-2">
                                        <i class="<?php echo $status_icon; ?> fa-3x text-muted"></i>
                                    </div>
                                    <span class="badge <?php echo $status_class; ?> fs-6">
                                        <?php echo $complaint['status']; ?>
                                    </span>
                                </div>

                                <!-- Status Timeline -->
                                <div class="status-timeline mt-4">
                                    <div class="timeline-item">
                                        <strong>Submitted</strong>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date('M d, Y g:i A', strtotime($complaint['submission_date'])); ?>
                                        </small>
                                    </div>
                                    
                                    <?php if ($complaint['status'] == 'In Progress' || $complaint['status'] == 'Resolved'): ?>
                                        <div class="timeline-item <?php echo $complaint['status'] == 'In Progress' ? 'in-progress' : ''; ?>">
                                            <strong>In Progress</strong>
                                            <br>
                                            <small class="text-muted">Being reviewed by authorities</small>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($complaint['status'] == 'Resolved'): ?>
                                        <div class="timeline-item">
                                            <strong>Resolved</strong>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y g:i A', strtotime($complaint['resolved_date'])); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Help Card -->
                        <div class="card detail-card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-question-circle me-2"></i>Need Help?
                                </h6>
                            </div>
                            <div class="card-body">
                                <p class="small">If you have questions about your complaint or need to provide additional information, please contact the municipality office.</p>
                                <div class="d-grid">
                                    <a href="submit_complaint.php" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-plus me-1"></i>Submit New Complaint
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
