<?php
require_once 'includes/session.php';
require_once 'classes/User.php';

$session = SessionManager::getInstance();
$session->requireLogin();

// Get current user
$current_user = User::getById($session->getCurrentUserId());
$current_role = $session->getCurrentUserRole();

// Safety: if user record not found (e.g., deleted), force logout
if (!$current_user) {
    $session->logout();
    header('Location: login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Attendance System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 0;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .table {
            border-radius: 10px;
            overflow: hidden;
        }
        .badge-present { background-color: #28a745; }
        .badge-late { background-color: #ffc107; color: #000; }
        .badge-absent { background-color: #dc3545; }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar">
                    <div class="p-3">
                        <h4 class="text-center mb-4">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Attendance System
                        </h4>
                        
                        <div class="text-center mb-4">
                            <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-user fa-2x text-primary"></i>
                            </div>
                            <div class="mt-2">
                                <h6 class="mb-0"><?php echo htmlspecialchars($current_user->getFullName()); ?></h6>
                                <small class="text-light"><?php echo ucfirst($current_role); ?></small>
                            </div>
                        </div>
                        
                        <nav class="nav flex-column">
                            <?php if ($current_role === 'admin'): ?>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'admin_dashboard.php' ? 'active' : ''; ?>" href="admin_dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'manage_courses.php' ? 'active' : ''; ?>" href="manage_courses.php">
                                    <i class="fas fa-book me-2"></i>Manage Courses
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'manage_students.php' ? 'active' : ''; ?>" href="manage_students.php">
                                    <i class="fas fa-users me-2"></i>Manage Students
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'mark_attendance.php' ? 'active' : ''; ?>" href="mark_attendance.php">
                                    <i class="fas fa-check-circle me-2"></i>Mark Attendance
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'manage_excuse_letters.php' ? 'active' : ''; ?>" href="manage_excuse_letters.php">
                                    <i class="fas fa-folder-open me-2"></i>Excuse Letters
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'view_attendance.php' ? 'active' : ''; ?>" href="view_attendance.php">
                                    <i class="fas fa-eye me-2"></i>View Attendance
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                                    <i class="fas fa-chart-bar me-2"></i>Reports
                                </a>
                            <?php else: ?>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'student_dashboard.php' ? 'active' : ''; ?>" href="student_dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'student_checkin.php' ? 'active' : ''; ?>" href="student_checkin.php">
                                    <i class="fas fa-sign-in-alt me-2"></i>Check In
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'submit_excuse_letter.php' ? 'active' : ''; ?>" href="submit_excuse_letter.php">
                                    <i class="fas fa-envelope-open-text me-2"></i>Excuse Letters
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'my_attendance.php' ? 'active' : ''; ?>" href="my_attendance.php">
                                    <i class="fas fa-calendar-check me-2"></i>My Attendance
                                </a>
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'my_profile.php' ? 'active' : ''; ?>" href="my_profile.php">
                                    <i class="fas fa-user me-2"></i>My Profile
                                </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 px-0">
                <div class="main-content">
                    <!-- Top Navigation -->
                    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                        <div class="container-fluid">
                            <span class="navbar-brand mb-0 h1"><?php echo $page_title ?? 'Dashboard'; ?></span>
                            
                            <div class="navbar-nav ms-auto">
                                <div class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-user-circle me-1"></i>
                                        <?php echo htmlspecialchars($current_user->getFullName()); ?>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="my_profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </nav>
                    
                    <!-- Page Content -->
                    <div class="container-fluid p-4">
                        <?php
                        // Display flash messages
                        if ($session->hasFlashMessage('success')): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($session->getFlashMessage('success')); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($session->hasFlashMessage('error')): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($session->getFlashMessage('error')); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($session->hasFlashMessage('info')): ?>
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                <i class="fas fa-info-circle me-2"></i>
                                <?php echo htmlspecialchars($session->getFlashMessage('info')); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
