<?php
$page_title = "Dashboard";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

try {
    $db = new Database();

    // Get user statistics
    $stats = [];

    // Total users (for admin)
    if (isAdmin() || isStaff()) {
        $db->query('SELECT COUNT(*) as total FROM users WHERE status = "active"');
        $stats['total_users'] = $db->single()->total;

        $db->query('SELECT COUNT(*) as total FROM users WHERE status = "pending"');
        $stats['pending_users'] = $db->single()->total;

        $db->query('SELECT COUNT(*) as total FROM document_requests WHERE status = "pending"');
        $stats['pending_documents'] = $db->single()->total;

        $db->query('SELECT COUNT(*) as total FROM announcements WHERE status = "published"');
        $stats['total_announcements'] = $db->single()->total;

        // Get pending schedule requests count
        $db->query('SELECT COUNT(*) as total FROM schedule_requests WHERE status = "pending"');
        $stats['pending_schedule_requests'] = $db->single()->total;

        // Get today's requests for admin summary
        $today = date('Y-m-d');

        // Today's document requests
        $db->query('SELECT dr.*, CONCAT(u.first_name, " ", u.last_name) as requester_name
                   FROM document_requests dr
                   LEFT JOIN users u ON dr.user_id = u.id
                   WHERE DATE(dr.request_date) = :today
                   ORDER BY dr.request_date DESC');
        $db->bind(':today', $today);
        $today_document_requests = $db->resultset();

        // Today's schedule requests
        $db->query('SELECT sr.*, CONCAT(u.first_name, " ", u.last_name) as requester_name
                   FROM schedule_requests sr
                   LEFT JOIN users u ON sr.user_id = u.id
                   WHERE DATE(sr.created_at) = :today
                   ORDER BY sr.created_at DESC');
        $db->bind(':today', $today);
        $today_schedule_requests = $db->resultset();

        // All document requests for filtering
        $db->query('SELECT dr.*, CONCAT(u.first_name, " ", u.last_name) as requester_name
                   FROM document_requests dr
                   LEFT JOIN users u ON dr.user_id = u.id
                   ORDER BY dr.request_date DESC');
        $all_document_requests = $db->resultset();

        // All schedule requests for filtering
        $db->query('SELECT sr.*, CONCAT(u.first_name, " ", u.last_name) as requester_name
                   FROM schedule_requests sr
                   LEFT JOIN users u ON sr.user_id = u.id
                   ORDER BY sr.created_at DESC');
        $all_schedule_requests = $db->resultset();

        // Get all available months for dropdown
        $db->query('SELECT DISTINCT DATE_FORMAT(request_date, "%Y-%m") as month
                   FROM document_requests
                   WHERE request_date IS NOT NULL
                   UNION
                   SELECT DISTINCT DATE_FORMAT(created_at, "%Y-%m") as month
                   FROM schedule_requests
                   WHERE created_at IS NOT NULL
                   ORDER BY month DESC');
        $available_months = $db->resultset();

        // Current month for default selection
        $current_month = date('Y-m');

        // Get all monthly data for documents (all months)
        $db->query('SELECT
                        DATE_FORMAT(request_date, "%Y-%m") as month,
                        status,
                        COUNT(*) as count,
                        SUM(CASE WHEN status = "released" AND document_amount IS NOT NULL THEN document_amount ELSE 0 END) as total_amount
                    FROM document_requests
                    WHERE request_date IS NOT NULL
                    GROUP BY DATE_FORMAT(request_date, "%Y-%m"), status
                    ORDER BY month DESC');
        $all_monthly_document_stats = $db->resultset();

        // Get all monthly data for schedule requests (all months)
        $db->query('SELECT
                        DATE_FORMAT(created_at, "%Y-%m") as month,
                        status,
                        COUNT(*) as count
                    FROM schedule_requests
                    WHERE created_at IS NOT NULL
                    GROUP BY DATE_FORMAT(created_at, "%Y-%m"), status
                    ORDER BY month DESC');
        $all_monthly_schedule_stats = $db->resultset();

        // Get last 6 months data for charts
        $db->query('SELECT
                        DATE_FORMAT(request_date, "%Y-%m") as month,
                        status,
                        COUNT(*) as count,
                        SUM(CASE WHEN status = "released" AND document_amount IS NOT NULL THEN document_amount ELSE 0 END) as total_amount
                    FROM document_requests
                    WHERE request_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                    GROUP BY DATE_FORMAT(request_date, "%Y-%m"), status
                    ORDER BY month DESC');
        $document_chart_data = $db->resultset();

        $db->query('SELECT
                        DATE_FORMAT(created_at, "%Y-%m") as month,
                        status,
                        COUNT(*) as count
                    FROM schedule_requests
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                    GROUP BY DATE_FORMAT(created_at, "%Y-%m"), status
                    ORDER BY month DESC');
        $schedule_chart_data = $db->resultset();
    }

    // User's document requests (for residents)
    if (!isAdmin() && !isStaff()) {
        $db->query('SELECT COUNT(*) as total FROM document_requests WHERE user_id = :user_id');
        $db->bind(':user_id', $current_user['id']);
        $stats['my_documents'] = $db->single()->total;

        // Recent document requests (for user)
        $db->query('SELECT * FROM document_requests WHERE user_id = :user_id ORDER BY request_date DESC LIMIT 5');
        $db->bind(':user_id', $current_user['id']);
        $recent_requests = $db->resultset();
    }

    // Recent announcements
    $db->query('SELECT * FROM announcements WHERE status = "published" ORDER BY created_at DESC LIMIT 5');
    $recent_announcements = $db->resultset();

} catch (Exception $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    $stats = [];
    $recent_announcements = [];
    $recent_requests = [];
    $today_document_requests = [];
    $today_schedule_requests = [];
    $all_document_requests = [];
    $all_schedule_requests = [];
    $available_months = [];
    $all_monthly_document_stats = [];
    $all_monthly_schedule_stats = [];
    $document_chart_data = [];
    $schedule_chart_data = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - E-Barangay System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css?v=<?php echo time(); ?>" rel="stylesheet">

    <style>
        .chart-container {
            position: relative;
            height: 200px;
            margin-bottom: 1rem;
        }
        .status-breakdown {
            max-height: 150px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="dashboard-layout">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <h1 class="page-title">Dashboard</h1>
                </div>

                <div class="header-right">
                    <div class="header-search">
                        <i class="bi bi-search search-icon"></i>
                        <input type="text" placeholder="Search...">
                    </div>

                    <div class="user-menu" onclick="window.location.href='profile.php'" title="Go to Profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($current_user['first_name'], 0, 1) . substr($current_user['last_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></div>
                            <div class="user-role"><?php echo ucfirst($current_user['user_type']); ?></div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Welcome Message -->
                <div class="mb-4">
                    <h2 class="h4 mb-1">Welcome, <?php echo htmlspecialchars($current_user['first_name']); ?>! 👋</h2>
                    <p class="text-muted">Here's what's happening in your barangay today.</p>
                </div>

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <?php if (isAdmin() || isStaff()): ?>
                    <div class="stats-card-modern">
                        <div class="stats-header">
                            <div class="stats-icon primary">
                                <i class="bi bi-calendar-check"></i>
                            </div>
                        </div>
                        <div class="stats-value"><?php echo $stats['pending_schedule_requests'] ?? 0; ?></div>
                        <div class="stats-label">Pending Schedule Requests</div>
                    </div>

                    <div class="stats-card-modern">
                        <div class="stats-header">
                            <div class="stats-icon warning">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                        <div class="stats-value"><?php echo $stats['pending_users'] ?? 0; ?></div>
                        <div class="stats-label">Pending Users</div>
                        
                    </div>

                    <div class="stats-card-modern">
                        <div class="stats-header">
                            <div class="stats-icon success">
                                <i class="bi bi-file-text"></i>
                            </div>
                        </div>
                        <div class="stats-value"><?php echo $stats['pending_documents'] ?? 0; ?></div>
                        <div class="stats-label">Pending Documents</div>
                        
                    </div>

                    <div class="stats-card-modern">
                        <div class="stats-header">
                            <div class="stats-icon primary">
                                <i class="bi bi-megaphone"></i>
                            </div>
                        </div>
                        <div class="stats-value"><?php echo $stats['total_announcements'] ?? 0; ?></div>
                        <div class="stats-label">Total Announcements</div>
                        
                    </div>
                    <?php else: ?>
                    <div class="stats-card-modern">
                        <div class="stats-header">
                            <div class="stats-icon primary">
                                <i class="bi bi-file-text"></i>
                            </div>
                        </div>
                        <div class="stats-value"><?php echo $stats['my_documents'] ?? 0; ?></div>
                        <div class="stats-label">My Document Requests</div>
                        <div class="stats-change positive">
                            <i class="bi bi-check-circle"></i>
                            <span>All up to date</span>
                        </div>
                    </div>

                    <div class="stats-card-modern">
                        <div class="stats-header">
                            <div class="stats-icon success">
                                <i class="bi bi-megaphone"></i>
                            </div>
                        </div>
                        <div class="stats-value"><?php echo count($recent_announcements); ?></div>
                        <div class="stats-label">Recent Announcements</div>
                        <div class="stats-change positive">
                            <i class="bi bi-arrow-up"></i>
                            <span>Stay informed</span>
                        </div>
                    </div>

                    <div class="stats-card-modern">
                        <div class="stats-header">
                            <div class="stats-icon warning">
                                <i class="bi bi-person-check"></i>
                            </div>
                        </div>
                        <div class="stats-value"><?php echo ucfirst($current_user['user_type']); ?></div>
                        <div class="stats-label">Account Type</div>
                        <div class="stats-change positive">
                            <i class="bi bi-shield-check"></i>
                            <span>Verified</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (isAdmin() || isStaff()): ?>
                <!-- Summary Request Container -->
                <div class="mb-4">
                    <h3 class="h5 mb-3">Request Summary</h3>
                    <div class="row">
                        <!-- Document Requests Summary -->
                        <div class="col-md-6 mb-4">
                            <div class="modern-card">
                                <div class="card-header-modern">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h4 class="card-title-modern">
                                            <i class="bi bi-file-text"></i>
                                            Document Requests
                                        </h4>
                                        <div class="d-flex gap-2">
                                            <select class="form-select form-select-sm" id="documentDateFilter" style="width: auto;">
                                                <option value="today">Today</option>
                                                <option value="all">All Time</option>
                                            </select>
                                            <select class="form-select form-select-sm" id="documentStatusFilter" style="width: auto;">
                                                <option value="all">All Status</option>
                                                <option value="pending">Pending</option>
                                                <option value="processing">Processing</option>
                                                <option value="released">Released</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body-modern">
                                    <div id="documentRequestsList">
                                        <!-- Content will be loaded here -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Schedule Requests Summary -->
                        <div class="col-md-6 mb-4">
                            <div class="modern-card">
                                <div class="card-header-modern">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h4 class="card-title-modern">
                                            <i class="bi bi-calendar-check"></i>
                                            Schedule Requests
                                        </h4>
                                        <div class="d-flex gap-2">
                                            <select class="form-select form-select-sm" id="scheduleDateFilter" style="width: auto;">
                                                <option value="today">Today</option>
                                                <option value="all">All Time</option>
                                            </select>
                                            <select class="form-select form-select-sm" id="scheduleStatusFilter" style="width: auto;">
                                                <option value="all">All Status</option>
                                                <option value="pending">Pending</option>
                                                <option value="approved">Approved</option>
                                                <option value="rejected">Rejected</option>
                                                <option value="cancelled">Cancelled</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body-modern">
                                    <div id="scheduleRequestsList">
                                        <!-- Content will be loaded here -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Monthly Reports Section -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <h3 class="h5 mb-0">Monthly Reports</h3>
                            <select class="form-select form-select-sm" id="monthSelector" style="width: auto;">
                                <?php foreach ($available_months as $month): ?>
                                    <?php
                                    $month_date = DateTime::createFromFormat('Y-m', $month->month);
                                    $month_label = $month_date ? $month_date->format('F Y') : $month->month;
                                    $selected = $month->month === date('Y-m') ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo $month->month; ?>" <?php echo $selected; ?>>
                                        <?php echo $month_label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="btn-group">
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-file-earmark-pdf"></i> Export PDF
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" id="exportDocumentReportBtn">
                                    <i class="bi bi-file-text"></i> Document Report
                                </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" id="exportScheduleReportBtn">
                                    <i class="bi bi-calendar-check"></i> Schedule Report
                                </a></li>
                               
                            </ul>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Document Requests Monthly Report -->
                        <div class="col-md-6 mb-4">
                            <div class="modern-card">
                                <div class="card-header-modern">
                                    <h4 class="card-title-modern">
                                        <i class="bi bi-file-text"></i>
                                        Document Requests Report
                                    </h4>
                                </div>
                                <div class="card-body-modern">
                                    <!-- Document Stats Summary -->
                                    <div class="row mb-4" id="documentStatsContainer">
                                        <div class="col-4 text-center">
                                            <div class="stats-value text-primary" id="docTotalRequests">0</div>
                                            <div class="stats-label small">Total Requests</div>
                                        </div>
                                        <div class="col-4 text-center">
                                            <div class="stats-value text-success" id="docReleased">0</div>
                                            <div class="stats-label small">Released</div>
                                        </div>
                                        <div class="col-4 text-center">
                                            <div class="stats-value text-warning" id="docTotalPaid">₱0.00</div>
                                            <div class="stats-label small">Total Paid</div>
                                        </div>
                                    </div>

                                    <!-- Document Chart -->
                                    <div class="chart-container mb-3">
                                        <canvas id="documentChart" width="400" height="200"></canvas>
                                    </div>


                                </div>
                            </div>
                        </div>

                        <!-- Schedule Requests Monthly Report -->
                        <div class="col-md-6 mb-4">
                            <div class="modern-card">
                                <div class="card-header-modern">
                                    <h4 class="card-title-modern">
                                        <i class="bi bi-calendar-check"></i>
                                        Schedule Requests Report
                                    </h4>
                                </div>
                                <div class="card-body-modern">
                                    <!-- Schedule Stats Summary -->
                                    <div class="row mb-4" id="scheduleStatsContainer">
                                        <div class="col-4 text-center">
                                            <div class="stats-value text-primary" id="schedTotalRequests">0</div>
                                            <div class="stats-label small">Total Requests</div>
                                        </div>
                                        <div class="col-4 text-center">
                                            <div class="stats-value text-success" id="schedApproved">0</div>
                                            <div class="stats-label small">Approved</div>
                                        </div>
                                        <div class="col-4 text-center">
                                            <div class="stats-value text-info" id="schedApprovalRate">0%</div>
                                            <div class="stats-label small">Approval Rate</div>
                                        </div>
                                    </div>

                                    <!-- Schedule Chart -->
                                    <div class="chart-container mb-3">
                                        <canvas id="scheduleChart" width="400" height="200"></canvas>
                                    </div>


                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Quick Actions (Residents Only) -->
                <div class="mb-4">
                    <h3 class="h5 mb-3">Quick Actions</h3>
                    <div class="quick-actions">
                        <a href="documents.php" class="action-card">
                            <div class="action-icon">
                                <i class="bi bi-file-plus"></i>
                            </div>
                            <div class="action-title">Request Document</div>
                        </a>

                        <a href="announcements.php" class="action-card">
                            <div class="action-icon">
                                <i class="bi bi-megaphone"></i>
                            </div>
                            <div class="action-title">View Announcements</div>
                        </a>

                        <a href="profile.php" class="action-card">
                            <div class="action-icon">
                                <i class="bi bi-person-gear"></i>
                            </div>
                            <div class="action-title">Update Profile</div>
                        </a>

                        <a href="schedule_request.php" class="action-card">
                            <div class="action-icon">
                                <i class="bi bi-calendar-plus"></i>
                            </div>
                            <div class="action-title">Schedule Request</div>
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Recent Announcements (Full Width) -->
                <div class="mb-4">
                    <div class="modern-card">
                        <div class="card-header-modern">
                            <h3 class="card-title-modern">
                                <i class="bi bi-megaphone"></i>
                                Recent Announcements
                            </h3>
                        </div>
                        <div class="card-body-modern">
                            <?php if (!empty($recent_announcements)): ?>
                                <?php foreach ($recent_announcements as $announcement): ?>
                                <div class="d-flex align-items-start gap-3 mb-3 pb-3 border-bottom">
                                    <div class="flex-shrink-0">
                                        <div class="stats-icon primary" style="width: 40px; height: 40px; font-size: 1rem;">
                                            <i class="bi bi-megaphone"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1 fw-semibold"><?php echo htmlspecialchars($announcement->title); ?></h6>
                                        <p class="mb-2 text-muted small">
                                            <?php echo substr(htmlspecialchars($announcement->content), 0, 100) . '...'; ?>
                                        </p>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3"></i>
                                            <?php echo date('M j, Y', strtotime($announcement->created_at)); ?>
                                        </small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <div class="text-center">
                                    <a href="announcements.php" class="btn btn-outline-primary btn-sm">View All Announcements</a>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <div class="stats-icon primary mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                        <i class="bi bi-megaphone"></i>
                                    </div>
                                    <p class="text-muted mb-0">No announcements available.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!isAdmin() && !isStaff()): ?>
                <!-- My Recent Requests (Residents Only) -->
                <div class="mb-4">
                    <div class="modern-card">
                        <div class="card-header-modern">
                            <h3 class="card-title-modern">
                                <i class="bi bi-file-text"></i>
                                My Recent Requests
                            </h3>
                        </div>
                        <div class="card-body-modern">
                            <?php if (!empty($recent_requests)): ?>
                                <?php foreach ($recent_requests as $request): ?>
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="stats-icon success" style="width: 40px; height: 40px; font-size: 1rem;">
                                            <i class="bi bi-file-text"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1 fw-semibold"><?php echo htmlspecialchars($request->document_type); ?></h6>
                                            <small class="text-muted">
                                                <i class="bi bi-calendar3"></i>
                                                <?php echo date('M j, Y', strtotime($request->request_date)); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill bg-<?php
                                        echo $request->status === 'pending' ? 'warning' :
                                            ($request->status === 'ready' ? 'success' :
                                            ($request->status === 'processing' ? 'info' : 'secondary'));
                                    ?>">
                                        <?php echo ucfirst($request->status); ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                                <div class="text-center">
                                    <a href="documents.php" class="btn btn-outline-success btn-sm">View All Requests</a>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <div class="stats-icon success mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                        <i class="bi bi-file-text"></i>
                                    </div>
                                    <p class="text-muted mb-3">No document requests yet.</p>
                                    <a href="documents.php" class="btn btn-primary btn-sm">Request Document</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- jsPDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>

    <?php if (isAdmin() || isStaff()): ?>
    <script>
        // Data for filtering
        const todayDocumentRequests = <?php echo json_encode($today_document_requests ?? []); ?>;
        const allDocumentRequests = <?php echo json_encode($all_document_requests ?? []); ?>;
        const todayScheduleRequests = <?php echo json_encode($today_schedule_requests ?? []); ?>;
        const allScheduleRequests = <?php echo json_encode($all_schedule_requests ?? []); ?>;

        // Monthly report data
        const allMonthlyDocumentStats = <?php echo json_encode($all_monthly_document_stats ?? []); ?>;
        const allMonthlyScheduleStats = <?php echo json_encode($all_monthly_schedule_stats ?? []); ?>;
        const documentChartData = <?php echo json_encode($document_chart_data ?? []); ?>;
        const scheduleChartData = <?php echo json_encode($schedule_chart_data ?? []); ?>;

        // Chart instances
        let documentChart = null;
        let scheduleChart = null;

        // Function to render document requests
        function renderDocumentRequests(requests) {
            const container = document.getElementById('documentRequestsList');

            if (requests.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-4">
                        <div class="stats-icon warning mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                            <i class="bi bi-file-text"></i>
                        </div>
                        <p class="text-muted mb-0">No document requests found.</p>
                    </div>
                `;
                return;
            }

            let html = '';
            requests.forEach(request => {
                const statusClass = request.status === 'pending' ? 'warning' :
                                  (request.status === 'processing' ? 'info' :
                                  (request.status === 'released' ? 'success' : 'secondary'));

                html += `
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stats-icon ${statusClass}" style="width: 40px; height: 40px; font-size: 1rem;">
                                <i class="bi bi-file-text"></i>
                            </div>
                            <div>
                                <h6 class="mb-1 fw-semibold">${request.document_type}</h6>
                                <small class="text-muted">
                                    <i class="bi bi-person"></i> ${request.requester_name}
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="bi bi-calendar3"></i>
                                    ${new Date(request.request_date).toLocaleDateString('en-US', {
                                        year: 'numeric', month: 'short', day: 'numeric'
                                    })}
                                </small>
                            </div>
                        </div>
                        <span class="badge rounded-pill bg-${statusClass}">
                            ${request.status.charAt(0).toUpperCase() + request.status.slice(1)}
                        </span>
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        // Function to render schedule requests
        function renderScheduleRequests(requests) {
            const container = document.getElementById('scheduleRequestsList');

            if (requests.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-4">
                        <div class="stats-icon warning mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <p class="text-muted mb-0">No schedule requests found.</p>
                    </div>
                `;
                return;
            }

            let html = '';
            requests.forEach(request => {
                const statusClass = request.status === 'pending' ? 'warning' :
                                  (request.status === 'approved' ? 'success' :
                                  (request.status === 'rejected' ? 'danger' : 'secondary'));

                html += `
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stats-icon ${statusClass}" style="width: 40px; height: 40px; font-size: 1rem;">
                                <i class="bi bi-calendar-check"></i>
                            </div>
                            <div>
                                <h6 class="mb-1 fw-semibold">${request.venue}</h6>
                                <small class="text-muted">
                                    <i class="bi bi-person"></i> ${request.requester_name}
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="bi bi-calendar3"></i>
                                    ${new Date(request.start_date).toLocaleDateString('en-US', {
                                        year: 'numeric', month: 'short', day: 'numeric'
                                    })}
                                </small>
                            </div>
                        </div>
                        <span class="badge rounded-pill bg-${statusClass}">
                            ${request.status.charAt(0).toUpperCase() + request.status.slice(1)}
                        </span>
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        // Filter functions
        function filterDocumentRequests() {
            const dateFilter = document.getElementById('documentDateFilter').value;
            const statusFilter = document.getElementById('documentStatusFilter').value;

            let requests = dateFilter === 'today' ? todayDocumentRequests : allDocumentRequests;

            if (statusFilter !== 'all') {
                requests = requests.filter(request => request.status === statusFilter);
            }

            renderDocumentRequests(requests);
        }

        function filterScheduleRequests() {
            const dateFilter = document.getElementById('scheduleDateFilter').value;
            const statusFilter = document.getElementById('scheduleStatusFilter').value;

            let requests = dateFilter === 'today' ? todayScheduleRequests : allScheduleRequests;

            if (statusFilter !== 'all') {
                requests = requests.filter(request => request.status === statusFilter);
            }

            renderScheduleRequests(requests);
        }

        // Get data for selected month
        function getMonthlyData(selectedMonth) {
            const documentStats = allMonthlyDocumentStats.filter(stat => stat.month === selectedMonth);
            const scheduleStats = allMonthlyScheduleStats.filter(stat => stat.month === selectedMonth);

            return { documentStats, scheduleStats };
        }

        // Update monthly reports based on selected month
        function updateMonthlyReports(selectedMonth) {
            const { documentStats, scheduleStats } = getMonthlyData(selectedMonth);

            // Update document stats
            let docTotal = 0, docReleased = 0, docTotalAmount = 0;
            documentStats.forEach(stat => {
                docTotal += parseInt(stat.count);
                if (stat.status === 'released') {
                    docReleased = parseInt(stat.count);
                    docTotalAmount = parseFloat(stat.total_amount || 0);
                }
            });

            document.getElementById('docTotalRequests').textContent = docTotal;
            document.getElementById('docReleased').textContent = docReleased;
            document.getElementById('docTotalPaid').textContent = '₱' + docTotalAmount.toFixed(2);

            // Update schedule stats
            let schedTotal = 0, schedApproved = 0;
            scheduleStats.forEach(stat => {
                schedTotal += parseInt(stat.count);
                if (stat.status === 'approved') {
                    schedApproved = parseInt(stat.count);
                }
            });

            const approvalRate = schedTotal > 0 ? ((schedApproved / schedTotal) * 100).toFixed(1) : 0;
            document.getElementById('schedTotalRequests').textContent = schedTotal;
            document.getElementById('schedApproved').textContent = schedApproved;
            document.getElementById('schedApprovalRate').textContent = approvalRate + '%';



            // Update charts
            updateCharts(documentStats, scheduleStats);
        }





        // Update charts
        function updateCharts(documentStats, scheduleStats) {
            // Destroy existing charts
            if (documentChart) {
                documentChart.destroy();
            }
            if (scheduleChart) {
                scheduleChart.destroy();
            }

            // Document Chart
            const docCtx = document.getElementById('documentChart').getContext('2d');
            const docLabels = [];
            const docData = [];
            const docColors = [];

            documentStats.forEach(stat => {
                docLabels.push(stat.status.charAt(0).toUpperCase() + stat.status.slice(1));
                docData.push(parseInt(stat.count));

                switch(stat.status) {
                    case 'pending': docColors.push('#ffc107'); break;
                    case 'processing': docColors.push('#17a2b8'); break;
                    case 'released': docColors.push('#28a745'); break;
                    default: docColors.push('#6c757d');
                }
            });

            documentChart = new Chart(docCtx, {
                type: 'doughnut',
                data: {
                    labels: docLabels,
                    datasets: [{
                        data: docData,
                        backgroundColor: docColors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });

            // Schedule Chart
            const schedCtx = document.getElementById('scheduleChart').getContext('2d');
            const schedLabels = [];
            const schedData = [];
            const schedColors = [];

            scheduleStats.forEach(stat => {
                schedLabels.push(stat.status.charAt(0).toUpperCase() + stat.status.slice(1));
                schedData.push(parseInt(stat.count));

                switch(stat.status) {
                    case 'pending': schedColors.push('#ffc107'); break;
                    case 'approved': schedColors.push('#28a745'); break;
                    case 'rejected': schedColors.push('#dc3545'); break;
                    case 'cancelled': schedColors.push('#6c757d'); break;
                    default: schedColors.push('#17a2b8');
                }
            });

            scheduleChart = new Chart(schedCtx, {
                type: 'doughnut',
                data: {
                    labels: schedLabels,
                    datasets: [{
                        data: schedData,
                        backgroundColor: schedColors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });
        }

        // Helper function to add PDF header
        function addPDFHeader(doc, title, selectedMonth) {
            const monthDate = new Date(selectedMonth + '-01');
            const monthLabel = monthDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long' });

            // Header background
            doc.setFillColor(52, 58, 64);
            doc.rect(0, 0, 210, 35, 'F');

            // Title
            doc.setTextColor(255, 255, 255);
            doc.setFontSize(18);
            doc.setFont('helvetica', 'bold');
            doc.text(title, 20, 15);

            // Month and date
            doc.setFontSize(12);
            doc.setFont('helvetica', 'normal');
            doc.text(`Report Period: ${monthLabel}`, 20, 25);
            doc.text(`Generated: ${new Date().toLocaleDateString('en-US', {
                year: 'numeric', month: 'long', day: 'numeric',
                hour: '2-digit', minute: '2-digit'
            })}`, 20, 32);

            // Reset text color
            doc.setTextColor(0, 0, 0);

            return 45; // Return starting Y position for content
        }

        // Helper function to add section header
        function addSectionHeader(doc, title, yPos) {
            doc.setFillColor(248, 249, 250);
            doc.rect(15, yPos - 5, 180, 12, 'F');
            doc.setFontSize(14);
            doc.setFont('helvetica', 'bold');
            doc.text(title, 20, yPos + 2);
            doc.setFont('helvetica', 'normal');
            return yPos + 15;
        }

        // Export Document Report
        function exportDocumentReport() {
            const selectedMonth = document.getElementById('monthSelector').value;
            const { documentStats } = getMonthlyData(selectedMonth);

            const monthDate = new Date(selectedMonth + '-01');
            const monthLabel = monthDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long' });

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            // Add header
            let yPos = addPDFHeader(doc, 'Document Requests Report', selectedMonth);

            // Calculate statistics
            let docTotal = 0, docPending = 0, docProcessing = 0, docReleased = 0, docTotalAmount = 0;
            documentStats.forEach(stat => {
                const count = parseInt(stat.count);
                docTotal += count;
                switch(stat.status) {
                    case 'pending': docPending = count; break;
                    case 'processing': docProcessing = count; break;
                    case 'released':
                        docReleased = count;
                        docTotalAmount = parseFloat(stat.total_amount || 0);
                        break;
                }
            });

            // Summary Section
            yPos = addSectionHeader(doc, 'Executive Summary', yPos);
            doc.setFontSize(11);
            doc.text(`Total document requests received in ${monthLabel}: ${docTotal}`, 20, yPos);
            yPos += 7;
            doc.text(`Documents successfully released: ${docReleased} (${docTotal > 0 ? ((docReleased/docTotal)*100).toFixed(1) : 0}%)`, 20, yPos);
            yPos += 7;
            doc.text(`Total revenue generated: P${docTotalAmount.toFixed(2)}`, 20, yPos);
            yPos += 15;

            // Statistics Table
            yPos = addSectionHeader(doc, 'Detailed Statistics', yPos);

            // Table headers
            doc.setFillColor(233, 236, 239);
            doc.rect(20, yPos, 160, 8, 'F');
            doc.setFontSize(10);
            doc.setFont('helvetica', 'bold');
            doc.text('Status', 25, yPos + 5);
            doc.text('Count', 80, yPos + 5);
            doc.text('Percentage', 120, yPos + 5);
            doc.text('Amount (P)', 150, yPos + 5);
            yPos += 8;

            // Table rows
            doc.setFont('helvetica', 'normal');
            const statuses = [
                { name: 'Pending', count: docPending, color: [255, 193, 7] },
                { name: 'Processing', count: docProcessing, color: [23, 162, 184] },
                { name: 'Released', count: docReleased, color: [40, 167, 69], amount: docTotalAmount }
            ];

            statuses.forEach((status, index) => {
                if (status.count > 0) {
                    // Status indicator
                    doc.setFillColor(status.color[0], status.color[1], status.color[2]);
                    doc.circle(22, yPos + 3, 2, 'F');

                    doc.setTextColor(0, 0, 0);
                    doc.text(status.name, 25, yPos + 5);
                    doc.text(status.count.toString(), 80, yPos + 5);
                    doc.text(`${docTotal > 0 ? ((status.count/docTotal)*100).toFixed(1) : 0}%`, 120, yPos + 5);
                    doc.text(status.amount ? status.amount.toFixed(2) : '0.00', 150, yPos + 5);
                    yPos += 8;
                }
            });

            yPos += 10;

            // Footer
            doc.setFontSize(8);
            doc.setTextColor(128, 128, 128);
            doc.text('E-Barangay Management System - Document Requests Report', 20, 285);
            doc.text(`Page 1 of 1`, 170, 285);

            // Save the PDF
            doc.save(`Document_Report_${selectedMonth}.pdf`);
        }

        // Export Schedule Report
        function exportScheduleReport() {
            const selectedMonth = document.getElementById('monthSelector').value;
            const { scheduleStats } = getMonthlyData(selectedMonth);

            const monthDate = new Date(selectedMonth + '-01');
            const monthLabel = monthDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long' });

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            // Add header
            let yPos = addPDFHeader(doc, 'Schedule Requests Report', selectedMonth);

            // Calculate statistics
            let schedTotal = 0, schedPending = 0, schedApproved = 0, schedRejected = 0, schedCancelled = 0;
            scheduleStats.forEach(stat => {
                const count = parseInt(stat.count);
                schedTotal += count;
                switch(stat.status) {
                    case 'pending': schedPending = count; break;
                    case 'approved': schedApproved = count; break;
                    case 'rejected': schedRejected = count; break;
                    case 'cancelled': schedCancelled = count; break;
                }
            });

            const approvalRate = schedTotal > 0 ? ((schedApproved / schedTotal) * 100).toFixed(1) : 0;
            const rejectionRate = schedTotal > 0 ? ((schedRejected / schedTotal) * 100).toFixed(1) : 0;

            // Summary Section
            yPos = addSectionHeader(doc, 'Executive Summary', yPos);
            doc.setFontSize(11);
            doc.text(`Total schedule requests received in ${monthLabel}: ${schedTotal}`, 20, yPos);
            yPos += 7;
            doc.text(`Requests approved: ${schedApproved} (${approvalRate}%)`, 20, yPos);
            yPos += 7;
            doc.text(`Requests rejected: ${schedRejected} (${rejectionRate}%)`, 20, yPos);
            yPos += 7;
            doc.text(`Pending requests: ${schedPending}`, 20, yPos);
            yPos += 15;

            // Statistics Table
            yPos = addSectionHeader(doc, 'Detailed Statistics', yPos);

            // Table headers
            doc.setFillColor(233, 236, 239);
            doc.rect(20, yPos, 120, 8, 'F');
            doc.setFontSize(10);
            doc.setFont('helvetica', 'bold');
            doc.text('Status', 25, yPos + 5);
            doc.text('Count', 80, yPos + 5);
            doc.text('Percentage', 120, yPos + 5);
            yPos += 8;

            // Table rows
            doc.setFont('helvetica', 'normal');
            const statuses = [
                { name: 'Pending', count: schedPending, color: [255, 193, 7] },
                { name: 'Approved', count: schedApproved, color: [40, 167, 69] },
                { name: 'Rejected', count: schedRejected, color: [220, 53, 69] },
                { name: 'Cancelled', count: schedCancelled, color: [108, 117, 125] }
            ];

            statuses.forEach((status, index) => {
                if (status.count > 0) {
                    // Status indicator
                    doc.setFillColor(status.color[0], status.color[1], status.color[2]);
                    doc.circle(22, yPos + 3, 2, 'F');

                    doc.setTextColor(0, 0, 0);
                    doc.text(status.name, 25, yPos + 5);
                    doc.text(status.count.toString(), 80, yPos + 5);
                    doc.text(`${schedTotal > 0 ? ((status.count/schedTotal)*100).toFixed(1) : 0}%`, 120, yPos + 5);
                    yPos += 8;
                }
            });

            yPos += 10;

            // Footer
            doc.setFontSize(8);
            doc.setTextColor(128, 128, 128);
            doc.text('E-Barangay Management System - Schedule Requests Report', 20, 285);
            doc.text(`Page 1 of 1`, 170, 285);

            // Save the PDF
            doc.save(`Schedule_Report_${selectedMonth}.pdf`);
        }

        // Export Both Reports
        function exportBothReports() {
            exportDocumentReport();
            setTimeout(() => {
                exportScheduleReport();
            }, 500);
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Initial load
            filterDocumentRequests();
            filterScheduleRequests();

            // Load initial monthly report (current month)
            const currentMonth = document.getElementById('monthSelector').value;
            updateMonthlyReports(currentMonth);

            // Filter event listeners
            document.getElementById('documentDateFilter').addEventListener('change', filterDocumentRequests);
            document.getElementById('documentStatusFilter').addEventListener('change', filterDocumentRequests);
            document.getElementById('scheduleDateFilter').addEventListener('change', filterScheduleRequests);
            document.getElementById('scheduleStatusFilter').addEventListener('change', filterScheduleRequests);

            // Month selector event listener
            document.getElementById('monthSelector').addEventListener('change', function() {
                const selectedMonth = this.value;
                updateMonthlyReports(selectedMonth);
            });

            // PDF export event listeners
            document.getElementById('exportDocumentReportBtn').addEventListener('click', function(e) {
                e.preventDefault();
                exportDocumentReport();
            });

            document.getElementById('exportScheduleReportBtn').addEventListener('click', function(e) {
                e.preventDefault();
                exportScheduleReport();
            });

            document.getElementById('exportBothReportsBtn').addEventListener('click', function(e) {
                e.preventDefault();
                exportBothReports();
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
