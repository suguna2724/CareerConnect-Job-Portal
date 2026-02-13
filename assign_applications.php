<?php
/**
 * assign_applications.php - FIXED SQL SYNTAX + DROPDOWN VISIBLE
 * ✅ 100% SAFE PDO prepared statements + Perfect dropdown
 */

session_start();
try {
    $pdo = new PDO('mysql:host=localhost;dbname=careerconnect;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed');
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}

// 🔥 SAFE COLUMN CHECK
$has_assigned_to = false;
try {
    $pdo->exec("ALTER TABLE jobapplications ADD COLUMN IF NOT EXISTS assigned_to INT NULL DEFAULT NULL");
    $pdo->exec("ALTER TABLE jobapplications ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP");
    $stmt = $pdo->query("DESCRIBE jobapplications");
    foreach($stmt->fetchAll() as $col) {
        if($col['Field'] === 'assigned_to') $has_assigned_to = true;
    }
} catch (PDOException $e) {}

// 🔥 COMBINED FILTERS
$status_filter = $_GET['status_filter'] ?? '';
$id_search = $_GET['search_id'] ?? '';

// 🔥 ASSIGNMENT
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_app']) && $has_assigned_to) {
    $app_id = (int)($_POST['application_id'] ?? 0);
    $staff_id = (int)($_POST['staff_id'] ?? 0);
    
    $stmt = $pdo->prepare("UPDATE jobapplications SET assigned_to = ?, status = 'Assigned', updated_at = NOW() WHERE id = ?");
    if($stmt->execute([$staff_id, $app_id]) && $stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$staff_id]);
        $message = "✅ App #$app_id assigned to <strong>" . ($stmt->fetchColumn() ?: 'Staff') . "</strong>!";
    }
    
    header("Refresh:2;url=assign_applications.php?status_filter=" . urlencode($status_filter) . "&search_id=" . urlencode($id_search));
    exit;
}

// 🔥 PERFECT FILTER QUERY - SAFE PREPARED STATEMENTS
$where_clause = "WHERE 1=1"; $params = [];
if($status_filter) { $where_clause .= " AND status = ?"; $params[] = $status_filter; }
if($id_search !== '') { $where_clause .= " AND id = ?"; $params[] = (int)$id_search; }

$query = "SELECT id, email, status, created_at" . ($has_assigned_to ? ", assigned_to" : "") . "
          FROM jobapplications $where_clause ORDER BY id DESC LIMIT 100";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_applications = $stmt->fetchAll();

// Assignments & Staff
$assignments = [];
if($has_assigned_to) {
    $stmt = $pdo->query("SELECT ja.id, ja.assigned_to, u.full_name as staff_name FROM jobapplications ja LEFT JOIN users u ON ja.assigned_to = u.id WHERE ja.assigned_to IS NOT NULL AND ja.assigned_to != 0 ORDER BY ja.updated_at DESC");
    $assignments = $stmt->fetchAll();
}
$stmt = $pdo->query("SELECT id, full_name FROM users WHERE role='staff' ORDER BY full_name");
$all_staff = $stmt->fetchAll();

// 🔥 SAFE STATS - PREPARED STATEMENTS
$stats_sql = "SELECT COUNT(*) as total FROM jobapplications";
$stats_params = [];
if($status_filter) {
    $stats_sql .= " WHERE status = ?";
    $stats_params[] = $status_filter;
}
$stmt = $pdo->prepare($stats_sql);
$stmt->execute($stats_params);
$total_apps = $stmt->fetchColumn();

$stats = ['total' => $total_apps, 'assigned' => 0, 'unassigned' => $total_apps];
if($has_assigned_to) {
    $assigned_sql = "SELECT COUNT(*) FROM jobapplications WHERE assigned_to IS NOT NULL AND assigned_to != 0";
    $assigned_params = [];
    if($status_filter) {
        $assigned_sql .= " AND status = ?";
        $assigned_params[] = $status_filter;
    }
    $stmt = $pdo->prepare($assigned_sql);
    $stmt->execute($assigned_params);
    $stats['assigned'] = $stmt->fetchColumn();
    $stats['unassigned'] = $total_apps - $stats['assigned'];
}

