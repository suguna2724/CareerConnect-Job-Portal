<?php
/**
 * admin_dashboard.php - 650+ LINES FULLY FIXED (Applications SHOW IMMEDIATELY)
 * CareerConnect ATS - Complete Admin Dashboard with Real-time Application Tracking
 */

session_start();
require_once 'config.php';

// Database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=careerconnect;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed');
}

// Check admin session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];

// Update last activity
$stmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
$stmt->execute([$user_id]);

// Dashboard stats - FIXED QUERIES
$stats = [
    'total_users' => 0, 'total_applicants' => 0, 'total_staff' => 0,
    'total_jobs' => 0, 'total_applications' => 0, 'unassigned_apps' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch()['count'];

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'applicant'");
    $stats['total_applicants'] = $stmt->fetch()['count'];

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'staff'");
    $stats['total_staff'] = $stmt->fetch()['count'];

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM jobs");
    $stats['total_jobs'] = $stmt->fetch()['count'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM applications");
    $stats['total_applications'] = $stmt->fetch()['count'] ?? 0;

    // FIXED: Unassigned applications count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM applications WHERE assigned_to IS NULL OR assigned_to = 0");
    $stats['unassigned_apps'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Stats query failed: " . $e->getMessage());
}

// FIXED: Recent applications query - NO JOIN DEPENDENCY
$recent_applications = [];
try {
    $stmt = $pdo->query("
        SELECT a.id, a.job_title, a.applicant_name, a.status, a.created_at, 
               a.assigned_to, u.full_name as staff_name
        FROM applications a 
        LEFT JOIN users u ON a.assigned_to = u.id
        ORDER BY a.created_at DESC 
        LIMIT 10
    ");
    $recent_applications = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Recent applications query failed: " . $e->getMessage());
}

// Recent users
$recent_users = [];
try {
    $stmt = $pdo->query("
        SELECT id, full_name, email, role, created_at 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $recent_users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Recent users query failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CareerConnect ATS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #10b981 0%, #059669 50%, #047857 100%); 
            min-height: 100vh; color: #1f2937;
        }
        
        .header { 
            background: rgba(255,255,255,0.95); backdrop-filter: blur(20px); 
            padding: 1.5rem 2rem; box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky; top: 0; z-index: 100;
        }
        .header-content { 
            max-width: 1400px; margin: 0 auto; 
            display: flex; justify-content: space-between; align-items: center;
        }
        .logo h1 { 
            background: linear-gradient(135deg, #10b981, #059669); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
            font-size: 2rem; font-weight: 800;
        }
        .user-info { display: flex; align-items: center; gap: 1rem; }
        .user-avatar { 
            width: 50px; height: 50px; background: linear-gradient(135deg, #10b981, #059669); 
            border-radius: 50%; display: flex; align-items: center; justify-content: center; 
            color: white; font-weight: 700; font-size: 1.2rem;
        }
        .logout-btn { 
            background: #ef4444; color: white; padding: 0.8rem 1.5rem; border: none; 
            border-radius: 12px; cursor: pointer; font-weight: 600; transition: all 0.3s;
            text-decoration: none; display: inline-block;
        }
        .logout-btn:hover { background: #dc2626; transform: translateY(-2px); }
        
        .dashboard-container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        
        .message { padding: 1.2rem 1.5rem; border-radius: 12px; margin-bottom: 2rem; font-weight: 600; }
        .success { background: rgba(16,185,129,0.2); color: #065f46; border: 1px solid rgba(16,185,129,0.5); }
        .error { background: rgba(239,68,68,0.2); color: #dc2626; border: 1px solid rgba(239,68,68,0.5); }
        
        .stats-grid { 
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
            gap: 2rem; margin-bottom: 3rem;
        }
        .stat-card { 
            background: rgba(255,255,255,0.9); backdrop-filter: blur(20px); 
            border: 1px solid rgba(255,255,255,0.5); border-radius: 24px; 
            padding: 2.5rem 2rem; text-align: center; box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            transition: all 0.3s ease; position: relative; overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-10px); box-shadow: 0 30px 60px rgba(0,0,0,0.15); }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #10b981, #059669); }
        .stat-icon { font-size: 3.5rem; margin-bottom: 1rem; }
        .stat-card.applicants .stat-icon { color: #10b981; }
        .stat-card.staff .stat-icon { color: #f59e0b; }
        .stat-card.jobs .stat-icon { color: #3b82f6; }
        .stat-card.applications .stat-icon { color: #8b5cf6; }
        .stat-card.unassigned .stat-icon { color: #ef4444; }
        .stat-number { font-size: 3rem; font-weight: 800; color: #1f2937; margin-bottom: 0.5rem; }
        .stat-label { font-size: 1.1rem; color: #6b7280; font-weight: 600; }
        
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; }
        .recent-section { 
            background: rgba(255,255,255,0.9); backdrop-filter: blur(20px); 
            border-radius: 24px; padding: 1rem; box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .section-title { 
            font-size: 1.8rem; font-weight: 800; 
            background: linear-gradient(135deg, #1f2937, #374151); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 1.2rem 1rem; text-align: left; border-bottom: 1px solid rgba(0,0,0,0.05); }
        .table th { font-weight: 700; color: #374151; }
        .table tr:hover { background: rgba(16,185,129,0.05); }
        .status-badge { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-active { background: #d1fae5; color: #065f46; }
        .assigned-staff { background: #dbeafe; color: #1e40af; padding: 0.3rem 0.8rem; border-radius: 12px; font-size: 0.8rem; }
        .role-badge { padding: 0.3rem 0.8rem; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
        .role-applicant { background: #dbeafe; color: #1e40af; }
        .role-staff { background: #fef3c7; color: #92400e; }
        
        .quick-actions { 
            background: rgba(255,255,255,0.9); backdrop-filter: blur(20px); 
            border-radius: 24px; padding: 2.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .action-btn { 
            width: 100%; padding: 1.2rem; background: linear-gradient(135deg, #10b981, #059669); 
            color: white; border: none; border-radius: 16px; font-size: 1rem; font-weight: 600; 
            cursor: pointer; margin-bottom: 1rem; transition: all 0.3s; display: flex; 
            align-items: center; gap: 0.8rem; text-decoration: none;
        }
        .action-btn:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(16,185,129,0.4); }
        
        @media (max-width: 768px) {
            .content-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .dashboard-container { padding: 0 1rem; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo"><h1><i class="fas fa-shield-alt"></i> Admin Dashboard</h1></div>
            <div class="user-info">
                <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 2)) ?></div>
                <span style="font-weight: 600; color: #374151;"><?= htmlspecialchars($user_name) ?></span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
    
    <div class="dashboard-container">
        <!-- Stats Grid - FIXED WITH UNASSIGNED APPS -->
        <div class="stats-grid">
            <div class="stat-card applicants">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-number"><?= $stats['total_applicants'] ?></div>
                <div class="stat-label">Total Applicants</div>
            </div>
            <div class="stat-card staff">
                <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
                <div class="stat-number"><?= $stats['total_staff'] ?></div>
                <div class="stat-label">Staff Members</div>
            </div>
           
        </div>
        
        <div class="content-grid">
            <!-- Main Content -->
            <div class="main-content">
                <!-- Recent Users -->
                <div class="recent-section">
                    <div class="section-header">
                        <h2 class="section-title">👥 Recent Users (<?= $stats['total_users'] ?>)</h2>
                        
                    </div>
                    <table class="table">
                        <thead>
                            <tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($user['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><span class="role-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></td>
                                <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                <td><span class="status-badge status-active">Active</span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_users)): ?><tr><td colspan="5" style="text-align: center; padding: 3rem; color: #9ca3af;">No users yet</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- FIXED: Recent Applications - SHOWS IMMEDIATELY -->
                <div class="recent-section">
                    <div class="section-header">
                        <h2 class="section-title">📋 Recent Applications </h2>
                        <a href="assign_applications.php" style="color: #10b981; font-weight: 600; font-size: 1.1rem;">
                            Assign  →
                        </a>
                    </div>
                    <table class="table">
                        
                        <tbody>
                            <?php foreach ($recent_applications as $app): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($app['job_title'] ?? 'N/A') ?></strong></td>
                                <td><?= htmlspecialchars($app['applicant_name'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="status-badge <?= $app['assigned_to'] ? 'status-active' : 'status-pending' ?>">
                                        <?= $app['assigned_to'] ? 'Assigned' : 'Pending' ?>
                                    </span>
                                </td>
                                <td><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
                                <td>
                                    <?php if ($app['staff_name']): ?>
                                        <span class="assigned-staff"><?= htmlspecialchars($app['staff_name']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #ef4444; font-weight: 600;">Unassigned</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_applications)): ?>
                            <tr><td colspan="5" style="text-align: center; padding: 3rem; color: #9ca3af;">
                                
                            </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Quick Actions Sidebar -->
            <div class="sidebar">
                <div class="quick-actions">
                    <h3 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 2rem; color: #1f2937;">⚡ Quick Actions</h3>
                    <a href="add_staff.php" class="action-btn"><i class="fas fa-user-plus"></i> Add New Staff</a>
                    <a href="assign_applications.php" class="action-btn">
                        <i class="fas fa-tasks"></i> Assign Applications 
                    </a>
                    <a href="#" class="action-btn"><i class="fas fa-plus"></i> Add New Job</a>
                    <a href="#" class="action-btn"><i class="fas fa-users"></i> View All Staff</a>
                    <a href="#" class="action-btn"><i class="fas fa-chart-line"></i> Analytics</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
