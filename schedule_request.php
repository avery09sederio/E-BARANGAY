<?php
$page_title = "Schedule Request";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $venue = trim($_POST['venue'] ?? '');
    $event_type = trim($_POST['event_type'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $participants = (int)($_POST['participants'] ?? 0);
    $purpose = trim($_POST['purpose'] ?? '');
    
    // Validate input
    $errors = [];
    
    if (empty($venue)) {
        $errors[] = 'Venue is required.';
    }
    
    if (empty($event_type)) {
        $errors[] = 'Event type is required.';
    }
    
    if (empty($start_date)) {
        $errors[] = 'Start date is required.';
    }
    
    if (empty($end_date)) {
        $errors[] = 'End date is required.';
    }
    
    if (empty($start_time)) {
        $errors[] = 'Start time is required.';
    }
    
    if (empty($end_time)) {
        $errors[] = 'End time is required.';
    }
    
    if ($participants <= 0) {
        $errors[] = 'Number of participants must be greater than 0.';
    }
    
    if (empty($purpose)) {
        $errors[] = 'Purpose/Description is required.';
    }
    
    // Date validation
    if (!empty($start_date) && !empty($end_date)) {
        $start_date_obj = new DateTime($start_date);
        $end_date_obj = new DateTime($end_date);
        $today = new DateTime('today'); // Use 'today' to get date without time

        if ($start_date_obj < $today) {
            $errors[] = 'Start date cannot be in the past.';
        }

        if ($end_date_obj < $start_date_obj) {
            $errors[] = 'End date cannot be before start date.';
        }
    }

    // Venue availability validation
    if (!empty($venue) && !empty($start_date) && !empty($end_date)) {
        $start_date_obj = new DateTime($start_date);
        $end_date_obj = new DateTime($end_date);

        // Check each date in the range
        $current_date = clone $start_date_obj;
        while ($current_date <= $end_date_obj) {
            $day_of_week = (int)$current_date->format('N'); // 1 = Monday, 7 = Sunday

            if ($venue === 'Barangay Hall Extension') {
                // Barangay Hall Extension: Monday to Friday only (1-5)
                if ($day_of_week > 5) { // Saturday (6) or Sunday (7)
                    $day_name = $current_date->format('l'); // Full day name
                    $date_formatted = $current_date->format('M j, Y');
                    $errors[] = "Barangay Hall Extension is not available on {$day_name} ({$date_formatted}). It's only available Monday to Friday.";
                    break; // Stop checking once we find an invalid day
                }
            }
            // Basketball Court is available Monday to Sunday (no restrictions)

            $current_date->add(new DateInterval('P1D')); // Add 1 day
        }
    }

    // Time validation (only check if dates are the same)
    if (!empty($start_time) && !empty($end_time)) {
        // Convert times to comparable format
        $start_time_obj = DateTime::createFromFormat('H:i', $start_time);
        $end_time_obj = DateTime::createFromFormat('H:i', $end_time);

        if ($start_time_obj && $end_time_obj) {
            // If it's the same date, check if end time is after start time
            if ($start_date === $end_date && $end_time_obj <= $start_time_obj) {
                $errors[] = 'End time must be after start time.';
            }
        }
    }

    // Booking conflict validation - check if venue is already booked for the requested time
    if (!empty($venue) && !empty($start_date) && !empty($end_date) && !empty($start_time) && !empty($end_time)) {
        try {
            $db = new Database();

            // Check for overlapping bookings (pending and approved) for the same venue
            $db->query('SELECT id,
                               CONCAT(u.first_name, " ", u.last_name) as requester_name,
                               start_date, end_date, start_time, end_time, event_type, status
                        FROM schedule_requests sr
                        LEFT JOIN users u ON sr.user_id = u.id
                        WHERE sr.venue = :venue
                        AND sr.status IN ("pending", "approved")
                        AND (sr.deleted_by_resident IS NULL OR sr.deleted_by_resident = 0)
                        AND (sr.cancellation_status IS NULL OR sr.cancellation_status != "approved")
                        AND (
                            -- Check for date range overlap
                            (sr.start_date <= :end_date AND sr.end_date >= :start_date)
                        )');

            $db->bind(':venue', $venue);
            $db->bind(':start_date', $start_date);
            $db->bind(':end_date', $end_date);

            $conflicting_bookings = $db->resultset();

            if (!empty($conflicting_bookings)) {
                foreach ($conflicting_bookings as $booking) {
                    // Check for time overlap within the date range
                    $booking_start = new DateTime($booking->start_date . ' ' . $booking->start_time);
                    $booking_end = new DateTime($booking->end_date . ' ' . $booking->end_time);
                    $request_start = new DateTime($start_date . ' ' . $start_time);
                    $request_end = new DateTime($end_date . ' ' . $end_time);

                    // Check if there's a time overlap
                    if ($request_start < $booking_end && $request_end > $booking_start) {
                        $conflict_date = date('M j, Y', strtotime($booking->start_date));
                        $conflict_time = date('g:i A', strtotime($booking->start_time)) . ' - ' . date('g:i A', strtotime($booking->end_time));

                        if ($booking->start_date !== $booking->end_date) {
                            $conflict_date .= ' - ' . date('M j, Y', strtotime($booking->end_date));
                        }

                        $status_text = $booking->status === 'approved' ? 'approved' : 'pending approval';
                        $errors[] = "The venue '{$venue}' is already booked on {$conflict_date} from {$conflict_time} by {$booking->requester_name} for {$booking->event_type} ({$status_text}). Please choose a different time or date.";
                        break; // Stop checking once we find a conflict
                    }
                }
            }

        } catch (Exception $e) {
            error_log('Booking conflict check error: ' . $e->getMessage());
            // Don't add error here to avoid blocking legitimate requests due to database issues
        }
    }

    if (empty($errors)) {
        try {
            $db = new Database();
            
            // Insert schedule request
            $db->query('INSERT INTO schedule_requests (user_id, venue, event_type, start_date, end_date, start_time, end_time, participants, purpose) 
                        VALUES (:user_id, :venue, :event_type, :start_date, :end_date, :start_time, :end_time, :participants, :purpose)');
            
            $db->bind(':user_id', $current_user['id']);
            $db->bind(':venue', $venue);
            $db->bind(':event_type', $event_type);
            $db->bind(':start_date', $start_date);
            $db->bind(':end_date', $end_date);
            $db->bind(':start_time', $start_time);
            $db->bind(':end_time', $end_time);
            $db->bind(':participants', $participants);
            $db->bind(':purpose', $purpose);
            
            if ($db->execute()) {
                setFlashMessage('success', 'Schedule request submitted successfully! Please wait for admin approval.');
                header('Location: schedule_request.php');
                exit();
            } else {
                throw new Exception('Failed to submit schedule request.');
            }
            
        } catch (Exception $e) {
            error_log('Schedule request error: ' . $e->getMessage());
            setFlashMessage('danger', 'An error occurred while submitting your request. Please try again.');
        }
    } else {
        setFlashMessage('danger', implode('<br>', $errors));
    }
}

try {
    $db = new Database();

    if (isAdmin() || isStaff()) {
        // Admin/Staff: Get all schedule requests with user information (including deleted by residents)
        $db->query('SELECT sr.*,
                           CONCAT(u.first_name, " ", u.last_name) as requester_name,
                           u.email as requester_email,
                           CONCAT(admin.first_name, " ", admin.last_name) as reviewed_by_name
                    FROM schedule_requests sr
                    LEFT JOIN users u ON sr.user_id = u.id
                    LEFT JOIN users admin ON sr.reviewed_by = admin.id
                    ORDER BY sr.created_at DESC');
        $all_requests = $db->resultset();

        // Get statistics for admin
        $db->query('SELECT
                        COUNT(*) as total,
                        SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved,
                        SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected
                    FROM schedule_requests');
        $stats = $db->single();
    }

    // Get user's own schedule requests (for both admin and residents)
    if (isAdmin() || isStaff()) {
        // Admins see all their requests (including those deleted by residents if they made any)
        $db->query('SELECT sr.*,
                           CONCAT(u.first_name, " ", u.last_name) as reviewed_by_name
                    FROM schedule_requests sr
                    LEFT JOIN users u ON sr.reviewed_by = u.id
                    WHERE sr.user_id = :user_id
                    ORDER BY sr.created_at DESC');
    } else {
        // Residents only see their non-deleted requests
        $db->query('SELECT sr.*,
                           CONCAT(u.first_name, " ", u.last_name) as reviewed_by_name
                    FROM schedule_requests sr
                    LEFT JOIN users u ON sr.reviewed_by = u.id
                    WHERE sr.user_id = :user_id
                    AND (sr.deleted_by_resident IS NULL OR sr.deleted_by_resident = 0)
                    ORDER BY sr.created_at DESC');
    }
    $db->bind(':user_id', $current_user['id']);
    $requests = $db->resultset();

    // Mark schedule requests as viewed for residents (when they visit the page)
    if (!isAdmin() && !isStaff() && !empty($requests)) {
        try {
            // Check if schedule_request_views table exists
            $db->query("SHOW TABLES LIKE 'schedule_request_views'");
            $views_table_exists = $db->single();

            if ($views_table_exists) {
                foreach ($requests as $request) {
                    $should_mark_viewed = false;

                    // Mark as viewed if status has been updated (approved, rejected, cancelled)
                    if (in_array($request->status, ['approved', 'rejected', 'cancelled'])) {
                        $should_mark_viewed = true;
                    }

                    // Mark as viewed if cancellation status has been updated (approved, denied)
                    if (isset($request->cancellation_requested) && $request->cancellation_requested == 1
                        && isset($request->cancellation_status) && in_array($request->cancellation_status, ['approved', 'denied'])) {
                        $should_mark_viewed = true;
                    }

                    if ($should_mark_viewed) {
                        // Insert or update the view record
                        $db->query('INSERT INTO schedule_request_views (user_id, request_id, last_viewed_at)
                                   VALUES (:user_id, :request_id, NOW())
                                   ON DUPLICATE KEY UPDATE last_viewed_at = NOW()');
                        $db->bind(':user_id', $current_user['id']);
                        $db->bind(':request_id', $request->id);
                        $db->execute();
                    }
                }
            }
        } catch (Exception $e) {
            // Silently handle errors - don't break the page
            error_log('Schedule request views error: ' . $e->getMessage());
        }
    }

} catch (Exception $e) {
    error_log('Schedule requests fetch error: ' . $e->getMessage());
    $requests = [];
    $all_requests = [];
    $stats = (object)['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
}

// Get flash message
$flash = getFlashMessage();

// Define venues and event types
$venues = [
    'Basketball Court',
    'Barangay Hall Extension'
];

$event_types = [
    'Meeting',
    'Workshop/Training',
    'Community Event',
    'Sports Activity',
    'Cultural Event',
    'Birthday Party',
    'Wedding Reception',
    'Other'
];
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

    <!-- SweetAlert Button Spacing Fix -->
    <style>
        .swal2-actions {
            gap: 15px !important;
            justify-content: center !important;
        }
        .swal2-confirm {
            margin-right: 15px !important;
        }
        .swal2-cancel {
            margin-left: 0 !important;
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php
        $current_page = 'schedule_request.php';
        include 'includes/sidebar.php';
        ?>
        
        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <h1 class="page-title"><?php echo (isAdmin() || isStaff()) ? 'Schedule Management' : 'Schedule Request'; ?></h1>
                </div>
                
                <div class="header-right">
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

            <!-- Schedule Request Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Barangay Hours Warning (Residents Only) -->
                <?php if (!isAdmin() && !isStaff()): ?>
                <?php
                // Get current time and day
                $current_time = date('H:i');
                $current_day = date('w'); // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
                $show_warning = false;
                $warning_message = '';
                $warning_type = 'warning';

                // Check if it's weekend (Saturday = 6, Sunday = 0)
                if ($current_day == 0 || $current_day == 6) {
                    $show_warning = true;
                    $warning_message = 'The barangay office is closed on weekends (Saturday and Sunday). You can still submit your schedule request, but it will be processed on the next working day. Please check the status of your request regularly.';
                }
                // Check if it's weekday after 5:00 PM
                elseif ($current_time >= '17:00') {
                    $show_warning = true;
                    $warning_message = 'The barangay office is closed after 5:00 PM on weekdays. You can still submit your schedule request, but it will be entertained tomorrow. Please check the status of your request regularly.';
                }
                ?>

                <?php if ($show_warning): ?>
                <div class="alert alert-<?php echo $warning_type; ?> alert-dismissible fade show" role="alert">
                    <i class="bi bi-clock-history me-2"></i>
                    <strong>Office Hours Notice:</strong> <?php echo $warning_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                <?php endif; ?>

                <?php if (isAdmin() || isStaff()): ?>

                <!-- Admin Requests Table -->
                <div class="modern-card mb-4">
                    <div class="card-header-modern">
                        <h3 class="card-title-modern">
                            <i class="bi bi-list-ul"></i>
                            All Schedule Requests
                        </h3>
                    </div>
                    <div class="card-body-modern">
                        <?php if (!empty($all_requests)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Requester</th>
                                        <th>Event Details</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_requests as $request): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($request->requester_name); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($request->requester_email); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($request->venue); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <i class="bi bi-tag"></i> <?php echo htmlspecialchars($request->event_type); ?>
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <i class="bi bi-people"></i> <?php echo $request->participants; ?> participants
                                            </small>
                                        </td>
                                        <td>
                                            <small>
                                                <i class="bi bi-calendar"></i>
                                                <?php echo date('M j, Y', strtotime($request->start_date)); ?>
                                                <?php if ($request->start_date !== $request->end_date): ?>
                                                - <?php echo date('M j, Y', strtotime($request->end_date)); ?>
                                                <?php endif; ?>
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <i class="bi bi-clock"></i>
                                                <?php echo date('g:i A', strtotime($request->start_time)); ?> -
                                                <?php echo date('g:i A', strtotime($request->end_time)); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php
                                                echo $request->status === 'approved' ? 'success' :
                                                    ($request->status === 'rejected' ? 'danger' :
                                                    ($request->status === 'cancelled' ? 'secondary' : 'warning'));
                                            ?>">
                                                <?php echo ucfirst($request->status); ?>
                                            </span>
                                            <?php if (isset($request->deleted_by_resident) && $request->deleted_by_resident == 1): ?>
                                            <br>
                                            <small class="badge bg-secondary mt-1">
                                                <i class="bi bi-trash"></i> Deleted by Resident
                                            </small>
                                            <?php endif; ?>

                                            <?php if (isset($request->cancellation_requested) && $request->cancellation_requested == 1): ?>
                                            <br>
                                            <small class="badge bg-warning mt-1">
                                                <i class="bi bi-exclamation-triangle"></i>
                                                Cancellation <?php echo ucfirst($request->cancellation_status ?? 'pending'); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($request->status !== 'pending' && !empty($request->reviewed_by_name)): ?>
                                            <br>
                                            <small class="text-muted">
                                                by <?php echo htmlspecialchars($request->reviewed_by_name); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons-group" style="display: flex; gap: 0.5rem; justify-content: center; align-items: center;">
                                                <!-- View button (always available) -->
                                                <button class="btn-action btn-action-view view-btn"
                                                        data-request-id="<?php echo $request->id; ?>"
                                                        title="View Details"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-eye-fill"></i>
                                                </button>

                                                <?php if (isset($request->deleted_by_resident) && $request->deleted_by_resident == 1): ?>
                                                <!-- For deleted requests: only show delete button -->
                                                <button class="btn-action btn-action-delete admin-delete-btn"
                                                        data-request-id="<?php echo $request->id; ?>"
                                                        data-request-venue="<?php echo htmlspecialchars($request->venue); ?>"
                                                        title="Permanently Delete"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>

                                                <?php elseif (isset($request->cancellation_requested) && $request->cancellation_requested == 1 && $request->cancellation_status === 'pending'): ?>
                                                <!-- For cancellation requests: show approve/deny cancellation buttons -->
                                                <button class="btn-action btn-action-approve-cancel approve-cancel-btn"
                                                        data-request-id="<?php echo $request->id; ?>"
                                                        title="Approve Cancellation"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </button>

                                                <button class="btn-action btn-action-deny-cancel deny-cancel-btn"
                                                        data-request-id="<?php echo $request->id; ?>"
                                                        title="Deny Cancellation"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-x-circle-fill"></i>
                                                </button>

                                                <?php elseif ($request->status === 'pending'): ?>
                                                <!-- For pending requests: show approve/reject buttons -->
                                                <button class="btn-action btn-action-approve approve-btn"
                                                        data-request-id="<?php echo $request->id; ?>"
                                                        title="Approve Request"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </button>

                                                <button class="btn-action btn-action-reject reject-btn"
                                                        data-request-id="<?php echo $request->id; ?>"
                                                        title="Reject Request"
                                                        style="width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white; cursor: pointer; transition: all 0.3s ease;">
                                                    <i class="bi bi-x-circle-fill"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <div class="stats-icon primary mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                <i class="bi bi-calendar-x"></i>
                            </div>
                            <h5>No Schedule Requests</h5>
                            <p class="text-muted">No schedule requests have been submitted yet.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!isAdmin() && !isStaff()): ?>
                <!-- Request History (Residents Only) - Full Width -->
                <div class="modern-card">
                    <div class="card-header-modern">
                        <h3 class="card-title-modern">
                            <i class="bi bi-clock-history"></i>
                            My Schedule Requests
                        </h3>
                    </div>
                    <div class="card-body-modern">
                        <?php if (!empty($requests)): ?>
                        <div class="request-list">
                            <?php foreach ($requests as $request): ?>
                            <div class="request-item mb-3 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($request->venue); ?></h6>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="d-flex flex-column align-items-end gap-1">
                                            <span class="badge bg-<?php
                                                echo $request->status === 'approved' ? 'success' :
                                                    ($request->status === 'rejected' ? 'danger' :
                                                    ($request->status === 'cancelled' ? 'secondary' : 'warning'));
                                            ?>">
                                                <?php echo ucfirst($request->status); ?>
                                            </span>

                                            <?php if (isset($request->cancellation_requested) && $request->cancellation_requested == 1): ?>
                                                <?php if (isset($request->cancellation_status)): ?>
                                                    <?php if ($request->cancellation_status === 'pending'): ?>
                                                    <small class="badge bg-warning">
                                                        <i class="bi bi-clock"></i> Cancellation Pending
                                                    </small>
                                                    <?php elseif ($request->cancellation_status === 'denied'): ?>
                                                    <small class="badge bg-danger">
                                                        <i class="bi bi-x-circle"></i> Cancellation Denied
                                                    </small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Action buttons -->
                                        <div class="action-buttons-group" style="display: flex; gap: 0.25rem;">
                                            <button class="btn-action btn-action-view view-request-btn"
                                                    data-request-id="<?php echo $request->id; ?>"
                                                    title="View Details"
                                                    style="width: 28px; height: 28px; border-radius: 6px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; cursor: pointer; transition: all 0.3s ease; font-size: 0.75rem;">
                                                <i class="bi bi-eye-fill"></i>
                                            </button>

                                            <?php if ($request->status === 'approved' && (!isset($request->cancellation_requested) || $request->cancellation_requested == 0)): ?>
                                            <!-- Cancel button for approved requests (no cancellation requested) -->
                                            <button class="btn-action btn-action-cancel cancel-request-btn"
                                                    data-request-id="<?php echo $request->id; ?>"
                                                    data-request-venue="<?php echo htmlspecialchars($request->venue); ?>"
                                                    title="Request Cancellation"
                                                    style="width: 28px; height: 28px; border-radius: 6px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: white; cursor: pointer; transition: all 0.3s ease; font-size: 0.75rem;">
                                                <i class="bi bi-x-circle-fill"></i>
                                            </button>
                                            <?php elseif ($request->status === 'approved' && isset($request->cancellation_requested) && $request->cancellation_requested == 1 && isset($request->cancellation_status) && $request->cancellation_status === 'denied'): ?>
                                            <!-- Cancel button for approved requests with denied cancellation (can request again) -->
                                            <button class="btn-action btn-action-cancel cancel-request-btn"
                                                    data-request-id="<?php echo $request->id; ?>"
                                                    data-request-venue="<?php echo htmlspecialchars($request->venue); ?>"
                                                    title="Request Cancellation Again"
                                                    style="width: 28px; height: 28px; border-radius: 6px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: white; cursor: pointer; transition: all 0.3s ease; font-size: 0.75rem;">
                                                <i class="bi bi-x-circle-fill"></i>
                                            </button>
                                            <?php elseif ($request->status === 'cancelled'): ?>
                                            <!-- Delete button for cancelled requests -->
                                            <button class="btn-action btn-action-delete delete-request-btn"
                                                    data-request-id="<?php echo $request->id; ?>"
                                                    data-request-venue="<?php echo htmlspecialchars($request->venue); ?>"
                                                    data-request-status="<?php echo $request->status; ?>"
                                                    title="Delete Request"
                                                    style="width: 28px; height: 28px; border-radius: 6px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%); color: white; cursor: pointer; transition: all 0.3s ease; font-size: 0.75rem;">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                            <?php elseif ($request->status !== 'approved'): ?>
                                            <!-- Delete button for non-approved, non-cancelled requests (pending, rejected) -->
                                            <button class="btn-action btn-action-delete delete-request-btn"
                                                    data-request-id="<?php echo $request->id; ?>"
                                                    data-request-venue="<?php echo htmlspecialchars($request->venue); ?>"
                                                    data-request-status="<?php echo $request->status; ?>"
                                                    title="Delete Request"
                                                    style="width: 28px; height: 28px; border-radius: 6px; border: none; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white; cursor: pointer; transition: all 0.3s ease; font-size: 0.75rem;">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                            <?php endif; ?>
                                            <!-- Note: No action buttons for pending cancellations -->
                                        </div>
                                    </div>
                                </div>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-calendar"></i>
                                    <?php echo date('M j, Y', strtotime($request->start_date)); ?>
                                    <?php if ($request->start_date !== $request->end_date): ?>
                                    - <?php echo date('M j, Y', strtotime($request->end_date)); ?>
                                    <?php endif; ?>
                                </p>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-clock"></i>
                                    <?php echo date('g:i A', strtotime($request->start_time)); ?> -
                                    <?php echo date('g:i A', strtotime($request->end_time)); ?>
                                </p>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-tag"></i>
                                    <?php echo htmlspecialchars($request->event_type); ?>
                                </p>
                                <?php if ($request->status === 'rejected' && !empty($request->admin_notes)): ?>
                                <div class="alert alert-danger alert-permanent mt-2 mb-0">
                                    <strong>Rejection Reason:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($request->admin_notes)); ?>
                                </div>
                                <?php endif; ?>
                                <small class="text-muted">
                                    Submitted: <?php echo date('M j, Y g:i A', strtotime($request->created_at)); ?>
                                </small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <div class="stats-icon secondary mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                <i class="bi bi-calendar-x"></i>
                            </div>
                            <h6>No Requests Yet</h6>
                            <p class="text-muted mb-0">Click the + button to submit your first schedule request.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Floating Action Button (Residents Only) -->
    <?php if (!isAdmin() && !isStaff()): ?>
    <button class="fab-button schedule-fab" id="newScheduleFab" title="New Schedule Request"
            style="position: fixed; bottom: 2rem; right: 2rem; width: 60px; height: 60px;
                   background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
                   border: none; border-radius: 50%; color: white; font-size: 1.5rem;
                   cursor: pointer; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
                   z-index: 1000; display: flex; align-items: center; justify-content: center;">
        <i class="bi bi-calendar-plus"></i>
    </button>
    <?php endif; ?>

    <!-- New Schedule Request Modal -->
    <div class="modal fade" id="newScheduleModal" tabindex="-1" aria-labelledby="newScheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newScheduleModalLabel">
                        <i class="bi bi-calendar-plus"></i>
                        New Schedule Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" class="needs-validation" novalidate id="newScheduleForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modalVenue" class="form-label">
                                    <i class="bi bi-building"></i> Venue
                                </label>
                                <select class="form-select" id="modalVenue" name="venue" required>
                                    <option value="">Select Venue</option>
                                    <?php foreach ($venues as $venue): ?>
                                    <option value="<?php echo htmlspecialchars($venue); ?>"><?php echo htmlspecialchars($venue); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">
                                    Please select a venue.
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="modalEventType" class="form-label">
                                    <i class="bi bi-tag"></i> Event Type
                                </label>
                                <select class="form-select" id="modalEventType" name="event_type" required>
                                    <option value="">Select Event Type</option>
                                    <?php foreach ($event_types as $type): ?>
                                    <option value="<?php echo htmlspecialchars($type); ?>"><?php echo htmlspecialchars($type); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">
                                    Please select an event type.
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modalStartDate" class="form-label">
                                    <i class="bi bi-calendar"></i> Start Date
                                </label>
                                <input type="date" class="form-control" id="modalStartDate" name="start_date" required>
                                <div class="invalid-feedback">
                                    Please select a start date.
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="modalEndDate" class="form-label">
                                    <i class="bi bi-calendar-check"></i> End Date
                                </label>
                                <input type="date" class="form-control" id="modalEndDate" name="end_date" required>
                                <div class="invalid-feedback">
                                    Please select an end date.
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modalStartTime" class="form-label">
                                    <i class="bi bi-clock"></i> Start Time
                                </label>
                                <input type="time" class="form-control" id="modalStartTime" name="start_time" required>
                                <div class="invalid-feedback">
                                    Please select a start time.
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="modalEndTime" class="form-label">
                                    <i class="bi bi-clock-fill"></i> End Time
                                </label>
                                <input type="time" class="form-control" id="modalEndTime" name="end_time" required>
                                <div class="invalid-feedback">
                                    Please select an end time.
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="modalParticipants" class="form-label">
                                <i class="bi bi-people"></i> Number of Participants
                            </label>
                            <input type="number" class="form-control" id="modalParticipants" name="participants" min="1" required>
                            <div class="invalid-feedback">
                                Please enter the number of participants.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="modalPurpose" class="form-label">
                                <i class="bi bi-chat-square-text"></i> Purpose/Description
                            </label>
                            <textarea class="form-control" id="modalPurpose" name="purpose" rows="3" required
                                      placeholder="Please describe the purpose of your event..."></textarea>
                            <div class="invalid-feedback">
                                Please provide a description of your event.
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Cancel
                    </button>
                    <button type="submit" form="newScheduleForm" class="btn btn-primary">
                        <i class="bi bi-send"></i> Submit Request
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- View Request Modal -->
    <?php if (isAdmin() || isStaff()): ?>
    <div class="modal fade" id="viewRequestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="requestDetails">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Request Modal -->
    <div class="modal fade" id="rejectRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="admin/process_schedule_request.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="request_id" id="rejectRequestId">
                        <input type="hidden" name="action" value="reject">

                        <div class="mb-3">
                            <label for="rejection_reason" class="form-label">Reason for Rejection</label>
                            <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="4" required placeholder="Please provide a reason for rejecting this request..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Approve Cancellation Modal -->
    <div class="modal fade" id="approveCancellationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-check-circle"></i>
                        Approve Cancellation Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="bi bi-info-circle"></i> Request Details</h6>
                            <div id="cancellationRequestDetails">
                                <!-- Request details will be loaded here -->
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="bi bi-chat-square-text"></i> Cancellation Reason</h6>
                            <div class="border rounded p-3 bg-light" id="cancellationReason">
                                <!-- Cancellation reason will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-warning" id="confirmApproveCancellation">
                        <i class="bi bi-check-circle"></i> Approve Cancellation
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Deny Cancellation Modal -->
    <div class="modal fade" id="denyCancellationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-x-circle"></i>
                        Deny Cancellation Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="admin/process_cancellation.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="request_id" id="denyCancellationRequestId">
                        <input type="hidden" name="action" value="deny">

                        <div class="mb-3">
                            <h6><i class="bi bi-chat-square-text"></i> Resident's Cancellation Reason</h6>
                            <div class="border rounded p-3 bg-light" id="denyCancellationReason">
                                <!-- Cancellation reason will be loaded here -->
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="denial_reason" class="form-label">
                                <i class="bi bi-chat-square-text"></i> Reason for Denial
                            </label>
                            <textarea class="form-control" id="denial_reason" name="denial_reason" rows="4" required
                                      placeholder="Please provide a reason for denying this cancellation request..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-info">
                            <i class="bi bi-x-circle"></i> Deny Cancellation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Resident View Request Modal -->
    <?php if (!isAdmin() && !isStaff()): ?>
    <div class="modal fade" id="viewResidentRequestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-calendar-event"></i>
                        My Request Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="residentRequestDetails">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Request Confirmation Modal -->
    <div class="modal fade" id="deleteRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle"></i>
                        Delete Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="bi bi-trash" style="font-size: 3rem; color: #dc3545;"></i>
                        </div>
                        <h6>Are you sure you want to delete this request?</h6>
                        <p class="text-muted mb-0" id="deleteRequestDetails">
                            <!-- Request details will be inserted here -->
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteRequest">
                        <i class="bi bi-trash"></i> Delete Request
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Request Modal -->
    <div class="modal fade" id="cancelRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-x-circle"></i>
                        Request Cancellation
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="request_cancellation.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="request_id" id="cancelRequestId">

                        <div class="text-center mb-3">
                            <i class="bi bi-exclamation-triangle" style="font-size: 3rem; color: #ffc107;"></i>
                        </div>

                        <h6 class="text-center mb-3">Request Cancellation for:</h6>
                        <p class="text-center text-muted mb-3" id="cancelRequestDetails">
                            <!-- Request details will be inserted here -->
                        </p>

                        <div class="mb-3">
                            <label for="cancellation_reason" class="form-label">
                                <i class="bi bi-chat-square-text"></i> Reason for Cancellation
                            </label>
                            <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" rows="4" required
                                      placeholder="Please provide a detailed reason for requesting cancellation..."></textarea>
                            <div class="form-text">
                                <i class="bi bi-info-circle"></i>
                                Your cancellation request will be reviewed by the administrator.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-send"></i> Submit Cancellation Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>
    
    <script>
        // Floating Action Button functionality for Schedule Request
        document.getElementById('newScheduleFab')?.addEventListener('click', function(e) {
            const fabButton = this;
            const modalElement = document.getElementById('newScheduleModal');
            const modalDialog = modalElement.querySelector('.modal-dialog');

            // Get FAB position for transform origin
            const fabRect = fabButton.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;
            const originX = (fabRect.left + fabRect.width / 2) / viewportWidth * 100;
            const originY = (fabRect.top + fabRect.height / 2) / viewportHeight * 100;

            // Set custom transform origin
            modalDialog.style.transformOrigin = `${originX}% ${originY}%`;

            // Add FAB click animation
            fabButton.classList.add('clicked');
            setTimeout(() => fabButton.classList.remove('clicked'), 400);

            // Show modal using Bootstrap
            const modal = new bootstrap.Modal(modalElement);
            modal.show();

            // Focus on venue field when modal is shown
            modalElement.addEventListener('shown.bs.modal', function() {
                document.getElementById('modalVenue').focus();

                // Set up aggressive weekend blocking when modal opens
                setupAggressiveWeekendBlocking();
            }, { once: true });

            // Reset transform origin when modal is hidden
            modalElement.addEventListener('hidden.bs.modal', function() {
                modalDialog.style.transformOrigin = '';
            }, { once: true });
        });

        // Form validation for schedule request with conflict checking
        document.getElementById('newScheduleForm')?.addEventListener('submit', function(e) {
            e.preventDefault(); // Always prevent default submission
            e.stopPropagation();

            // First check basic form validation
            if (!this.checkValidity()) {
                this.classList.add('was-validated');
                return;
            }

            // Get form data
            const formData = new FormData(this);
            const venue = formData.get('venue');
            const startDate = formData.get('start_date');
            const endDate = formData.get('end_date');
            const startTime = formData.get('start_time');
            const endTime = formData.get('end_time');

            // Check if all required fields are filled
            if (!venue || !startDate || !endDate || !startTime || !endTime) {
                this.classList.add('was-validated');
                return;
            }

            // Show loading state
            let submitBtn = document.querySelector('button[form="newScheduleForm"]');

            if (!submitBtn) {
                console.error('Submit button not found with form selector');
                // Try alternative selectors
                submitBtn = document.querySelector('#newScheduleModal button[type="submit"]') ||
                           this.querySelector('button[type="submit"]');
                if (!submitBtn) {
                    console.error('No submit button found with any selector');
                    return;
                }
            }

            const originalBtnText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Checking availability...';

            // Debug: Log form data
            console.log('Form data being sent:');
            for (let [key, value] of formData.entries()) {
                console.log(key + ': ' + value);
            }

            // Check for booking conflicts via AJAX
            fetch('check_booking_conflict.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text(); // Get as text first to see raw response
            })
            .then(text => {
                console.log('Raw response:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    throw new Error('Invalid JSON response: ' + text);
                }
            })
            .then(data => {
                console.log('Parsed response:', data);
                if (data.success) {
                    // No conflicts, submit the form normally
                    submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Submitting...';

                    // Create a new form submission
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '';

                    // Add all form data as hidden inputs
                    for (let [key, value] of formData.entries()) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = value;
                        form.appendChild(input);
                    }

                    document.body.appendChild(form);
                    form.submit();

                } else if (data.conflict) {
                    // Show simple conflict alert
                    Swal.fire({
                        icon: 'error',
                        title: 'Booking Conflict',
                        text: 'Sorry, this time slot is not available! Please choose a different date or time for your booking.',
                        confirmButtonText: 'Choose Different Time',
                        confirmButtonColor: '#007bff'
                    });
                } else {
                    // Show general error with debug info
                    let errorMessage = data.message || 'An error occurred while checking availability.';
                    if (data.debug) {
                        console.error('Debug info:', data.debug);
                        errorMessage += '\n\nDebug info logged to console.';
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: errorMessage,
                        confirmButtonColor: '#dc3545'
                    });
                }
            })
            .catch(error => {
                console.error('Error checking conflicts:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to check booking availability. Please try again.',
                    confirmButtonColor: '#dc3545'
                });
            })
            .finally(() => {
                // Reset button state
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
            });
        });

        // Set minimum date to today for modal form
        const modalStartDateEl = document.getElementById('modalStartDate');
        const modalEndDateEl = document.getElementById('modalEndDate');

        if (modalStartDateEl && modalEndDateEl) {
            const today = new Date().toISOString().split('T')[0];
            modalStartDateEl.min = today;
            modalEndDateEl.min = today;

            // Update end date minimum when start date changes
            modalStartDateEl.addEventListener('change', function() {
                modalEndDateEl.min = this.value;
                // Re-apply venue restrictions when start date changes
                applyVenueRestrictions();
            });
        }

        // Function to get next weekday date (skip weekends)
        function getNextWeekday(date) {
            const nextDate = new Date(date);
            while (nextDate.getDay() === 0 || nextDate.getDay() === 6) {
                nextDate.setDate(nextDate.getDate() + 1);
            }
            return nextDate;
        }

        // Function to get previous weekday date (skip weekends)
        function getPreviousWeekday(date) {
            const prevDate = new Date(date);
            while (prevDate.getDay() === 0 || prevDate.getDay() === 6) {
                prevDate.setDate(prevDate.getDate() - 1);
            }
            return prevDate;
        }

        // Function to format date as YYYY-MM-DD
        function formatDateForInput(date) {
            return date.toISOString().split('T')[0];
        }

        // Function to apply venue-specific date restrictions
        function applyVenueRestrictions() {
            const venueSelect = document.getElementById('modalVenue');
            const startDateEl = document.getElementById('modalStartDate');
            const endDateEl = document.getElementById('modalEndDate');

            if (!venueSelect || !startDateEl || !endDateEl) return;

            const selectedVenue = venueSelect.value;

            if (selectedVenue === 'Barangay Hall Extension') {
                // For Barangay Hall Extension, disable weekends
                startDateEl.setAttribute('data-venue-restriction', 'weekdays-only');
                endDateEl.setAttribute('data-venue-restriction', 'weekdays-only');

                // Clear current values if they are weekends
                if (startDateEl.value) {
                    const startDate = new Date(startDateEl.value);
                    if (startDate.getDay() === 0 || startDate.getDay() === 6) {
                        const nextWeekday = getNextWeekday(startDate);
                        startDateEl.value = formatDateForInput(nextWeekday);
                    }
                }

                if (endDateEl.value) {
                    const endDate = new Date(endDateEl.value);
                    if (endDate.getDay() === 0 || endDate.getDay() === 6) {
                        const nextWeekday = getNextWeekday(endDate);
                        endDateEl.value = formatDateForInput(nextWeekday);
                    }
                }

                // Add custom validation message
                const startLabel = startDateEl.closest('.mb-3').querySelector('.form-label');
                const endLabel = endDateEl.closest('.mb-3').querySelector('.form-label');

                if (!startLabel.querySelector('.venue-restriction-note')) {
                    const note = document.createElement('small');
                    note.className = 'venue-restriction-note text-muted d-block';
                    note.innerHTML = '<i class="bi bi-info-circle"></i> Weekdays only (Mon-Fri)';
                    startLabel.appendChild(note);
                }

                if (!endLabel.querySelector('.venue-restriction-note')) {
                    const note = document.createElement('small');
                    note.className = 'venue-restriction-note text-muted d-block';
                    note.innerHTML = '<i class="bi bi-info-circle"></i> Weekdays only (Mon-Fri)';
                    endLabel.appendChild(note);
                }

                // Add CSS to disable weekend dates in calendar
                addWeekendDisableCSS();

            } else {
                // For Basketball Court, remove restrictions
                startDateEl.removeAttribute('data-venue-restriction');
                endDateEl.removeAttribute('data-venue-restriction');

                // Remove restriction notes
                const startNote = startDateEl.closest('.mb-3').querySelector('.venue-restriction-note');
                const endNote = endDateEl.closest('.mb-3').querySelector('.venue-restriction-note');
                if (startNote) startNote.remove();
                if (endNote) endNote.remove();

                // Remove weekend disable CSS
                removeWeekendDisableCSS();
            }
        }

        // Function to add CSS that disables weekend dates
        function addWeekendDisableCSS() {
            if (document.getElementById('weekend-disable-style')) return;

            const style = document.createElement('style');
            style.id = 'weekend-disable-style';
            style.textContent = `
                /* Style for weekday-only date inputs */
                input[data-venue-restriction="weekdays-only"] {
                    position: relative;
                }

                /* Add visual indicator for restricted dates */
                input[data-venue-restriction="weekdays-only"]::after {
                    content: "Weekdays only";
                    position: absolute;
                    right: 30px;
                    top: 50%;
                    transform: translateY(-50%);
                    font-size: 0.75rem;
                    color: #6c757d;
                    pointer-events: none;
                }
            `;
            document.head.appendChild(style);
        }

        // Function to remove weekend disable CSS
        function removeWeekendDisableCSS() {
            const style = document.getElementById('weekend-disable-style');
            if (style) style.remove();
        }

        // Add venue change handler
        document.getElementById('modalVenue')?.addEventListener('change', function() {
            // Check if dates were previously filled before clearing
            const startDateEl = document.getElementById('modalStartDate');
            const endDateEl = document.getElementById('modalEndDate');
            const selectedVenue = this.value;

            const hadStartDate = startDateEl && startDateEl.value !== '';
            const hadEndDate = endDateEl && endDateEl.value !== '';
            const hadAnyDate = hadStartDate || hadEndDate;

            // Clear both start and end dates when venue changes
            if (startDateEl) {
                startDateEl.value = '';
            }
            if (endDateEl) {
                endDateEl.value = '';
            }

            // Apply venue restrictions after clearing dates
            applyVenueRestrictions();

            // Show notification about date clearing only if dates were previously filled
            if (selectedVenue && hadAnyDate) {
                console.log(`Venue changed to: ${selectedVenue}, dates cleared`);

                if (window.Swal) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Dates Cleared',
                        text: `Venue changed to ${selectedVenue}. Please select your dates again.`,
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end',
                        timerProgressBar: true
                    });
                }
            }
        });

        // Add date validation for venue restrictions - more aggressive approach
        function validateVenueDate(dateInput) {
            const venue = document.getElementById('modalVenue').value;
            const dateValue = dateInput.value;

            if (venue === 'Barangay Hall Extension' && dateValue) {
                const selectedDate = new Date(dateValue + 'T00:00:00');
                const dayOfWeek = selectedDate.getDay(); // 0 = Sunday, 6 = Saturday

                if (dayOfWeek === 0 || dayOfWeek === 6) {
                    // Clear the weekend date selection
                    dateInput.value = '';

                    // Show alert notification
                    const dayName = dayOfWeek === 0 ? 'Sunday' : 'Saturday';
                    console.log(`Weekend detected in validateVenueDate: ${dayName}, showing alert`);

                    // Use setTimeout to ensure the alert shows after the value is cleared
                    setTimeout(() => {
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Weekend Not Available',
                                text: `Barangay Hall Extension is closed on ${dayName}. Please select a weekday (Monday-Friday).`,
                                timer: 3000,
                                showConfirmButton: false,
                                toast: true,
                                position: 'top-end',
                                timerProgressBar: true
                            });
                        } else {
                            // Fallback to browser alert
                            alert(`Weekend Not Available: Barangay Hall Extension is closed on ${dayName}. Please select a weekday (Monday-Friday).`);
                        }
                    }, 100);

                    dateInput.setCustomValidity('');
                    return false;
                } else {
                    dateInput.setCustomValidity('');
                    return true;
                }
            } else {
                dateInput.setCustomValidity('');
                return true;
            }
        }

        // Add date validation listeners with weekend prevention
        document.getElementById('modalStartDate')?.addEventListener('change', function() {
            validateVenueDate(this);
            // Update end date minimum when start date changes
            const endDateEl = document.getElementById('modalEndDate');
            if (endDateEl) {
                endDateEl.min = this.value;
            }
        });

        document.getElementById('modalEndDate')?.addEventListener('change', function() {
            validateVenueDate(this);
        });

        // Add input event listeners to prevent weekend typing
        document.getElementById('modalStartDate')?.addEventListener('input', function() {
            const venue = document.getElementById('modalVenue').value;
            if (venue === 'Barangay Hall Extension' && this.value) {
                setTimeout(() => validateVenueDate(this), 100);
            }
        });

        document.getElementById('modalEndDate')?.addEventListener('input', function() {
            const venue = document.getElementById('modalVenue').value;
            if (venue === 'Barangay Hall Extension' && this.value) {
                setTimeout(() => validateVenueDate(this), 100);
            }
        });

        // Enhanced date restriction system with real calendar blocking
        function setupDateRestrictions() {
            const startDateEl = document.getElementById('modalStartDate');
            const endDateEl = document.getElementById('modalEndDate');

            if (!startDateEl || !endDateEl) return;

            // Function to disable weekends by setting min/max strategically
            function restrictToWeekdays(dateInput) {
                const venue = document.getElementById('modalVenue').value;
                if (venue !== 'Barangay Hall Extension') return;

                // Create a more aggressive validation approach
                const originalValue = dateInput.value;

                // Use MutationObserver to watch for value changes
                const observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'attributes' && mutation.attributeName === 'value') {
                            checkAndCorrectWeekend(dateInput);
                        }
                    });
                });

                // Watch for attribute changes
                observer.observe(dateInput, {
                    attributes: true,
                    attributeFilter: ['value']
                });

                // Also watch for input events more aggressively
                dateInput.addEventListener('input', function() {
                    setTimeout(() => checkAndCorrectWeekend(this), 10);
                });

                dateInput.addEventListener('change', function() {
                    checkAndCorrectWeekend(this);
                });
            }

            function checkAndCorrectWeekend(dateInput) {
                const venue = document.getElementById('modalVenue').value;
                if (venue !== 'Barangay Hall Extension' || !dateInput.value) return;

                const selectedDate = new Date(dateInput.value + 'T00:00:00');
                const dayOfWeek = selectedDate.getDay(); // 0 = Sunday, 6 = Saturday

                if (dayOfWeek === 0 || dayOfWeek === 6) {
                    // Find next weekday
                    const nextWeekday = new Date(selectedDate);
                    if (dayOfWeek === 0) { // Sunday
                        nextWeekday.setDate(nextWeekday.getDate() + 1); // Monday
                    } else { // Saturday
                        nextWeekday.setDate(nextWeekday.getDate() + 2); // Monday
                    }

                    const correctedDate = nextWeekday.toISOString().split('T')[0];
                    dateInput.value = correctedDate;

                    // Show notification
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Date Corrected',
                            text: 'Barangay Hall Extension is only available on weekdays. Your selection has been moved to the next Monday.',
                            timer: 2500,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-end',
                            timerProgressBar: true
                        });
                    }
                }
            }

            // Apply restrictions to both date inputs
            restrictToWeekdays(startDateEl);
            restrictToWeekdays(endDateEl);

            // Add click interceptor for calendar icon
            [startDateEl, endDateEl].forEach(dateEl => {
                // Intercept clicks on the calendar picker
                dateEl.addEventListener('click', function(e) {
                    const venue = document.getElementById('modalVenue').value;
                    if (venue === 'Barangay Hall Extension') {
                        // Set up a periodic check while calendar is open
                        const checkInterval = setInterval(() => {
                            if (this.value) {
                                checkAndCorrectWeekend(this);
                                clearInterval(checkInterval);
                            }
                        }, 100);

                        // Clear interval after 5 seconds to prevent memory leaks
                        setTimeout(() => clearInterval(checkInterval), 5000);
                    }
                });

                // Add focus event to show helper text
                dateEl.addEventListener('focus', function() {
                    const venue = document.getElementById('modalVenue').value;
                    if (venue === 'Barangay Hall Extension') {
                        this.title = 'Only weekdays (Monday-Friday) are available for Barangay Hall Extension';
                    } else {
                        this.title = '';
                    }
                });
            });
        }

        // Initialize date restrictions
        setupDateRestrictions();

        // Aggressive weekend blocking function
        function setupAggressiveWeekendBlocking() {
            const startDateEl = document.getElementById('modalStartDate');
            const endDateEl = document.getElementById('modalEndDate');
            const venueSelect = document.getElementById('modalVenue');

            if (!startDateEl || !endDateEl || !venueSelect) return;

            // Create a more aggressive monitoring system
            function createWeekendBlocker(dateInput) {
                // Remove any existing listeners
                const newDateInput = dateInput.cloneNode(true);
                dateInput.parentNode.replaceChild(newDateInput, dateInput);

                // Add comprehensive event listeners
                ['input', 'change', 'blur', 'focus', 'click'].forEach(eventType => {
                    newDateInput.addEventListener(eventType, function(e) {
                        const venue = venueSelect.value;
                        if (venue === 'Barangay Hall Extension' && this.value) {
                            // Use setTimeout to ensure the value is set
                            setTimeout(() => {
                                const date = new Date(this.value + 'T00:00:00');
                                const dayOfWeek = date.getDay();

                                if (dayOfWeek === 0 || dayOfWeek === 6) {
                                    // Clear the weekend date selection
                                    this.value = '';

                                    // Show alert notification
                                    const dayName = dayOfWeek === 0 ? 'Sunday' : 'Saturday';
                                    console.log(`Weekend detected: ${dayName}, showing alert`);

                                    // Use setTimeout to ensure the alert shows after the value is cleared
                                    setTimeout(() => {
                                        if (window.Swal) {
                                            Swal.fire({
                                                icon: 'warning',
                                                title: 'Weekend Not Available',
                                                text: `Barangay Hall Extension is closed on ${dayName}. Please select a weekday (Monday-Friday).`,
                                                timer: 3000,
                                                showConfirmButton: false,
                                                toast: true,
                                                position: 'top-end',
                                                timerProgressBar: true
                                            });
                                        } else {
                                            // Fallback to browser alert
                                            alert(`Weekend Not Available: Barangay Hall Extension is closed on ${dayName}. Please select a weekday (Monday-Friday).`);
                                        }
                                    }, 100);
                                }
                            }, 50);
                        }
                    });
                });

                return newDateInput;
            }

            // Apply to both date inputs
            const newStartDate = createWeekendBlocker(startDateEl);
            const newEndDate = createWeekendBlocker(endDateEl);

            // Update references
            newStartDate.id = 'modalStartDate';
            newEndDate.id = 'modalEndDate';

            // Re-apply existing functionality
            const today = new Date().toISOString().split('T')[0];
            newStartDate.min = today;
            newEndDate.min = today;

            newStartDate.addEventListener('change', function() {
                newEndDate.min = this.value;
            });
        }

        // Auto-resize textarea in modal
        document.getElementById('modalPurpose')?.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });

        <?php if (isAdmin() || isStaff()): ?>
        // Admin functionality

        // View request details
        document.querySelectorAll('.view-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');

                fetch(`admin/get_schedule_request.php?id=${requestId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('requestDetails').innerHTML = data.html;
                            new bootstrap.Modal(document.getElementById('viewRequestModal')).show();
                        } else {
                            Swal.fire('Error', 'Failed to load request details.', 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error', 'An error occurred while loading request details.', 'error');
                    });
            });
        });

        // Approve request
        document.querySelectorAll('.approve-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');

                Swal.fire({
                    title: 'Approve Request?',
                    text: 'This will approve the schedule request.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#f39c12',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-check"></i> Yes, Approve',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `admin/process_schedule_request.php?id=${requestId}&action=approve`;
                    }
                });
            });
        });

        // Reject request
        document.querySelectorAll('.reject-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');
                document.getElementById('rejectRequestId').value = requestId;
                new bootstrap.Modal(document.getElementById('rejectRequestModal')).show();
            });
        });

        // Admin delete request (permanent delete for requests deleted by residents)
        document.querySelectorAll('.admin-delete-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');
                const requestVenue = this.getAttribute('data-request-venue');

                Swal.fire({
                    title: 'Permanently Delete Request?',
                    html: `
                        <div class="text-start">
                            <p><strong>Venue:</strong> ${requestVenue}</p>
                            <p class="text-muted">This request was deleted by the resident and will be permanently removed from the system.</p>
                            <p class="text-danger"><strong>Warning:</strong> This action cannot be undone.</p>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-trash"></i> Permanently Delete',
                    cancelButtonText: '<i class="bi bi-x"></i> Cancel',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: 'btn btn-danger',
                        cancelButton: 'btn btn-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading alert
                        Swal.fire({
                            title: 'Deleting Request...',
                            text: 'Please wait while we permanently delete the request.',
                            icon: 'info',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        // Redirect to admin delete handler
                        window.location.href = `admin/delete_schedule_request.php?id=${requestId}`;
                    }
                });
            });
        });

        // Approve cancellation request
        document.querySelectorAll('.approve-cancel-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');

                // Fetch cancellation details
                fetch(`admin/get_cancellation_details.php?id=${requestId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('cancellationRequestDetails').innerHTML = data.requestDetails;
                            document.getElementById('cancellationReason').innerHTML = data.cancellationReason;

                            // Set the request ID for confirmation
                            document.getElementById('confirmApproveCancellation').setAttribute('data-request-id', requestId);

                            new bootstrap.Modal(document.getElementById('approveCancellationModal')).show();
                        } else {
                            Swal.fire('Error', 'Failed to load cancellation details.', 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error', 'An error occurred while loading cancellation details.', 'error');
                    });
            });
        });

        // Confirm approve cancellation
        document.getElementById('confirmApproveCancellation')?.addEventListener('click', function() {
            const requestId = this.getAttribute('data-request-id');

            Swal.fire({
                title: 'Approve Cancellation?',
                text: 'This will cancel the approved schedule request.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="bi bi-check"></i> Yes, Approve Cancellation',
                cancelButtonText: '<i class="bi bi-x"></i> Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Close modal first
                    bootstrap.Modal.getInstance(document.getElementById('approveCancellationModal')).hide();

                    // Show loading
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Approving cancellation request...',
                        icon: 'info',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Redirect to process cancellation
                    window.location.href = `admin/process_cancellation.php?id=${requestId}&action=approve`;
                }
            });
        });

        // Deny cancellation request
        document.querySelectorAll('.deny-cancel-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');

                // Fetch cancellation details
                fetch(`admin/get_cancellation_details.php?id=${requestId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('denyCancellationRequestId').value = requestId;
                            document.getElementById('denyCancellationReason').innerHTML = data.cancellationReason;

                            new bootstrap.Modal(document.getElementById('denyCancellationModal')).show();
                        } else {
                            Swal.fire('Error', 'Failed to load cancellation details.', 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error', 'An error occurred while loading cancellation details.', 'error');
                    });
            });
        });
        <?php endif; ?>

        <?php if (!isAdmin() && !isStaff()): ?>
        // Resident functionality for viewing and deleting requests

        // View request details (for residents)
        document.querySelectorAll('.view-request-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');

                fetch(`get_resident_request.php?id=${requestId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('residentRequestDetails').innerHTML = data.html;
                            new bootstrap.Modal(document.getElementById('viewResidentRequestModal')).show();
                        } else {
                            Swal.fire('Error', 'Failed to load request details.', 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error', 'An error occurred while loading request details.', 'error');
                    });
            });
        });

        // Delete request (for residents)
        let requestToDelete = null;

        document.querySelectorAll('.delete-request-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');
                const requestVenue = this.getAttribute('data-request-venue');
                const requestStatus = this.getAttribute('data-request-status');

                requestToDelete = requestId;

                // Update modal content
                document.getElementById('deleteRequestDetails').innerHTML = `
                    <strong>Venue:</strong> ${requestVenue}<br>
                    <strong>Status:</strong> <span class="badge bg-${requestStatus === 'approved' ? 'success' : (requestStatus === 'rejected' ? 'danger' : 'warning')}">${requestStatus.charAt(0).toUpperCase() + requestStatus.slice(1)}</span>
                `;

                new bootstrap.Modal(document.getElementById('deleteRequestModal')).show();
            });
        });

        // Confirm delete request
        document.getElementById('confirmDeleteRequest')?.addEventListener('click', function() {
            if (requestToDelete) {
                const deleteButton = this;
                const originalText = deleteButton.innerHTML;

                // Show loading state
                deleteButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Deleting...';
                deleteButton.disabled = true;

                // Wait a moment before closing modal to let user see the loading state
                setTimeout(() => {
                    // Close modal and show loading alert
                    bootstrap.Modal.getInstance(document.getElementById('deleteRequestModal')).hide();

                    Swal.fire({
                        title: 'Deleting Request...',
                        text: 'Please wait while we delete your request.',
                        icon: 'info',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Redirect to delete handler after a short delay
                    setTimeout(() => {
                        window.location.href = `delete_resident_request.php?id=${requestToDelete}`;
                    }, 500);
                }, 800);
            }
        });

        // Cancel request (for approved requests)
        document.querySelectorAll('.cancel-request-btn').forEach(button => {
            button.addEventListener('click', function() {
                const requestId = this.getAttribute('data-request-id');
                const requestVenue = this.getAttribute('data-request-venue');

                // Update modal content
                document.getElementById('cancelRequestId').value = requestId;
                document.getElementById('cancelRequestDetails').innerHTML = `
                    <strong>Venue:</strong> ${requestVenue}<br>
                    <span class="badge bg-success">Approved</span>
                `;

                new bootstrap.Modal(document.getElementById('cancelRequestModal')).show();
            });
        });
        <?php endif; ?>
    </script>
</body>
</html>