// 🔥 SAFE STATUS COUNTS - PREPARED STATEMENTS
$status_options = ['New', 'Assigned', 'Shortlisted', 'In Review', 'Rejected'];
$status_counts = [];
foreach($status_options as $status) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM jobapplications WHERE status = ?");
    $stmt->execute([$status]);
    $status_counts[$status] = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Applications - CareerConnect ATS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',Tahoma,sans-serif;background:linear-gradient(135deg,#10b981 0%,#059669 50%,#047857 100%);min-height:100vh;padding:1.5rem;}
        .container{max-width:1400px;margin:0 auto;}
        
        .back-btn{display:inline-flex;align-items:center;gap:0.5rem;color:rgba(255,255,255,0.9);text-decoration:none;font-weight:600;font-size:1.1rem;margin-bottom:1.5rem;padding:1rem 1.5rem;background:rgba(255,255,255,0.15);border-radius:16px;backdrop-filter:blur(10px);transition:all 0.3s;}
        .back-btn:hover{color:white;background:rgba(255,255,255,0.25);transform:translateY(-2px);}
        
        .header-card{background:rgba(255,255,255,0.15);backdrop-filter:blur(30px);border:1px solid rgba(255,255,255,0.3);border-radius:24px;padding:2.5rem;text-align:center;color:white;margin-bottom:1.5rem;box-shadow:0 20px 40px rgba(0,0,0,0.2);}
        .header-card h1{font-size:2.5rem;font-weight:800;background:linear-gradient(135deg,#ffffff,rgba(255,255,255,0.8));-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:1.5rem;}
        .stats-row{display:flex;gap:1.5rem;justify-content:center;flex-wrap:wrap;}
        .stat-box{background:rgba(255,255,255,0.25);padding:1.2rem 1.5rem;border-radius:16px;text-align:center;flex:1;min-width:140px;}
        .stat-number{font-size:2rem;font-weight:800;color:white;}
        .stat-label{color:rgba(255,255,255,0.95);font-weight:600;font-size:0.95rem;}
        
        /* 🔥 FIXED DROPDOWN - FULLY VISIBLE */
        .combined-filter{position:relative;background:rgba(255,255,255,0.2);backdrop-filter:blur(30px);border:1px solid rgba(255,255,255,0.4);border-radius:20px;padding:1.8rem;margin-bottom:1.5rem;text-align:center;box-shadow:0 10px 30px rgba(0,0,0,0.1);}
        .filter-row{display:flex;justify-content:center;align-items:center;gap:1rem;flex-wrap:wrap;}
        .filter-label{font-weight:700;color:white;font-size:1.1rem;}
        
        .filter-select{
            padding:0.9rem 1.2rem;
            border:2px solid rgba(255,255,255,0.4);
            border-radius:12px;
            background:#ffffff !important;
            color:#1f2937 !important;
            font-weight:600;
            font-size:0.95rem;
            min-width:160px;
            cursor:pointer;
            z-index:1000;
        }
        .filter-select:focus{outline:none;border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,0.3);}
        .filter-select option{background:#ffffff;color:#1f2937;padding:0.5rem;font-size:1rem;}
        
        .filter-search{
            padding:0.9rem 1.2rem;
            border:2px solid rgba(255,255,255,0.4);
            border-radius:12px;
            background:#ffffff;
            color:#1f2937;
            font-weight:600;
            font-size:0.95rem;
            min-width:160px;
        }
        .filter-search:focus{outline:none;border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,0.3);}
        
        .filter-btn{background:linear-gradient(135deg,#10b981,#059669);color:white;border:none;padding:0.9rem 1.8rem;border-radius:12px;font-weight:700;cursor:pointer;transition:all 0.3s;font-size:0.95rem;}
        .filter-btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(16,185,129,0.4);}
        .clear-btn{background:rgba(255,255,255,0.2);color:white;border:2px solid rgba(255,255,255,0.4);padding:0.9rem 1.5rem;border-radius:12px;font-weight:600;cursor:pointer;transition:all 0.3s;}
        .clear-btn:hover{background:rgba(255,255,255,0.3);transform:translateY(-2px);}
        .active-indicator{background:rgba(16,185,129,0.4);padding:0.7rem 1.2rem;border-radius:12px;color:white;font-weight:600;font-size:0.9rem;}
        
        .message{padding:1.2rem 1.5rem;border-radius:16px;margin-bottom:1.5rem;font-weight:600;font-size:1rem;text-align:center;background:rgba(16,185,129,0.2);color:#065f46;border:2px solid rgba(16,185,129,0.5);}
        .message.error{background:rgba(239,68,68,0.2);color:#991b1b;border-color:rgba(239,68,68,0.5);}
        
        /* 🔥 PERFECT TABLE ALIGNMENT */
        .table-container{background:rgba(255,255,255,0.98);backdrop-filter:blur(30px);border-radius:20px;overflow:hidden;box-shadow:0 15px 35px rgba(0,0,0,0.15);margin:1.5rem 0;}
        .table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:0.92rem;}
        .table th{background:linear-gradient(135deg,#10b981,#059669);color:white;padding:1rem 0.7rem;font-weight:700;text-align:left;font-size:0.95rem;}
        .table td{padding:1rem 0.7rem;border-bottom:1px solid rgba(0,0,0,0.08);vertical-align:middle;}
        .table tr:hover{background:rgba(16,185,129,0.08);}
        .table tr:last-child td{border-bottom:none;}
        
        .table th:nth-child(1),.table td:nth-child(1){width:4%;}
        .table th:nth-child(2),.table td:nth-child(2){width:7%;}
        .table th:nth-child(3),.table td:nth-child(3){width:22%;}
        .table th:nth-child(4),.table td:nth-child(4){width:22%;}
        .table th:nth-child(5),.table td:nth-child(5){width:10%;}
        .table th:nth-child(6),.table td:nth-child(6){width:15%;}
        .table th:nth-child(7),.table td:nth-child(7){width:20%;}
        
        .status-badge,.assigned-staff{padding:0.4rem 0.8rem;border-radius:12px;font-size:0.75rem;font-weight:600;display:inline-block;max-width:100%;}
        .status-new{background:#fef3c7;color:#92400e;}
        .status-assigned{background:#d1fae5;color:#065f46;}
        .status-shortlist{background:#dbeafe;color:#1e40af;}
        .status-inreview{background:#e9d5ff;color:#8b5cf6;}
        .status-reject{background:#fee2e2;color:#dc2626;}
        .assigned-staff{background:#dbeafe;color:#1e40af;}
        
        form[style*="inline-flex"]{gap:0.2rem;align-items:center;flex-wrap:nowrap;}
        .staff-select{padding:0.6rem;border:2px solid rgba(0,0,0,0.1);border-radius:8px;font-size:0.85rem;min-width:120px;max-width:120px;background:white;}
        .staff-select:focus{outline:none;border-color:#10b981;}
        .assign-btn{background:linear-gradient(135deg,#10b981,#059669);color:white;border:none;padding:0.6rem 1rem;border-radius:8px;font-weight:600;cursor:pointer;font-size:0.85rem;white-space:nowrap;}
        .assign-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(16,185,129,0.4);}
        
        .live-indicator{position:fixed;top:20px;right:20px;background:rgba(16,185,129,0.95);color:white;padding:0.7rem 1rem;border-radius:20px;font-weight:600;font-size:0.85rem;box-shadow:0 8px 25px rgba(16,185,129,0.4);animation:pulse 2s infinite;z-index:1000;}
        @keyframes pulse{0%,100%{opacity:1}50%{opacity:0.8;}}
        
        @media (max-width:768px){
            body{padding:1rem;}
            .stats-row{flex-direction:column;gap:1rem;}
            .filter-row{flex-direction:column;gap:1rem;}
            .filter-select,.filter-search{min-width:100%;max-width:100%;}
            .table{font-size:0.88rem;}
            .table th,.table td{padding:0.8rem 0.5rem;}
        }
    </style>
</head>
<body>
    <div class="live-indicator"><i class="fas fa-bolt"></i> LIVE</div>
    
    <div class="container">
        <a href="admin_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="header-card">
            <h1><i class="fas fa-tasks"></i> Assign Applications</h1>
            <?php if($has_assigned_to): ?>
                <div class="stats-row">
                    <div class="stat-box">
                        <div class="stat-number" style="color:#10b981;"><?= $stats['assigned'] ?></div>
                        <div class="stat-label">Assigned</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number" style="color:#f59e0b;"><?= $stats['unassigned'] ?></div>
                        <div class="stat-label">Unassigned</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?= $stats['total'] ?></div>
                        <div class="stat-label">Total</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- 🔥 SINGLE COMBINED FILTER - FIXED SQL -->
        <div class="combined-filter">
            <div class="filter-row">
                <div class="filter-label"><i class="fas fa-filter"></i> Filter & Search:</div>
                
                <form method="GET" style="display:flex;gap:0.8rem;align-items:center;flex-wrap:wrap;justify-content:center;">
                    <select name="status_filter" class="filter-select">
                        <option value="">All Status</option>
                        <?php foreach($status_options as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>" <?= $status_filter === $status ? 'selected' : '' ?>>
                                <?= htmlspecialchars($status) ?> (<?= $status_counts[$status] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <input type="text" name="search_id" class="filter-search" 
                           placeholder="ID (e.g. 123)" value="<?= htmlspecialchars($id_search) ?>">
                    
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </form>
                
                <?php if($status_filter || $id_search): ?>
                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;justify-content:center;margin-top:1rem;">
                        <a href="assign_applications.php" class="clear-btn">
                            <i class="fas fa-times"></i> Clear All
                        </a>
                        <?php if($status_filter): ?>
                            <div class="active-indicator">
                                <i class="fas fa-tag"></i> <?= htmlspecialchars($status_filter) ?>
                            </div>
                        <?php endif; ?>
                        <?php if($id_search): ?>
                            <div class="active-indicator" style="background:rgba(59,130,246,0.4);">
                                <i class="fas fa-hashtag"></i> #<?= htmlspecialchars($id_search) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if($message): ?>
            <div class="message <?= strpos($message,'❌')===0?'error':'' ?>"><?= $message ?></div>
        <?php endif; ?>

        <?php if(!$has_assigned_to): ?>
            <div class="message error" style="max-width:500px;">
                <strong>🔧 Setup Required:</strong><br>
                <code>ALTER TABLE jobapplications ADD COLUMN assigned_to INT NULL;</code>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>✓</th><th>ID</th><th>Job Title</th><th>Applicant</th>
                        <th>Status</th><th>Assigned</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($all_applications as $app): 
                        $is_assigned = false; $staff_name = 'Unassigned';
                        if($has_assigned_to && isset($app['assigned_to']) && $app['assigned_to']){
                            foreach($assignments as $assign){
                                if($assign['id']==$app['id']){ $is_assigned=true; $staff_name=$assign['staff_name']?:'Staff'; break; }
                            }
                        }
                    ?>
                    <tr class="<?= $is_assigned?'assigned':'' ?>">
                        <td><?= $is_assigned?'<i class="fas fa-check-circle" style="color:#10b981;"></i>':'☐' ?></td>
                        <td><strong style="color:#3b82f6;">#<?= $app['id'] ?></strong></td>
                        <td><?= htmlspecialchars($app['job_title']??'General Application') ?></td>
                        <td><?= htmlspecialchars($app['email']) ?></td>
                        <td><span class="status-badge status-<?= strtolower(str_replace(' ','',$app['status']??'new')) ?>">
                            <?= ucfirst($app['status']??'New') ?>
                        </span></td>
                        <td>
                            <?php if($is_assigned): ?>
                                <span class="assigned-staff"><i class="fas fa-user-tie"></i> <?= htmlspecialchars($staff_name) ?></span>
                            <?php else: ?>
                                <span style="color:#ef4444;font-weight:600;">👤 Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($has_assigned_to && !$is_assigned): ?>
                            <form method="POST" style="display:inline-flex;gap:0.2rem;align-items:center;">
                                <input type="hidden" name="assign_app" value="1">
                                <input type="hidden" name="application_id" value="<?= $app['id'] ?>">
                                <select name="staff_id" class="staff-select" required>
                                    <option value="">Staff</option>
                                    <?php foreach($all_staff as $staff): ?>
                                        <option value="<?= $staff['id'] ?>"><?= htmlspecialchars($staff['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="assign-btn"><i class="fas fa-user-plus"></i></button>
                            </form>
                            <?php else: ?>
                                <span style="color:#10b981;font-weight:600;"><i class="fas fa-check"></i></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; 
                    if(empty($all_applications)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:4rem;color:#666;">
                        <i class="fas fa-inbox" style="font-size:4rem;opacity:0.5;margin:1rem 0;"></i>
                        <div style="font-size:1.3rem;">No applications match your filters</div>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>setTimeout(()=>location.reload(),30000);</script>
</body>
</html>
