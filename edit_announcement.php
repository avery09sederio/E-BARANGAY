<?php
$page_title = "Edit Announcement";
require_once 'includes/session.php';
require_once 'config/database.php';

// Require admin access
requireAdmin();

// Get current user
$current_user = getCurrentUser();

// Get announcement ID
$announcement_id = $_GET['id'] ?? 0;

if (!$announcement_id) {
    setFlashMessage('danger', 'Invalid announcement ID.');
    header('Location: announcements.php');
    exit();
}

try {
    $db = new Database();
    
    // Get announcement details
    $db->query('SELECT * FROM announcements WHERE id = :announcement_id');
    $db->bind(':announcement_id', $announcement_id);
    $announcement = $db->single();
    
    if (!$announcement) {
        setFlashMessage('danger', 'Announcement not found.');
        header('Location: announcements.php');
        exit();
    }
    
} catch (Exception $e) {
    error_log('Edit announcement error: ' . $e->getMessage());
    setFlashMessage('danger', 'An error occurred while loading the announcement.');
    header('Location: announcements.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $status = $_POST['status'] ?? 'draft';
    
    // Validate input
    $errors = [];
    
    if (empty($title)) {
        $errors[] = 'Title is required.';
    }
    
    if (empty($content)) {
        $errors[] = 'Content is required.';
    }
    
    if (!in_array($status, ['draft', 'published', 'archived'])) {
        $status = 'draft';
    }
    
    if (empty($errors)) {
        try {
            // Update announcement
            $db->query('UPDATE announcements 
                        SET title = :title, content = :content, status = :status, updated_at = CURRENT_TIMESTAMP 
                        WHERE id = :announcement_id');
            
            $db->bind(':title', $title);
            $db->bind(':content', $content);
            $db->bind(':status', $status);
            $db->bind(':announcement_id', $announcement_id);
            
            if ($db->execute()) {
                setFlashMessage('success', 'Announcement updated successfully!');
                header('Location: announcements.php');
                exit();
            } else {
                throw new Exception('Failed to update announcement.');
            }
            
        } catch (Exception $e) {
            error_log('Update announcement error: ' . $e->getMessage());
            setFlashMessage('danger', 'An error occurred while updating the announcement. Please try again.');
        }
    } else {
        setFlashMessage('danger', implode('<br>', $errors));
    }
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
                    <h1 class="page-title">Edit Announcement</h1>
                </div>
                
                <div class="header-right">
                    <a href="announcements.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Announcements
                    </a>
                </div>
            </header>

            <!-- Edit Announcement Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="modern-card">
                            <div class="card-header-modern">
                                <h3 class="card-title-modern">
                                    <i class="bi bi-pencil"></i>
                                    Edit Announcement
                                </h3>
                            </div>
                            <div class="card-body-modern">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?php echo htmlspecialchars($announcement->title); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="content" class="form-label">Content</label>
                                        <textarea class="form-control" id="content" name="content" rows="10" required><?php echo htmlspecialchars($announcement->content); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="draft" <?php echo $announcement->status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                            <option value="published" <?php echo $announcement->status === 'published' ? 'selected' : ''; ?>>Published</option>
                                            <option value="archived" <?php echo $announcement->status === 'archived' ? 'selected' : ''; ?>>Archived</option>
                                        </select>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-check"></i> Update Announcement
                                        </button>
                                        <a href="announcements.php" class="btn btn-secondary">
                                            <i class="bi bi-x"></i> Cancel
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Announcement Preview -->
                        <div class="modern-card mt-4">
                            <div class="card-header-modern">
                                <h3 class="card-title-modern">
                                    <i class="bi bi-eye"></i>
                                    Preview
                                </h3>
                            </div>
                            <div class="card-body-modern">
                                <div class="announcement-card">
                                    <div class="card-body-modern">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="flex-shrink-0">
                                                <div class="stats-icon primary" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                                    <i class="bi bi-megaphone"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h4 class="announcement-title mb-0" id="preview-title"><?php echo htmlspecialchars($announcement->title); ?></h4>
                                                    <small class="text-muted">
                                                        <i class="bi bi-calendar3"></i>
                                                        <?php echo date('M j, Y', strtotime($announcement->created_at)); ?>
                                                    </small>
                                                </div>
                                                
                                                <div class="announcement-meta mb-3">
                                                    <small class="text-muted">
                                                        <i class="bi bi-person"></i>
                                                        By: <?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?>
                                                        <span class="mx-2">•</span>
                                                        <i class="bi bi-clock"></i>
                                                        <?php echo date('g:i A', strtotime($announcement->created_at)); ?>
                                                    </small>
                                                </div>
                                                
                                                <div class="announcement-content" id="preview-content">
                                                    <?php echo nl2br(htmlspecialchars($announcement->content)); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Sidebar JS -->
    <script src="assets/js/sidebar.js"></script>
    
    <script>
        // Live preview functionality
        const titleInput = document.getElementById('title');
        const contentInput = document.getElementById('content');
        const previewTitle = document.getElementById('preview-title');
        const previewContent = document.getElementById('preview-content');
        
        titleInput.addEventListener('input', function() {
            previewTitle.textContent = this.value || 'Announcement Title';
        });
        
        contentInput.addEventListener('input', function() {
            previewContent.innerHTML = this.value.replace(/\n/g, '<br>') || 'Announcement content will appear here...';
        });
    </script>
</body>
</html>
