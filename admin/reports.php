<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Date range filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01', strtotime('-6 months'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Overall statistics for the date range
$stats_query = "SELECT 
    COUNT(*) as total_complaints,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_count,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_count,
    AVG(CASE WHEN status = 'Resolved' AND resolved_date IS NOT NULL 
        THEN DATEDIFF(resolved_date, submission_date) END) as avg_resolution_days
    FROM complaints 
    WHERE submission_date BETWEEN ? AND ?";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([$start_date, $end_date]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Monthly trends
$monthly_query = "SELECT 
    YEAR(submission_date) as year,
    MONTH(submission_date) as month,
    MONTHNAME(submission_date) as month_name,
    COUNT(*) as total_complaints,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_complaints,
    AVG(CASE WHEN status = 'Resolved' AND resolved_date IS NOT NULL 
        THEN DATEDIFF(resolved_date, submission_date) END) as avg_resolution_days
    FROM complaints 
    WHERE submission_date BETWEEN ? AND ?
    GROUP BY YEAR(submission_date), MONTH(submission_date)
    ORDER BY year, month";
$monthly_stmt = $db->prepare($monthly_query);
$monthly_stmt->execute([$start_date, $end_date]);
$monthly_data = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

// Category analysis
$category_query = "SELECT 
    category,
    COUNT(*) as total_complaints,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_count,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_count,
    AVG(CASE WHEN status = 'Resolved' AND resolved_date IS NOT NULL 
        THEN DATEDIFF(resolved_date, submission_date) END) as avg_resolution_days
    FROM complaints 
    WHERE submission_date BETWEEN ? AND ?
    GROUP BY category 
    ORDER BY total_complaints DESC";
$category_stmt = $db->prepare($category_query);
$category_stmt->execute([$start_date, $end_date]);
$category_data = $category_stmt->fetchAll(PDO::FETCH_ASSOC);

// Resolution time analysis
$resolution_query = "SELECT 
    CASE 
        WHEN DATEDIFF(resolved_date, submission_date) <= 1 THEN '0-1 days'
        WHEN DATEDIFF(resolved_date, submission_date) <= 3 THEN '2-3 days'
        WHEN DATEDIFF(resolved_date, submission_date) <= 7 THEN '4-7 days'
        WHEN DATEDIFF(resolved_date, submission_date) <= 14 THEN '1-2 weeks'
        WHEN DATEDIFF(resolved_date, submission_date) <= 30 THEN '2-4 weeks'
        ELSE 'Over 1 month'
    END as resolution_time_range,
    COUNT(*) as complaint_count
    FROM complaints 
    WHERE status = 'Resolved' AND resolved_date IS NOT NULL 
    AND submission_date BETWEEN ? AND ?
    GROUP BY resolution_time_range
    ORDER BY MIN(DATEDIFF(resolved_date, submission_date))";
$resolution_stmt = $db->prepare($resolution_query);
$resolution_stmt->execute([$start_date, $end_date]);
$resolution_data = $resolution_stmt->fetchAll(PDO::FETCH_ASSOC);

