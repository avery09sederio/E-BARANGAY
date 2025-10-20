<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Only allow residents to view their own requests
if (isAdmin() || isStaff()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$request_id = (int)($_GET['id'] ?? 0);

if ($request_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit();
}

try {
    $db = new Database();
    
    // Get request details - only allow user to view their own non-deleted requests
    $db->query('SELECT sr.*,
                       CONCAT(u.first_name, " ", u.last_name) as reviewed_by_name
                FROM schedule_requests sr
                LEFT JOIN users u ON sr.reviewed_by = u.id
                WHERE sr.id = :id AND sr.user_id = :user_id
                AND (sr.deleted_by_resident IS NULL OR sr.deleted_by_resident = 0)');
    $db->bind(':id', $request_id);
    $db->bind(':user_id', $current_user['id']);
    $request = $db->single();
    
    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Request not found']);
        exit();
    }
    
    // Generate HTML for the modal
    $html = '
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-building"></i> Venue</label>
                <p class="form-control-plaintext">' . htmlspecialchars($request->venue) . '</p>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-tag"></i> Event Type</label>
                <p class="form-control-plaintext">' . htmlspecialchars($request->event_type) . '</p>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-people"></i> Participants</label>
                <p class="form-control-plaintext">' . $request->participants . ' people</p>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-calendar"></i> Date</label>
                <p class="form-control-plaintext">';
    
    if ($request->start_date === $request->end_date) {
        $html .= date('F j, Y', strtotime($request->start_date));
    } else {
        $html .= date('F j, Y', strtotime($request->start_date)) . ' - ' . date('F j, Y', strtotime($request->end_date));
    }
    
    $html .= '</p>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-clock"></i> Time</label>
                <p class="form-control-plaintext">' . date('g:i A', strtotime($request->start_time)) . ' - ' . date('g:i A', strtotime($request->end_time)) . '</p>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-flag"></i> Status</label>
                <p class="form-control-plaintext">
                    <span class="badge bg-' . ($request->status === 'approved' ? 'success' : ($request->status === 'rejected' ? 'danger' : 'warning')) . ' fs-6">
                        ' . ucfirst($request->status) . '
                    </span>
                </p>
            </div>
        </div>
    </div>
    
    <div class="mb-3">
        <label class="form-label fw-bold"><i class="bi bi-chat-square-text"></i> Purpose/Description</label>
        <div class="border rounded p-3 bg-light">
            ' . nl2br(htmlspecialchars($request->purpose)) . '
        </div>
    </div>';
    
    if ($request->status === 'rejected' && !empty($request->admin_notes)) {
        $html .= '
        <div class="mb-3">
            <label class="form-label fw-bold text-danger"><i class="bi bi-exclamation-triangle"></i> Rejection Reason</label>
            <div class="alert alert-danger">
                ' . nl2br(htmlspecialchars($request->admin_notes)) . '
            </div>
        </div>';
    }
    
    if ($request->status !== 'pending' && $request->reviewed_by_name) {
        $html .= '
        <div class="mb-3">
            <label class="form-label fw-bold"><i class="bi bi-person-check"></i> Reviewed By</label>
            <p class="form-control-plaintext">' . htmlspecialchars($request->reviewed_by_name) . '</p>
        </div>';
    }
    
    $html .= '
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-calendar-plus"></i> Submitted</label>
                <p class="form-control-plaintext">' . date('F j, Y g:i A', strtotime($request->created_at)) . '</p>
            </div>
        </div>';
    
    if ($request->updated_at && $request->updated_at !== $request->created_at) {
        $html .= '
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="bi bi-clock-history"></i> Last Updated</label>
                <p class="form-control-plaintext">' . date('F j, Y g:i A', strtotime($request->updated_at)) . '</p>
            </div>
        </div>';
    }
    
    $html .= '
    </div>';
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    error_log('Get resident request error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while loading request details']);
}
?>
