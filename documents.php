<?php
$page_title = "Document Requests";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

// Get current user
$current_user = getCurrentUser();

try {
    $db = new Database();
    
    // Get user's document requests
    $db->query('SELECT * FROM document_requests 
                WHERE user_id = :user_id 
                ORDER BY request_date DESC');
    $db->bind(':user_id', $current_user['id']);
    $user_requests = $db->resultset();
    
} catch (Exception $e) {
    error_log('Documents error: ' . $e->getMessage());
    $user_requests = [];
}

// Get flash message
$flash = getFlashMessage();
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
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        .document-card {
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .progress-container {
            margin: 15px 0;
        }
        
        .status-badge {
            font-size: 0.875rem;
            padding: 6px 12px;
            border-radius: 20px;
        }
        
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-processing { background-color: #cce5ff; color: #004085; }
        .status-released { background-color: #d4edda; color: #155724; }
        
        .fab-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        
        .fab {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            border: none;
            color: white;
            font-size: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .fab:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 25px rgba(0,0,0,0.4);
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            border-bottom: 1px solid #e9ecef;
            border-radius: 15px 15px 0 0;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
        }
        
        .form-control:focus {
            border-color: #f39c12;
            box-shadow: 0 0 0 0.2rem rgba(243, 156, 18, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
        }
    </style>
</head>
<body>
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
                    <h1 class="page-title">Document Requests</h1>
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

            <!-- Documents Content -->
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
                    $warning_message = 'The barangay office is closed on weekends (Saturday and Sunday). You can still submit your document request, but it will be processed on the next working day. Please check the status of your request regularly.';
                }
                // Check if it's weekday after 5:00 PM
                elseif ($current_time >= '17:00') {
                    $show_warning = true;
                    $warning_message = 'The barangay office is closed after 5:00 PM on weekdays. You can still submit your document request, but it will be entertained tomorrow. Please check the status of your request regularly.';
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

                <div class="row">
                    <div class="col-12">
                        <div class="modern-card">
                            <div class="card-header-modern">
                                <h3 class="card-title-modern">
                                    <i class="bi bi-file-earmark-text"></i>
                                    My Document Requests
                                </h3>
                            </div>
                            <div class="card-body-modern">
                                <?php if (!empty($user_requests)): ?>
                                    <?php foreach ($user_requests as $request): ?>
                                    <div class="document-card">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h5 class="mb-2">
                                                    <i class="bi bi-file-earmark-text text-primary"></i>
                                                    <?php echo htmlspecialchars($request->document_type); ?>
                                                </h5>
                                                <p class="mb-1"><strong>Full Name:</strong> <?php echo htmlspecialchars($request->full_name); ?></p>
                                                <p class="mb-1"><strong>Address:</strong> <?php echo htmlspecialchars($request->address); ?></p>
                                                <p class="mb-1"><strong>Purpose:</strong> <?php echo htmlspecialchars($request->purpose); ?></p>
                                                <p class="mb-1"><strong>Request Date:</strong> <?php echo date('M d, Y g:i A', strtotime($request->request_date)); ?></p>
                                                <?php if ($request->release_date): ?>
                                                <p class="mb-1"><strong>Release Date:</strong> <?php echo date('M d, Y g:i A', strtotime($request->release_date)); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <span class="status-badge status-<?php echo $request->status; ?>">
                                                    <?php echo ucfirst($request->status); ?>
                                                </span>
                                                
                                                <div class="progress-container">
                                                    <div class="progress" style="height: 8px;">
                                                        <div class="progress-bar
                                                            <?php
                                                                echo $request->status === 'pending' ? 'bg-warning' :
                                                                    ($request->status === 'processing' ? 'bg-info' : 'bg-success');
                                                            ?>"
                                                            role="progressbar"
                                                            style="width: <?php
                                                                echo $request->status === 'pending' ? '33%' :
                                                                    ($request->status === 'processing' ? '66%' : '100%');
                                                            ?>">
                                                        </div>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?php
                                                            echo $request->status === 'pending' ? 'Request Submitted' :
                                                                ($request->status === 'processing' ? 'Being Processed' : 'Released');
                                                        ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if ($request->status === 'released' && $request->document_amount): ?>
                                        <div class="mt-3 p-3 bg-success-subtle rounded">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-success"><strong>Document Amount:</strong></small>
                                                <span class="badge bg-success">₱<?php echo number_format($request->document_amount, 2); ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($request->notes): ?>
                                        <div class="mt-3 p-3 bg-light rounded">
                                            <small class="text-muted"><strong>Notes:</strong> <?php echo htmlspecialchars($request->notes); ?></small>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-file-earmark-text text-muted" style="font-size: 4rem;"></i>
                                        <h4 class="text-muted mt-3">No document requests yet</h4>
                                        <p class="text-muted">Click the + button to request your first document.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Floating Action Button -->
    <div class="fab-container">
        <button class="fab" id="newRequestBtn" title="New Document Request">
            <i class="bi bi-plus"></i>
        </button>
    </div>

    <!-- New Request Modal -->
    <div class="modal fade" id="newRequestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-file-earmark-plus"></i>
                        New Document Request
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="documentRequestForm">
                        <div class="mb-3">
                            <label for="documentType" class="form-label">Document Type</label>
                            <select class="form-select" id="documentType" name="document_type" required>
                                <option value="">Select Document Type</option>
                                <option value="Barangay Certificate">Barangay Certificate</option>
                                <option value="Certificate of Indigency">Certificate of Indigency</option>
                                <option value="First Time Jobseeker Assistance">First Time Jobseeker Assistance</option>
                                <option value="Certificate of Guardianship">Certificate of Guardianship</option>
                                <option value="Certificate for Flood">Certificate for Flood</option>
                                <option value="Certificate on Business">Certificate on Business</option>
                            </select>
                        </div>
                        
                        <div id="documentForm" style="display: none;">
                            <div class="mb-3" id="fullNameField">
                                <label for="fullName" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="fullName" name="full_name" required>
                            </div>

                            <div class="mb-3" id="addressField">
                                <label for="address" class="form-label">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
                            </div>

                            <div class="mb-3" id="yearsOfResidencyField" style="display: none;">
                                <label for="yearsOfResidency" class="form-label">Years of Residency</label>
                                <input type="number" class="form-control" id="yearsOfResidency" name="years_of_residency" min="0" max="100">
                            </div>

                            <!-- Guardianship-specific fields -->
                            <div class="mb-3" id="guardianNameField" style="display: none;">
                                <label for="guardianName" class="form-label">Name of the Guardian</label>
                                <input type="text" class="form-control" id="guardianName" name="guardian_name">
                            </div>

                            <div class="mb-3" id="wardNameField" style="display: none;">
                                <label for="wardName" class="form-label">Name of the Ward (Minor or Child)</label>
                                <input type="text" class="form-control" id="wardName" name="ward_name">
                            </div>

                            <div class="mb-3" id="wardAddressField" style="display: none;">
                                <label for="wardAddress" class="form-label">Current Residential Address of the Ward</label>
                                <textarea class="form-control" id="wardAddress" name="ward_address" rows="3"></textarea>
                            </div>

                            <!-- Flood certificate specific field -->
                            <div class="mb-3" id="floodIncidentDateField" style="display: none;">
                                <label for="floodIncidentDate" class="form-label">Date of Flood Incident</label>
                                <input type="date" class="form-control" id="floodIncidentDate" name="flood_incident_date">
                            </div>

                            <!-- Business certificate specific fields -->
                            <div class="mb-3" id="businessNameField" style="display: none;">
                                <label for="businessName" class="form-label">Business Name</label>
                                <input type="text" class="form-control" id="businessName" name="business_name">
                            </div>

                            <div class="mb-3" id="businessOwnerNameField" style="display: none;">
                                <label for="businessOwnerName" class="form-label">Business Owner's Full Name</label>
                                <input type="text" class="form-control" id="businessOwnerName" name="business_owner_name">
                            </div>

                            <div class="mb-3" id="businessAddressField" style="display: none;">
                                <label for="businessAddress" class="form-label">Business Address</label>
                                <textarea class="form-control" id="businessAddress" name="business_address" rows="3"></textarea>
                            </div>

                            <div class="mb-3" id="purposeField">
                                <label for="purpose" class="form-label">Purpose</label>
                                <textarea class="form-control" id="purpose" name="purpose" rows="3" required></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="submitRequest" disabled>Submit Request</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/script.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const newRequestBtn = document.getElementById('newRequestBtn');
            const newRequestModal = new bootstrap.Modal(document.getElementById('newRequestModal'));
            const documentType = document.getElementById('documentType');
            const documentForm = document.getElementById('documentForm');
            const submitRequest = document.getElementById('submitRequest');
            const form = document.getElementById('documentRequestForm');

            // FAB click animation and modal show
            newRequestBtn.addEventListener('click', function() {
                // Animate FAB
                this.style.transform = 'scale(0.9)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 150);

                // Show modal with animation from FAB
                newRequestModal.show();
            });

            // Show/hide form based on document type selection
            documentType.addEventListener('change', function() {
                const fullNameField = document.getElementById('fullNameField');
                const fullNameInput = document.getElementById('fullName');
                const addressField = document.getElementById('addressField');
                const addressInput = document.getElementById('address');
                const yearsOfResidencyField = document.getElementById('yearsOfResidencyField');
                const yearsOfResidencyInput = document.getElementById('yearsOfResidency');
                const guardianNameField = document.getElementById('guardianNameField');
                const guardianNameInput = document.getElementById('guardianName');
                const wardNameField = document.getElementById('wardNameField');
                const wardNameInput = document.getElementById('wardName');
                const wardAddressField = document.getElementById('wardAddressField');
                const wardAddressInput = document.getElementById('wardAddress');
                const floodIncidentDateField = document.getElementById('floodIncidentDateField');
                const floodIncidentDateInput = document.getElementById('floodIncidentDate');
                const businessNameField = document.getElementById('businessNameField');
                const businessNameInput = document.getElementById('businessName');
                const businessOwnerNameField = document.getElementById('businessOwnerNameField');
                const businessOwnerNameInput = document.getElementById('businessOwnerName');
                const businessAddressField = document.getElementById('businessAddressField');
                const businessAddressInput = document.getElementById('businessAddress');
                const purposeField = document.getElementById('purposeField');
                const purposeInput = document.getElementById('purpose');

                if (this.value) {
                    documentForm.style.display = 'block';
                    submitRequest.disabled = false;

                    // Reset all fields first
                    fullNameField.style.display = 'block';
                    fullNameInput.required = true;
                    addressField.style.display = 'block';
                    addressInput.required = true;
                    yearsOfResidencyField.style.display = 'none';
                    yearsOfResidencyInput.required = false;
                    guardianNameField.style.display = 'none';
                    guardianNameInput.required = false;
                    wardNameField.style.display = 'none';
                    wardNameInput.required = false;
                    wardAddressField.style.display = 'none';
                    wardAddressInput.required = false;
                    floodIncidentDateField.style.display = 'none';
                    floodIncidentDateInput.required = false;
                    businessNameField.style.display = 'none';
                    businessNameInput.required = false;
                    businessOwnerNameField.style.display = 'none';
                    businessOwnerNameInput.required = false;
                    businessAddressField.style.display = 'none';
                    businessAddressInput.required = false;
                    purposeField.style.display = 'block';
                    purposeInput.required = true;

                    // Show/hide fields based on document type
                    if (this.value === 'First Time Jobseeker Assistance') {
                        yearsOfResidencyField.style.display = 'block';
                        yearsOfResidencyInput.required = true;
                        purposeField.style.display = 'none';
                        purposeInput.required = false;
                    } else if (this.value === 'Certificate of Guardianship') {
                        // Hide full name and address for guardianship
                        fullNameField.style.display = 'none';
                        fullNameInput.required = false;
                        addressField.style.display = 'none';
                        addressInput.required = false;
                        // Show guardianship fields
                        guardianNameField.style.display = 'block';
                        guardianNameInput.required = true;
                        wardNameField.style.display = 'block';
                        wardNameInput.required = true;
                        wardAddressField.style.display = 'block';
                        wardAddressInput.required = true;
                        // Purpose is optional for guardianship but field is shown
                        purposeInput.required = false;
                    } else if (this.value === 'Certificate for Flood') {
                        // Show flood incident date field
                        floodIncidentDateField.style.display = 'block';
                        floodIncidentDateInput.required = true;
                        // Purpose is not required for flood certificate
                        purposeField.style.display = 'none';
                        purposeInput.required = false;
                    } else if (this.value === 'Certificate on Business') {
                        // Hide full name and address for business certificate
                        fullNameField.style.display = 'none';
                        fullNameInput.required = false;
                        addressField.style.display = 'none';
                        addressInput.required = false;
                        // Show business fields
                        businessNameField.style.display = 'block';
                        businessNameInput.required = true;
                        businessOwnerNameField.style.display = 'block';
                        businessOwnerNameInput.required = true;
                        businessAddressField.style.display = 'block';
                        businessAddressInput.required = true;
                        // Purpose is not required for business certificate
                        purposeField.style.display = 'none';
                        purposeInput.required = false;
                    }
                } else {
                    documentForm.style.display = 'none';
                    submitRequest.disabled = true;
                    // Reset all fields
                    fullNameField.style.display = 'block';
                    fullNameInput.required = true;
                    addressField.style.display = 'block';
                    addressInput.required = true;
                    yearsOfResidencyField.style.display = 'none';
                    yearsOfResidencyInput.required = false;
                    guardianNameField.style.display = 'none';
                    guardianNameInput.required = false;
                    wardNameField.style.display = 'none';
                    wardNameInput.required = false;
                    wardAddressField.style.display = 'none';
                    wardAddressInput.required = false;
                    floodIncidentDateField.style.display = 'none';
                    floodIncidentDateInput.required = false;
                    businessNameField.style.display = 'none';
                    businessNameInput.required = false;
                    businessOwnerNameField.style.display = 'none';
                    businessOwnerNameInput.required = false;
                    businessAddressField.style.display = 'none';
                    businessAddressInput.required = false;
                    purposeField.style.display = 'block';
                    purposeInput.required = true;
                }
            });

            // Submit request
            submitRequest.addEventListener('click', function() {
                const formData = new FormData(form);
                const documentTypeValue = formData.get('document_type');

                // Validate form based on document type
                let isValid = true;
                let errorMessage = 'Please fill in all required fields.';

                if (!documentTypeValue) {
                    isValid = false;
                } else if (documentTypeValue === 'First Time Jobseeker Assistance') {
                    // For jobseeker assistance, full name, address, and years of residency are required
                    if (!formData.get('full_name') || !formData.get('address') || !formData.get('years_of_residency')) {
                        isValid = false;
                        errorMessage = 'Please fill in all required fields including full name, address, and years of residency.';
                    }
                } else if (documentTypeValue === 'Certificate of Guardianship') {
                    // For guardianship, only guardian name, ward name, and ward address are required
                    if (!formData.get('guardian_name') || !formData.get('ward_name') || !formData.get('ward_address')) {
                        isValid = false;
                        errorMessage = 'Please fill in all required fields including guardian name, ward name, and ward address.';
                    }
                } else if (documentTypeValue === 'Certificate for Flood') {
                    // For flood certificate, full name, address, and flood incident date are required
                    if (!formData.get('full_name') || !formData.get('address') || !formData.get('flood_incident_date')) {
                        isValid = false;
                        errorMessage = 'Please fill in all required fields including full name, address, and date of flood incident.';
                    }
                } else if (documentTypeValue === 'Certificate on Business') {
                    // For business certificate, business name, business owner name, and business address are required
                    if (!formData.get('business_name') || !formData.get('business_owner_name') || !formData.get('business_address')) {
                        isValid = false;
                        errorMessage = 'Please fill in all required fields including business name, business owner name, and business address.';
                    }
                } else {
                    // For other documents, full name, address, and purpose are required
                    if (!formData.get('full_name') || !formData.get('address') || !formData.get('purpose')) {
                        isValid = false;
                        errorMessage = 'Please fill in all required fields including full name, address, and purpose.';
                    }
                }

                if (!isValid) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Missing Information',
                        text: errorMessage
                    });
                    return;
                }

                // Show loading
                submitRequest.innerHTML = '<i class="bi bi-hourglass-split"></i> Submitting...';
                submitRequest.disabled = true;

                // Submit request
                fetch('submit_document_request.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Request Submitted!',
                            text: 'Your document request has been submitted successfully.',
                            confirmButtonColor: '#f39c12'
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Submission Failed',
                            text: data.message || 'Failed to submit request. Please try again.'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred. Please try again.'
                    });
                })
                .finally(() => {
                    submitRequest.innerHTML = 'Submit Request';
                    submitRequest.disabled = false;
                });
            });

            // Reset form when modal is hidden
            document.getElementById('newRequestModal').addEventListener('hidden.bs.modal', function() {
                form.reset();
                documentForm.style.display = 'none';
                submitRequest.disabled = true;
            });
        });
    </script>
