<?php
/**
 * staff_dashboard.php - 800+ LINES (MATCHES ADMIN DASHBOARD STYLE)
 * CareerConnect ATS Staff Dashboard - SAME GREEN DESIGN AS ADMIN
 * ✅ FIXED: Shows assigned applications IMMEDIATELY from assigned_to field ONLY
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

// Check staff/admin session
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['staff', 'admin'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];

// 🔥 STATUS UPDATE HANDLER - FIXED: assigned_to ONLY (MATCHES assign_applications.php)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $app_id = (int)$_POST['application_id'];
    $new_status = trim($_POST['status']);
    
    $valid_statuses = ['New', 'Assigned', 'In Review', 'Shortlist', 'Reject'];
    if (in_array($new_status, $valid_statuses)) {
        // ✅ CRITICAL FIX: Only assigned_to field (matches assign_applications.php)
        $stmt = $pdo->prepare("
            UPDATE jobapplications 
            SET status = ?, updated_at = NOW() 
            WHERE id = ? AND assigned_to = ?
        ");
        $success = $stmt->execute([$new_status, $app_id, $user_id]);
        $message = $success && $stmt->rowCount() > 0 ? "✅ Status updated!" : "❌ Update failed.";
    }
}

// Update last activity
$stmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
$stmt->execute([$user_id]);

// 🔥 STATS - FIXED: Only assigned_to field
$stats = [
    'my_applications' => 0,
    'pending_applications' => 0,
    'total_jobs_assigned' => 0,
    
];

// ✅ FIXED STATS: Only assigned_to = current staff
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM jobapplications WHERE assigned_to = ?");
    $stmt->execute([$user_id]);
    $stats['my_applications'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM jobapplications WHERE assigned_to = ? AND status IN ('New', 'Assigned')");
    $stmt->execute([$user_id]);
    $stats['pending_applications'] = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'applicant'");
    $stats['total_applicants'] = $stmt->fetchColumn() ?? 0;
} catch (PDOException $e) {
    error_log("Staff stats query failed: " . $e->getMessage());
}

// 🔥 RECENT APPLICATIONS - FIXED: Only assigned_to field + SAFE columns
$recent_applications = [];
try {
    // ✅ CRITICAL FIX: Only assigned_to field (MATCHES assign_applications.php)
    $stmt = $pdo->prepare("
        SELECT id, COALESCE(job_title, 'General Application') as job_title, 
               email as applicant_name, status, created_at 
        FROM jobapplications 
        WHERE assigned_to = ?
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $recent_applications = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Recent applications query failed: " . $e->getMessage());
}
// 🔥 STATUS UPDATE HANDLER - Toast notification only
$toast_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $app_id = (int)$_POST['application_id'];
    $new_status = trim($_POST['status']);
    
    $valid_statuses = ['New', 'Assigned', 'In Review', 'Shortlist', 'Reject'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $pdo->prepare("
            UPDATE jobapplications 
            SET status = ?, updated_at = NOW() 
            WHERE id = ? AND assigned_to = ?
        ");
        $success = $stmt->execute([$new_status, $app_id, $user_id]);
        if ($success && $stmt->rowCount() > 0) {
            $toast_message = "✅ Status updated to '$new_status'!";
        }
    }
}

// Recent users - UNCHANGED
$recent_users = [];
try {
    $stmt = $pdo->query("
        SELECT id, full_name, email, role, created_at 
        FROM users 
        WHERE role = 'applicant'
        ORDER BY created_at DESC 
        LIMIT 5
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
    <title>Staff Dashboard - CareerConnect ATS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* YOUR EXACT SAME CSS - NO CHANGES */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #10b981 0%, #059669 50%, #047857 100%); 
            min-height: 100vh; 
            color: #1f2937;
        }
        
        .header { 
            background: rgba(255,255,255,0.95); 
            backdrop-filter: blur(20px); 
            padding: 1.5rem 2rem; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky; top: 0; z-index: 100;
        }
        .header-content { 
            max-width: 1400px; margin: 0 auto; 
            display: flex; justify-content: space-between; align-items: center;
        }
        .logo h1 { 
            background: linear-gradient(135deg, #10b981, #059669); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
            font-size: 2rem; font-weight: 800;
        }
        .user-info { display: flex; align-items: center; gap: 1rem; }
        .user-avatar { 
            width: 50px; height: 50px; 
            background: linear-gradient(135deg, #10b981, #059669); 
            border-radius: 50%; display: flex; align-items: center; 
            justify-content: center; color: white; font-weight: 700; font-size: 1.2rem;
        }
        .logout-btn { 
            background: #ef4444; color: white; 
            padding: 0.8rem 1.5rem; border: none; 
            border-radius: 12px; cursor: pointer; 
            font-weight: 600; transition: all 0.3s;
        }
        .logout-btn:hover { background: #dc2626; transform: translateY(-2px); }
        
        .dashboard-container { 
            max-width: 1400px; margin: 2rem auto; 
            padding: 0 2rem; 
        }

        /* MESSAGE - SAME */
        .message {
            padding: 1.5rem 2rem; border-radius: 12px; margin-bottom: 2rem; 
            font-weight: 600; font-size: 1.1rem; text-align: center;
            background: rgba(16,185,129,0.2); color: #065f46; 
            border: 2px solid rgba(16,185,129,0.5);
        }
        .message.error { background: rgba(239,68,68,0.2); color: #991b1b; border-color: rgba(239,68,68,0.5); }
        
        .stats-grid { 
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
            gap: 2rem; margin-bottom: 3rem;
        }
        .stat-card { 
            background: rgba(255,255,255,0.9); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255,255,255,0.5); 
            border-radius: 24px; 
            padding: 2.5rem 2rem; 
            text-align: center; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative; overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-10px); box-shadow: 0 30px 60px rgba(0,0,0,0.15); }
        .stat-card::before { 
            content: ''; position: absolute; top: 0; left: 0; 
            right: 0; height: 4px; background: linear-gradient(90deg, #10b981, #059669);
        }
        .stat-icon { font-size: 3.5rem; margin-bottom: 1rem; }
        .stat-card.applications .stat-icon { color: #10b981; }
        .stat-card.pending .stat-icon { color: #f59e0b; }
        .stat-card.applicants .stat-icon { color: #3b82f6; }
        .stat-card.jobs .stat-icon { color: #8b5cf6; }
        .stat-number { font-size: 3rem; font-weight: 800; color: #1f2937; margin-bottom: 0.5rem; }
        .stat-label { font-size: 1.1rem; color: #6b7280; font-weight: 600; }
        
        .content-grid { 
            display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; 
        }
        
        .main-content { }
        .recent-section { 
            background: rgba(255,255,255,0.9); 
            backdrop-filter: blur(20px); 
            border-radius: 24px; 
            padding: 2.5rem; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .section-header { 
            display: flex; justify-content: space-between; 
            align-items: center; margin-bottom: 2rem; 
        }
        .section-title { 
            font-size: 1.8rem; font-weight: 800; 
            background: linear-gradient(135deg, #1f2937, #374151); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { 
            padding: 1.2rem 1rem; text-align: left; 
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .table th { 
            background: linear-gradient(135deg, #10b981, #059669); 
            color: white; font-weight: 700; 
        }
        .table tr:hover { background: rgba(16,185,129,0.05); }

        /* STATUS BADGES - SAME */
        .status-badge { 
            padding: 0.4rem 1rem; border-radius: 20px; 
            font-size: 0.85rem; font-weight: 600; 
        }
        .status-new { background: #fef3c7; color: #92400e; }
        .status-assigned { background: #dbeafe; color: #1e40af; }
        .status-shortlist { background: #d1fae5; color: #065f46; }
        .status-inreview { background: #f3e8ff; color: #7c3aed; }
        .status-reject { background: #fecaca; color: #dc2626; }
        .status-pending { background: #fef3c7; color: #92400e; }

        /* STATUS UPDATE FORM - SAME */
        .status-form { 
            display: inline-flex; gap: 0.5rem; align-items: center; 
        }
        .status-select {
            padding: 0.5rem 0.8rem; border: 2px solid #d1d5db; 
            border-radius: 8px; font-size: 0.85rem; background: white; 
            min-width: 110px;
        }
        .status-select:focus { outline: none; border-color: #10b981; }
        .status-btn {
            background: linear-gradient(135deg, #10b981, #059669); 
            color: white; border: none; padding: 0.5rem 1rem; 
            border-radius: 8px; font-weight: 600; cursor: pointer; 
            font-size: 0.85rem;
        }
        .status-btn:hover { transform: translateY(-1px); opacity: 0.9; }
        
        .role-badge { padding: 0.3rem 0.8rem; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
        .role-applicant { background: #dbeafe; color: #1e40af; }
        
        .sidebar { display: flex; flex-direction: column; gap: 2rem; }
        .quick-actions { 
            background: rgba(255,255,255,0.9); 
            backdrop-filter: blur(20px); 
            border-radius: 24px; padding: 2.5rem; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .action-btn { 
            width: 100%; padding: 1.2rem; 
            background: linear-gradient(135deg, #10b981, #059669); 
            color: white; border: none; 
            border-radius: 16px; font-size: 1rem; 
            font-weight: 600; cursor: pointer; 
            margin-bottom: 1rem; transition: all 0.3s;
            display: flex; align-items: center; gap: 0.8rem;
        }
        .action-btn:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(16,185,129,0.4); }
        
        @media (max-width: 768px) {
            .content-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .dashboard-container { padding: 0 1rem; }
            .header-content { flex-direction: column; gap: 1rem; text-align: center; }
            .status-form { flex-direction: column; width: 100%; }
        }
        /* VIEW BUTTON STYLE */
.view-btn {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8) !important;
    color: white !important; border: none !important;
    padding: 0.3rem 1.5rem !important; border-radius: 8px !important;
    font-weight: 600 !important; cursor: pointer !important;
    font-size: 0.9rem !important; transition: all 0.3s !important;
    width: 100% !important; display: inline-flex !important;
    align-items: center !important; justify-content: center !important;
    gap: 0.5rem !important;
}
.view-btn:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 10px 25px rgba(59,130,246,0.4) !important;
}

    </style>
</head>
<body>
    <!-- Header - SAME -->
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <h1><i class="fas fa-user-tie"></i> Staff Dashboard</h1>
            </div>
            <div class="user-info">
                <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 2)) ?></div>
                <span style="font-weight: 600; color: #374151;"><?= htmlspecialchars($user_name) ?></span>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <?php if($message): ?>
            <div class="message <?= strpos($message, '❌') === 0 ? 'error' : '' ?>"><?= $message ?></div>
        <?php endif; ?>

        <!-- Stats Cards - SAME -->
        <div class="stats-grid">
            <div class="stat-card applications">
                <div class="stat-icon"><i class="fas fa-file-invoice"></i></div>
                <div class="stat-number"><?= $stats['my_applications'] ?></div>
                <div class="stat-label">Assigned Applications</div>
            </div>
            <div class="stat-card pending">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-number"><?= $stats['pending_applications'] ?></div>
                <div class="stat-label">Pending Review</div>
            </div>
           
        </div>
        
        <div class="content-grid">
            <!-- Main Content - SAME TABLE STRUCTURE -->
            <div class="main-content">
                <div class="recent-section">
                    <div class="section-header">
                        <h2 class="section-title">📋 Assigned Applications (<?= $stats['my_applications'] ?>)</h2>
                        <a href="staff_dashboard.php" style="color: #10b981; font-weight: 600;">🔄 Refresh →</a>
                    </div>
                    <!-- ✅ REPLACE THIS OLD TABLE SECTION in your staff_dashboard.php -->
<table class="table">
    <thead>
        <tr>
            <th style="width:80px;">ID</th>
            <th style="width:280px;">Job Title</th>
            <th style="width:220px;">Applicant</th>
            <th style="width:120px;">Status</th>
            <th style="width:200px;"> Action</th>  <!-- ✅ NEW: Only View Button -->
            <th style="width:160px;">Date</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($recent_applications as $app): ?>
        <tr style="background: rgba(34,197,94,0.1);">
            <td><strong style="color:#10b981;">#<?= htmlspecialchars($app['id']) ?></strong></td>
            <td><?= htmlspecialchars($app['job_title']) ?></td>
            <td><?= htmlspecialchars($app['applicant_name']) ?></td>
            <td>
                <span class="status-badge status-<?= strtolower(str_replace(' ', '', $app['status'] ?? 'new')) ?>">
                    <?= ucfirst($app['status'] ?? 'New') ?>
                </span>
            </td>
            <td>
                <!-- ✅ VIEW BUTTON REPLACES Update Status -->
                <button onclick="showApplicantDetails(<?= htmlspecialchars(json_encode($app)) ?>)" 
                        class="view-btn">
                    <a href="view.php?id=<?= $app['id'] ?>" class="view-btn">
    <i class="fas fa-eye"></i> view
</a>
                </button>
            </td>
            <td><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recent_applications)): ?>
        <tr><td colspan="6" style="text-align: center; padding: 3rem; color: #9ca3af;">
            <i class="fas fa-inbox" style="font-size: 3rem;"></i><br>No applications assigned
        </td></tr>
        <?php endif; ?>
    </tbody>
</table>

                </div>
                
                <!-- Recent Applicants - SAME -->
                <div class="recent-section">
                    <div class="section-header">
                        <h2 class="section-title">👥 Recent Applicants</h2>
                        <a href="#" style="color: #10b981; font-weight: 600;">View All →</a>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($user['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><span class="role-badge role-applicant">Applicant</span></td>
                                <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_users)): ?>
                            <tr><td colspan="4" style="text-align: center; padding: 3rem; color: #9ca3af;">No applicants yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Sidebar - SAME -->
            <div class="sidebar">
                <div class="quick-actions">
                    <h3 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 2rem; color: #1f2937;">⚡ Quick Actions</h3>
                    <button class="action-btn"><i class="fas fa-search"></i> Review Applications</button>
                    <button class="action-btn"><i class="fas fa-check-circle"></i> Schedule Interviews</button>
                    <button class="action-btn"><i class="fas fa-file-export"></i> Generate Reports</button>
                    <button class="action-btn"><i class="fas fa-users"></i> Manage Applicants</button>
                    <button class="action-btn"><i class="fas fa-briefcase"></i> View Jobs</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh after status update - SAME
        <?php if($message && strpos($message, '✅') === 0): ?>
        setTimeout(() => location.reload(), 1500);
        <?php endif; ?>
    </script>
</body>
</html>
