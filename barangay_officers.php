<?php
require_once 'includes/session.php';
require_once 'config/database.php';

// Require login
requireLogin();

$current_user = getCurrentUser();

try {
    $db = new Database();
    
    // Get all barangay officers
    $db->query('SELECT * FROM barangay_officers ORDER BY position ASC, full_name ASC');
    $officers = $db->resultset();
    
} catch (Exception $e) {
    $officers = [];
    $error_message = 'Error loading officers: ' . $e->getMessage();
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
        .officer-card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .officer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .officer-photo {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .officer-photo-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }

        .position-badge {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 8px;
        }

        .search-container {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid #e9ecef;
        }

        .search-input {
            border: 2px solid #e9ecef;
            border-radius: 25px;
            padding: 12px 20px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: #f39c12;
            box-shadow: 0 0 0 0.2rem rgba(243, 156, 18, 0.25);
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php
        $current_page = 'barangay_officers.php';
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
                    <h1 class="page-title">Barangay Officers</h1>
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

            <!-- Officers Content -->
            <div class="dashboard-content">
                <div class="row">
                    <div class="col-12">
                        <div class="modern-card">
                            <div class="card-header-modern">
                                <h3 class="card-title-modern">
                                    <i class="bi bi-people"></i>
                                    Barangay Officers
                                </h3>
                            </div>
                            <div class="card-body-modern">

                                <!-- Search Container -->
                                <div class="search-container mb-4">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="bi bi-search text-muted"></i>
                                                </span>
                                                <input type="text" class="form-control search-input border-start-0"
                                                       id="searchOfficers" placeholder="Search officers by name or position...">
                                            </div>
                                        </div>
                                        <div class="col-md-6 text-end">
                                            <small class="text-muted">
                                                <span id="officerCount"><?php echo count($officers); ?></span> officer(s) found
                                            </small>
                                        </div>
                                    </div>
                                </div>

                        <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                        <?php endif; ?>
            
                                <?php if (!empty($officers)): ?>
                                <div class="row g-4">
                                    <?php foreach ($officers as $officer): ?>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="card officer-card h-100">
                                            <div class="card-body text-center p-4">
                                                <div class="mb-3">
                                                    <?php if ($officer->profile_picture && file_exists("uploads/officers/" . $officer->profile_picture)): ?>
                                                        <img src="uploads/officers/<?php echo htmlspecialchars($officer->profile_picture); ?>"
                                                             alt="<?php echo htmlspecialchars($officer->full_name); ?>"
                                                             class="officer-photo">
                                                    <?php else: ?>
                                                        <div class="officer-photo-placeholder mx-auto">
                                                            <i class="bi bi-person-fill"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="position-badge">
                                                    <?php echo htmlspecialchars($officer->position); ?>
                                                </div>

                                                <h6 class="officer-name mb-2 fw-semibold">
                                                    <?php echo htmlspecialchars($officer->full_name); ?>
                                                </h6>

                                                <div class="contact-info">
                                                    <?php if ($officer->email): ?>
                                                    <div class="mb-2">
                                                        <small class="text-muted">
                                                            <i class="bi bi-envelope me-1"></i>
                                                            <a href="mailto:<?php echo htmlspecialchars($officer->email); ?>"
                                                               class="text-decoration-none text-muted">
                                                                <?php echo htmlspecialchars($officer->email); ?>
                                                            </a>
                                                        </small>
                                                    </div>
                                                    <?php endif; ?>

                                                    <?php if ($officer->contact_number): ?>
                                                    <div>
                                                        <small class="text-muted">
                                                            <i class="bi bi-telephone me-1"></i>
                                                            <a href="tel:<?php echo htmlspecialchars($officer->contact_number); ?>"
                                                               class="text-decoration-none text-muted">
                                                                <?php echo htmlspecialchars($officer->contact_number); ?>
                                                            </a>
                                                        </small>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-people display-1 text-muted"></i>
                                    <h4 class="text-muted mt-3">No Officers Listed</h4>
                                    <p class="text-muted">There are currently no barangay officers listed in the system.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>

    <script>
        // Search functionality
        document.getElementById('searchOfficers').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const officerCards = document.querySelectorAll('.officer-card');
            let visibleCount = 0;

            officerCards.forEach(function(card) {
                const cardParent = card.closest('.col-lg-4');
                const officerName = card.querySelector('.officer-name').textContent.toLowerCase();
                const officerPosition = card.querySelector('.position-badge').textContent.toLowerCase();

                if (officerName.includes(searchTerm) || officerPosition.includes(searchTerm)) {
                    cardParent.style.display = 'block';
                    visibleCount++;
                } else {
                    cardParent.style.display = 'none';
                }
            });

            // Update count
            document.getElementById('officerCount').textContent = visibleCount;
        });
    </script>
</body>
</html>
