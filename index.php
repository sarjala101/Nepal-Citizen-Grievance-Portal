<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nepal Citizen Grievance Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 0;
        }
        .feature-card {
            transition: transform 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .navbar-brand {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-landmark me-2"></i>NCGP
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Citizen Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Register</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_login.php">Admin Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 mb-4">Nepal Citizen Grievance Portal</h1>
            <p class="lead mb-4">Your voice matters. Report public service issues and track their resolution.</p>
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <a href="register.php" class="btn btn-light btn-lg me-3">Get Started</a>
                    <a href="login.php" class="btn btn-outline-light btn-lg">Login</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col">
                    <h2>How It Works</h2>
                    <p class="text-muted">Simple steps to report and track your grievances</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="text-primary mb-3">
                                <i class="fas fa-user-plus fa-3x"></i>
                            </div>
                            <h5>Register Account</h5>
                            <p class="text-muted">Create your account to start submitting complaints</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="text-primary mb-3">
                                <i class="fas fa-edit fa-3x"></i>
                            </div>
                            <h5>Submit Complaint</h5>
                            <p class="text-muted">Report issues related to public services in your area</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="text-primary mb-3">
                                <i class="fas fa-search fa-3x"></i>
                            </div>
                            <h5>Track Progress</h5>
                            <p class="text-muted">Monitor the status and resolution of your complaints</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col">
                    <h2>Complaint Categories</h2>
                    <p class="text-muted">We handle various types of public service issues</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="d-flex align-items-center p-3 bg-white rounded shadow-sm">
                        <i class="fas fa-tint text-primary me-3 fa-2x"></i>
                        <div>
                            <h6 class="mb-0">Water & Sanitation</h6>
                            <small class="text-muted">Water supply, drainage issues</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="d-flex align-items-center p-3 bg-white rounded shadow-sm">
                        <i class="fas fa-lightbulb text-warning me-3 fa-2x"></i>
                        <div>
                            <h6 class="mb-0">Electricity & Streetlights</h6>
                            <small class="text-muted">Power outages, street lighting</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="d-flex align-items-center p-3 bg-white rounded shadow-sm">
                        <i class="fas fa-road text-secondary me-3 fa-2x"></i>
                        <div>
                            <h6 class="mb-0">Roads & Infrastructure</h6>
                            <small class="text-muted">Road conditions, potholes</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="d-flex align-items-center p-3 bg-white rounded shadow-sm">
                        <i class="fas fa-trash text-success me-3 fa-2x"></i>
                        <div>
                            <h6 class="mb-0">Waste Management</h6>
                            <small class="text-muted">Garbage collection, disposal</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="d-flex align-items-center p-3 bg-white rounded shadow-sm">
                        <i class="fas fa-building text-info me-3 fa-2x"></i>
                        <div>
                            <h6 class="mb-0">Public Facilities</h6>
                            <small class="text-muted">Parks, community centers</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="d-flex align-items-center p-3 bg-white rounded shadow-sm">
                        <i class="fas fa-ellipsis-h text-dark me-3 fa-2x"></i>
                        <div>
                            <h6 class="mb-0">Other Issues</h6>
                            <small class="text-muted">Miscellaneous concerns</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p>&copy; 2024 Nepal Citizen Grievance Portal. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
