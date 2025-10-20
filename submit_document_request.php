<?php
header('Content-Type: application/json');
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get form data
$document_type = trim($_POST['document_type'] ?? '');
$full_name = trim($_POST['full_name'] ?? '');
$address = trim($_POST['address'] ?? '');
$purpose = trim($_POST['purpose'] ?? '');
$years_of_residency = isset($_POST['years_of_residency']) ? (int)$_POST['years_of_residency'] : null;
$guardian_name = trim($_POST['guardian_name'] ?? '');
$ward_name = trim($_POST['ward_name'] ?? '');
$ward_address = trim($_POST['ward_address'] ?? '');
$flood_incident_date = trim($_POST['flood_incident_date'] ?? '');
$business_name = trim($_POST['business_name'] ?? '');
$business_owner_name = trim($_POST['business_owner_name'] ?? '');
$business_address = trim($_POST['business_address'] ?? '');

// Validate required fields based on document type
if (empty($document_type)) {
    echo json_encode(['success' => false, 'message' => 'Document type is required']);
    exit();
}

// Additional validation based on document type
if ($document_type === 'First Time Jobseeker Assistance') {
    if (empty($full_name) || empty($address) || $years_of_residency === null || $years_of_residency < 0) {
        echo json_encode(['success' => false, 'message' => 'Full name, address, and years of residency are required for First Time Jobseeker Assistance']);
        exit();
    }
} else if ($document_type === 'Certificate of Guardianship') {
    if (empty($guardian_name) || empty($ward_name) || empty($ward_address)) {
        echo json_encode(['success' => false, 'message' => 'Guardian name, ward name, and ward address are required for Certificate of Guardianship']);
        exit();
    }
    // Purpose is optional for guardianship, full name and address not required
} else if ($document_type === 'Certificate for Flood') {
    if (empty($full_name) || empty($address) || empty($flood_incident_date)) {
        echo json_encode(['success' => false, 'message' => 'Full name, address, and flood incident date are required for Certificate for Flood']);
        exit();
    }
    // Purpose is not required for flood certificate
} else if ($document_type === 'Certificate on Business') {
    if (empty($business_name) || empty($business_owner_name) || empty($business_address)) {
        echo json_encode(['success' => false, 'message' => 'Business name, business owner name, and business address are required for Certificate on Business']);
        exit();
    }
    // Purpose is not required for business certificate, full name and address not required
} else {
    // For other documents, full name, address, and purpose are required
    if (empty($full_name) || empty($address) || empty($purpose)) {
        echo json_encode(['success' => false, 'message' => 'Full name, address, and purpose are required for this document type']);
        exit();
    }
}

// Validate document type
$allowed_types = ['Barangay Certificate', 'Certificate of Indigency', 'First Time Jobseeker Assistance', 'Certificate of Guardianship', 'Certificate for Flood', 'Certificate on Business'];
if (!in_array($document_type, $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid document type']);
    exit();
}

try {
    $db = new Database();
    
    // Check if user has a pending request for the same document type
    $db->query('SELECT id FROM document_requests 
                WHERE user_id = :user_id 
                AND document_type = :document_type 
                AND status IN ("pending", "processing")');
    $db->bind(':user_id', $current_user['id']);
    $db->bind(':document_type', $document_type);
    $existing_request = $db->single();
    
    if ($existing_request) {
        echo json_encode([
            'success' => false, 
            'message' => 'You already have a pending request for this document type'
        ]);
        exit();
    }
    
    // Insert new document request
    $db->query('INSERT INTO document_requests
                (user_id, document_type, full_name, address, years_of_residency, guardian_name, ward_name, ward_address, flood_incident_date, business_name, business_owner_name, business_address, purpose, status, request_date)
                VALUES (:user_id, :document_type, :full_name, :address, :years_of_residency, :guardian_name, :ward_name, :ward_address, :flood_incident_date, :business_name, :business_owner_name, :business_address, :purpose, "pending", NOW())');

    $db->bind(':user_id', $current_user['id']);
    $db->bind(':document_type', $document_type);
    $db->bind(':full_name', !empty($full_name) ? $full_name : null);
    $db->bind(':address', !empty($address) ? $address : null);
    $db->bind(':years_of_residency', $years_of_residency);
    $db->bind(':guardian_name', !empty($guardian_name) ? $guardian_name : null);
    $db->bind(':ward_name', !empty($ward_name) ? $ward_name : null);
    $db->bind(':ward_address', !empty($ward_address) ? $ward_address : null);
    $db->bind(':flood_incident_date', !empty($flood_incident_date) ? $flood_incident_date : null);
    $db->bind(':business_name', !empty($business_name) ? $business_name : null);
    $db->bind(':business_owner_name', !empty($business_owner_name) ? $business_owner_name : null);
    $db->bind(':business_address', !empty($business_address) ? $business_address : null);
    $db->bind(':purpose', !empty($purpose) ? $purpose : null);
    
    if ($db->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Document request submitted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to submit request. Please try again.'
        ]);
    }
    
} catch (Exception $e) {
    error_log('Document request error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred while processing your request'
    ]);
}
?>