// Top performing periods
$performance_query = "SELECT 
    DATE_FORMAT(submission_date, '%Y-%m') as month_year,
    COUNT(*) as total_complaints,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_complaints,
    ROUND((SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as resolution_rate
    FROM complaints 
    WHERE submission_date BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(submission_date, '%Y-%m')
    HAVING total_complaints > 0
    ORDER BY resolution_rate DESC, total_complaints DESC
    LIMIT 10";
$performance_stmt = $db->prepare($performance_query);
$performance_stmt->execute([$start_date, $end_date]);
$performance_data = $performance_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - NCGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .admin-sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
        }
        .admin-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-card.total { border-left-color: #e74c3c; }
        .stat-card.pending { border-left-color: #f39c12; }
        .stat-card.in-progress { border-left-color: #3498db; }
        .stat-card.resolved { border-left-color: #27ae60; }
        .stat-card.resolution-time { border-left-color: #9b59b6; }
        .chart-container {
            position: relative;
            height: 400px;
        }
        .export-btn {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            border: none;
            color: white;
        }
        .export-btn:hover {
            background: linear-gradient(135deg, #229954 0%, #27ae60 100%);
            color: white;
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
                            <a class="nav-link text-white" href="manage_complaints.php">
                                <i class="fas fa-tasks me-2"></i>Manage Complaints
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white active" href="reports.php">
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
                    <h1 class="h2 text-white">Reports & Analytics</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-sm export-btn" onclick="exportReport()">
                            <i class="fas fa-download me-1"></i>Export Report
                        </button>
                    </div>
                </div>

                <!-- Date Range Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" 
                                       value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" 
                                       value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-1"></i>Apply Filter
                                </button>
                                <a href="reports.php" class="btn btn-outline-secondary ms-2">
                                    <i class="fas fa-refresh me-1"></i>Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Key Metrics -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card total border-0 shadow-sm">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                            Total Complaints
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo number_format($stats['total_complaints']); ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clipboard-list fa-2x text-danger"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card resolved border-0 shadow-sm">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Resolution Rate
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php 
                                            $resolution_rate = $stats['total_complaints'] > 0 ? 
                                                round(($stats['resolved_count'] / $stats['total_complaints']) * 100, 1) : 0;
                                            echo $resolution_rate . '%';
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-percentage fa-2x text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card resolution-time border-0 shadow-sm">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            Avg Resolution Time
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo $stats['avg_resolution_days'] ? round($stats['avg_resolution_days'], 1) . ' days' : 'N/A'; ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x text-info"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card pending border-0 shadow-sm">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Pending Issues
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo number_format($stats['pending_count']); ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 1 -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Monthly Complaint Trends & Resolution Rate</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="monthlyTrendsChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Status Distribution</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="statusChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 2 -->
                <div class="row mb-4">
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Complaints by Category</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="categoryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Resolution Time Distribution</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="resolutionTimeChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Category Performance Table -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Category Performance Analysis</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Category</th>
                                                <th>Total</th>
                                                <th>Resolved</th>
                                                <th>Resolution Rate</th>
                                                <th>Avg Resolution Time</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($category_data as $category): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($category['category']); ?></td>
                                                    <td><?php echo number_format($category['total_complaints']); ?></td>
                                                    <td><?php echo number_format($category['resolved_count']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $cat_resolution_rate = $category['total_complaints'] > 0 ? 
                                                            round(($category['resolved_count'] / $category['total_complaints']) * 100, 1) : 0;
                                                        ?>
                                                        <span class="badge <?php echo $cat_resolution_rate >= 80 ? 'bg-success' : ($cat_resolution_rate >= 60 ? 'bg-warning' : 'bg-danger'); ?>">
                                                            <?php echo $cat_resolution_rate; ?>%
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php echo $category['avg_resolution_days'] ? round($category['avg_resolution_days'], 1) . ' days' : 'N/A'; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Top Performing Months</h6>
                            </div>
                            <div class="card-body">
                                <?php if (empty($performance_data)): ?>
                                    <p class="text-muted">No data available for the selected period.</p>
                                <?php else: ?>
                                    <?php foreach (array_slice($performance_data, 0, 5) as $index => $period): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <div class="fw-bold"><?php echo date('M Y', strtotime($period['month_year'] . '-01')); ?></div>
                                                <small class="text-muted"><?php echo $period['total_complaints']; ?> complaints</small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-success fs-6"><?php echo $period['resolution_rate']; ?>%</span>
                                            </div>
                                        </div>
                                        <?php if ($index < 4): ?><hr><?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Monthly Trends Chart (Combined Line and Bar)
        const monthlyCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo "'" . implode("','", array_map(function($item) { return $item['month_name'] . ' ' . $item['year']; }, $monthly_data)) . "'"; ?>],
                datasets: [{
                    type: 'bar',
                    label: 'Total Complaints',
                    data: [<?php echo implode(',', array_column($monthly_data, 'total_complaints')); ?>],
                    backgroundColor: 'rgba(231, 76, 60, 0.7)',
                    borderColor: '#e74c3c',
                    borderWidth: 1,
                    yAxisID: 'y'
                }, {
                    type: 'bar',
                    label: 'Resolved Complaints',
                    data: [<?php echo implode(',', array_column($monthly_data, 'resolved_complaints')); ?>],
                    backgroundColor: 'rgba(39, 174, 96, 0.7)',
                    borderColor: '#27ae60',
                    borderWidth: 1,
                    yAxisID: 'y'
                }, {
                    type: 'line',
                    label: 'Avg Resolution Days',
                    data: [<?php echo implode(',', array_map(function($item) { return $item['avg_resolution_days'] ?: 0; }, $monthly_data)); ?>],
                    borderColor: '#9b59b6',
                    backgroundColor: 'rgba(155, 89, 182, 0.1)',
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Complaints'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Resolution Days'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });

        // Status Distribution Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'In Progress', 'Resolved'],
                datasets: [{
                    data: [<?php echo $stats['pending_count']; ?>, <?php echo $stats['in_progress_count']; ?>, <?php echo $stats['resolved_count']; ?>],
                    backgroundColor: ['#f39c12', '#3498db', '#27ae60']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'horizontalBar',
            data: {
                labels: [<?php echo "'" . implode("','", array_column($category_data, 'category')) . "'"; ?>],
                datasets: [{
                    label: 'Total Complaints',
                    data: [<?php echo implode(',', array_column($category_data, 'total_complaints')); ?>],
                    backgroundColor: [
                        '#3498db', '#e74c3c', '#f39c12', '#27ae60', '#9b59b6', '#34495e'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Resolution Time Chart
        const resolutionCtx = document.getElementById('resolutionTimeChart').getContext('2d');
        const resolutionChart = new Chart(resolutionCtx, {
            type: 'pie',
            data: {
                labels: [<?php echo "'" . implode("','", array_column($resolution_data, 'resolution_time_range')) . "'"; ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($resolution_data, 'complaint_count')); ?>],
                    backgroundColor: [
                        '#27ae60', '#2ecc71', '#f39c12', '#e67e22', '#e74c3c', '#c0392b'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Export Report Function
        function exportReport() {
            const reportData = {
                dateRange: '<?php echo $start_date; ?> to <?php echo $end_date; ?>',
                totalComplaints: <?php echo $stats['total_complaints']; ?>,
                resolutionRate: <?php echo $resolution_rate; ?>,
                avgResolutionTime: '<?php echo $stats['avg_resolution_days'] ? round($stats['avg_resolution_days'], 1) . ' days' : 'N/A'; ?>',
                pendingComplaints: <?php echo $stats['pending_count']; ?>
            };
            
            // Create CSV content
            let csvContent = "Nepal Citizen Grievance Portal - Analytics Report\n";
            csvContent += "Generated on: " + new Date().toLocaleDateString() + "\n";
            csvContent += "Date Range: " + reportData.dateRange + "\n\n";
            csvContent += "Summary Statistics:\n";
            csvContent += "Total Complaints," + reportData.totalComplaints + "\n";
            csvContent += "Resolution Rate," + reportData.resolutionRate + "%\n";
            csvContent += "Average Resolution Time," + reportData.avgResolutionTime + "\n";
            csvContent += "Pending Complaints," + reportData.pendingComplaints + "\n\n";
            
            csvContent += "Category Performance:\n";
            csvContent += "Category,Total Complaints,Resolved,Resolution Rate,Avg Resolution Time\n";
            <?php foreach ($category_data as $category): ?>
                csvContent += "<?php echo addslashes($category['category']); ?>,<?php echo $category['total_complaints']; ?>,<?php echo $category['resolved_count']; ?>,<?php echo round(($category['resolved_count'] / $category['total_complaints']) * 100, 1); ?>%,<?php echo $category['avg_resolution_days'] ? round($category['avg_resolution_days'], 1) . ' days' : 'N/A'; ?>\n";
            <?php endforeach; ?>
            
            // Download CSV
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('hidden', '');
            a.setAttribute('href', url);
            a.setAttribute('download', 'NCGP_Analytics_Report_' + new Date().toISOString().split('T')[0] + '.csv');
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }
    </script>
</body>
</html>
