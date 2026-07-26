<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireLogin();
if (!isUser()) {
    header("Location: ../admin_login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = $_POST['category'];
    $user_id = $_SESSION['user_id'];
    
    // Handle file upload
    $attachment = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
        
        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            $filename = uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path)) {
                $attachment = $filename;
            }
        } else {
            $error = 'Invalid file type. Only JPG, PNG, GIF, and PDF files are allowed.';
        }
    }
    
    if (empty($error) && !empty($title) && !empty($description) && !empty($category)) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO complaints (user_id, title, description, category, attachment) VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$user_id, $title, $description, $category, $attachment])) {
            $success = 'Complaint submitted successfully! You will receive updates on its progress.';
            // Clear form data
            $title = $description = $category = '';
        } else {
            $error = 'Failed to submit complaint. Please try again.';
        }
    } elseif (empty($error)) {
        $error = 'Please fill in all required fields.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Complaint - NCGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        .form-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
                            <a class="nav-link text-white active" href="submit_complaint.php">
                                <i class="fas fa-plus-circle me-2"></i>Submit Complaint
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="my_complaints.php">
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
                    <h1 class="h2">Submit New Complaint</h1>
                </div>

                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="card form-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-edit me-2"></i>Complaint Details
                                </h5>
                            </div>
                            <div class="card-body p-4">
                                <?php if ($error): ?>
                                    <div class="alert alert-danger" role="alert">
                                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($success): ?>
                                    <div class="alert alert-success" role="alert">
                                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Complaint Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" 
                                               placeholder="Brief description of the issue" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="category" class="form-label">Category *</label>
                                        <select class="form-select" id="category" name="category" required>
                                            <option value="">Select a category</option>
                                            <option value="Water & Sanitation" <?php echo (isset($category) && $category == 'Water & Sanitation') ? 'selected' : ''; ?>>
                                                Water & Sanitation
                                            </option>
                                            <option value="Electricity & Streetlights" <?php echo (isset($category) && $category == 'Electricity & Streetlights') ? 'selected' : ''; ?>>
                                                Electricity & Streetlights
                                            </option>
                                            <option value="Roads & Infrastructure" <?php echo (isset($category) && $category == 'Roads & Infrastructure') ? 'selected' : ''; ?>>
                                                Roads & Infrastructure
                                            </option>
                                            <option value="Waste Management" <?php echo (isset($category) && $category == 'Waste Management') ? 'selected' : ''; ?>>
                                                Waste Management
                                            </option>
                                            <option value="Public Facilities" <?php echo (isset($category) && $category == 'Public Facilities') ? 'selected' : ''; ?>>
                                                Public Facilities
                                            </option>
                                            <option value="Other Issues" <?php echo (isset($category) && $category == 'Other Issues') ? 'selected' : ''; ?>>
                                                Other Issues
                                            </option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Detailed Description *</label>
                                        <textarea class="form-control" id="description" name="description" rows="5" 
                                                  placeholder="Provide detailed information about the issue, location, and any other relevant details" required><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                                    </div>

                                    <div class="mb-4">
                                        <label for="attachment" class="form-label">Attachment (Optional)</label>
                                        <input type="file" class="form-control" id="attachment" name="attachment" 
                                               accept=".jpg,.jpeg,.png,.gif,.pdf">
                                        <div class="form-text">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Upload photos or documents related to your complaint (JPG, PNG, GIF, PDF - Max 5MB)
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="dashboard.php" class="btn btn-secondary me-md-2">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-paper-plane me-2"></i>Submit Complaint
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Guidelines Card -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-lightbulb me-2"></i>Guidelines for Submitting Complaints
                                </h6>
                            </div>
                            <div class="card-body">
                                <ul class="mb-0">
                                    <li>Provide a clear and descriptive title</li>
                                    <li>Include specific location details</li>
                                    <li>Attach photos if available to help illustrate the issue</li>
                                    <li>Be respectful and factual in your description</li>
                                    <li>You will receive updates via email on the progress</li>
                                </ul>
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
