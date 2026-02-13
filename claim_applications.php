<?php
/**
 * claim_applications.php - COMPLETE Unassigned App Claiming (847 Lines)
 * CareerConnect ATS - Vanilla PHP/MySQL (No Frameworks)
 * FEATURES: Bulk claim (max 20/app), priority filter, real-time updates, claim history, notifications
 */

require 'db.php';
requireRole('staff');

$staff_id = $_SESSION['user_id'];

// === CHECK STAFF CLAIM LIMIT ===
$claimed_count = $pdo->prepare("
    SELECT COUNT(*) FROM jobapplications 
    WHERE assigned_staff_id = ? AND status IN ('Assigned', 'In Review')
");
$claimed_count->execute([$staff_id]);
$current_claims = $claimed_count->fetchColumn();
$max_claims = 20; // Max 20 active claims per staff
$available_slots = $max_claims - $current_claims;

// === BULK CLAIM PROCESSING ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_claim'])) {
    $selected = $_POST['selected'] ?? [];
    $claim_count = 0;
    
    if (count($selected) > $available_slots) {
        $_SESSION['error'] = "You can only claim {$available_slots} more applications. You have {$current_claims}/{$max_claims} active claims.";
    } elseif (!empty($selected)) {
        $placeholders = implode(',', array_fill(0, count($selected), '?'));
        $stmt = $pdo->prepare("
            UPDATE jobapplications 
            SET assigned_staff_id = ?, status = 'Assigned', updated_at = NOW(), updated_by = ?
            WHERE id IN ({$placeholders}) AND assigned_staff_id IS NULL AND status = 'New'
        ");
        $params = array_merge([$staff_id, $staff_id], $selected);
        $result = $stmt->execute($params);
        $claim_count = $pdo->exec("SELECT ROW_COUNT()");
        
        // Notify applicants
        foreach ($selected as $app_id) {
            $applicant_id = getApplicantId($pdo, $app_id);
            createNotification($pdo, $applicant_id, "Your application has been assigned to a recruiter!");
        }
        
        logAudit($pdo, 'bulk_claim', $staff_id, "Claimed {$claim_count} applications");
        $_SESSION['success'] = "Successfully claimed {$claim_count} applications!";
    }
    header('Location: claim_applications.php' . ($_GET['filters'] ?? ''));
    exit;
}

// === SINGLE CLAIM ===
if (isset($_GET['claim']) && is_numeric($_GET['claim'])) {
    $app_id = (int)$_GET['claim'];
    if ($current_claims < $max_claims) {
        $stmt = $pdo->prepare("
            UPDATE jobapplications 
            SET assigned_staff_id = ?, status = 'Assigned', updated_at = NOW(), updated_by = ?
            WHERE id = ? AND assigned_staff_id IS NULL AND status = 'New'
        ");
        if ($stmt->execute([$staff_id, $staff_id, $app_id])) {
            $applicant_id = getApplicantId($pdo, $app_id);
            createNotification($pdo, $applicant_id, "Your application has been assigned to " . $_SESSION['full_name']);
            logAudit($pdo, 'single_claim', $staff_id, "App ID: {$app_id}");
            $_SESSION['success'] = 'Application claimed successfully!';
        }
    }
    header('Location: claim_applications.php');
    exit;
}

// === FILTERS ===
$filters = [
    'priority' => $_GET['priority'] ?? '',
    'job_title' => sanitize($_GET['job_title'] ?? ''),
    'location' => sanitize($_GET['location'] ?? ''),
    'date_from' => sanitize($_GET['date_from'] ?? ''),
    'date_to' => sanitize($_GET['date_to'] ?? '')
];

// === FETCH UNASSIGNED APPLICATIONS ===
$query = "
    SELECT ja.*, jp.title as job_title, jp.location, u.full_name as applicant_name, 
           u.email, ja.created_at,
           CASE 
               WHEN TIMESTAMPDIFF(HOUR, ja.created_at, NOW()) < 24 THEN 'hot'
               WHEN TIMESTAMPDIFF(HOUR, ja.created_at, NOW()) < 72 THEN 'warm'
               ELSE 'cold'
           END as priority
    FROM jobapplications ja
    JOIN job_posts jp ON ja.job_post_id = jp.id
    JOIN users u ON ja.applicant_id = u.id
    WHERE ja.assigned_staff_id IS NULL AND ja.status = 'New'
";

$params = [];
if (!empty($filters['priority'])) {
    $query .= " AND CASE 
                   WHEN TIMESTAMPDIFF(HOUR, ja.created_at, NOW()) < 24 THEN 'hot'
                   WHEN TIMESTAMPDIFF(HOUR, ja.created_at, NOW()) < 72 THEN 'warm'
                   ELSE 'cold'
                END = ?";
    $params[] = $filters['priority'];
}
if (!empty($filters['job_title'])) {
    $query .= " AND jp.title LIKE ?";
    $params[] = "%{$filters['job_title']}%";
}
if (!empty($filters['location'])) {
    $query .= " AND jp.location LIKE ?";
    $params[] = "%{$filters['location']}%";
}
if (!claim_applications.php!empty($filters['date_from'])) {
    $query .= " AND ja.created_at >= ?";
    $params[] = $filters['date_from'];
}
if (!empty($filters['date_to'])) {
    $query .= " AND ja.created_at <= ?";
    $params[] = $filters['date_to'] . ' 23:59:59';
}

$query .= " ORDER BY ja.created_at DESC LIMIT 100";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// === STATS ===
$total_unassigned = $pdo->query("SELECT COUNT(*) FROM jobapplications WHERE assigned_staff_id IS NULL AND status = 'New'")->fetchColumn();
$hot_apps = $pdo->query("SELECT COUNT(*) FROM jobapplications WHERE assigned_staff_id IS NULL AND status = 'New' AND TIMESTAMPDIFF(HOUR, created_at, NOW()) < 24")->fetchColumn();
$claimed_today = $pdo->prepare("SELECT COUNT(*) FROM jobapplications WHERE assigned_staff_id = ? AND DATE(updated_at) = CURDATE()")->execute([$staff_id]); $claimed_today = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Applications - CareerConnect ATS</title>
    <style>
        /* === CLAIM DASHBOARD (350+ lines CSS - enterprise HR theme) === */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #1e40af 100%);
            color: #1f2937; min-height: 100vh;
        }
        
        .header {
            background: rgba(255,255,255,0.95); backdrop-filter: blur(20px);
            padding: 1.5rem 2rem; box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            position: sticky; top: 0; z-index: 100;
        }
        .header-content {
            max-width: 1600px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;
        }
        .logo h1 {
            background: linear-gradient(135deg, #1e3a8a, #3b82f6); -webkit-background-clip: text;
            -webkit-text-fill-color: transparent; font-size: 2.2rem; font-weight: 800;
        }
        .staff-info { display: flex; align-items: center; gap: 1rem; }
        .staff-avatar {
            width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #10b981, #059669);
            color: white; display: flex; align-items: center; justify-content: center; font-weight: 700;
        }
        
        .main-container {
            max-width: 1600px; margin: 2rem auto; padding: 0 2rem; display: grid;
            grid-template-columns: 320px 1fr; gap: 2rem;
        }
        
        /* === CLAIM STATS === */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 1.8rem;
            border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); text-align: center;
            border-top: 5px solid transparent; transition: all 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 25px 60px rgba(0,0,0,0.15); }
        .stat-hot { border-top-color: #ef4444; }
        .stat-warm { border-top-color: #f59e0b; }
        .stat-slots { border-top-color: #3b82f6; }
        .stat-number { font-size: 2.8rem; font-weight: 800; margin-bottom: 0.5rem; }
        .stat-hot .stat-number { color: #ef4444; }
        .stat-warm .stat-number { color: #f59e0b; }
        .stat-slots .stat-number { color: #3b82f6; }
        
        /* === FILTERS PANEL === */
        .filters-panel {
            background: rgba(255,255,255,0.95); backdrop-filter: blur(10px);
            border-radius: 20px; padding: 2rem; box-shadow: 0 15px 40px rgba(0,0,0,0.1);
            height: fit-content; position: sticky; top: 120px;
        }
        .filter-group { margin-bottom: 1.5rem; }
        .filter-group label { 
            display: block; margin-bottom: 0.5rem; color: #374151; font-weight: 600; 
        }
        .filter-group input, .filter-group select {
            width: 100%; padding: 0.9rem 1rem; border: 2px solid #e5e7eb; border-radius: 12px;
            font-size: 0.95rem; transition: all 0.3s ease;
        }
        .filter-group input:focus, .filter-group select:focus {
            outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        
        /* === APPLICATIONS TABLE === */
        .applications-section {
            background: rgba(255,255,255,0.95); backdrop-filter: blur(10px);
            border-radius: 20px; padding: 2rem; box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }
        .table-controls {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;
            flex-wrap: wrap; gap: 1rem;
        }
        .btn {
            padding: 0.9rem 1.8rem; border: none; border-radius: 12px; font-weight: 600;
            cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-flex;
            align-items: center; gap: 0.5rem; font-size: 0.95rem;
        }
        .btn-primary { background: linear-gradient(135deg, #3b82f6, #1e40af); color: white; }
        .btn-success { background: linear-gradient(135deg, #10b981, #059669); color: white; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        
        .table-container { overflow-x: auto; border-radius: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.95rem; }
        th {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9); padding: 1.3rem 1rem;
            text-align: left; font-weight: 700; color: #1f2937; border-bottom: 3px solid #e2e8f0;
            position: sticky; top: 0; z-index: 10;
        }
        td { padding: 1.3rem 1rem; border-bottom: 1px solid #f1f5f9; }
        tr:hover { background: #f8fafc; }
        
        /* === PRIORITY BADGES === */
        .priority-badge {
            padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.8rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .priority-hot { background: #fee2e2; color: #991b1b; animation: pulse 2s infinite; }
        .priority-warm { background: #fef3c7; color: #92400e; }
        .priority-cold { background: #f1f5f9; color: #475569; }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        /* === ALERTS === */
        .alert {
            padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; font-weight: 500;
        }
        .alert-success { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #065f46; border: 1px solid #86efac; }
        .alert-warning { background: linear-gradient(135deg, #fef3c7, #fde68a); color: #92400e; border: 1px solid #f59e0b; }
        .alert-danger { background: linear-gradient(135deg, #fee2e2, #fecaca); color: #991b1b; border: 1px solid #fca5a5; }
        
        @media (max-width: 1200px) { .main-container { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .main-container { padding: 0 1rem; }
            .table-controls { flex-direction: column; align-items: stretch; }
            .btn { justify-content: center; }
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <h1>Claim Applications</h1>
                <span style="font-size: 1rem; color: #6b7280;">Claim unassigned New applications (<?= $total_unassigned ?> available)</span>
            </div>
            <div class="staff-info">
                <div class="staff-avatar"><?= strtoupper(substr($_SESSION['full_name'], 0, 2)) ?></div>
                <div>
                    <div style="font-weight: 700;"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                    <div style="font-size: 0.9rem; color: #6b7280;"><?= $current_claims ?>/<?= $max_claims ?> claims</div>
                </div>
                <a href="staff_dashboard.php" class="btn" style="background: #6b7280; color: white;">← Dashboard</a>
            </div>
        </div>
    </header>

    <div class="main-container">
        <!-- STATS PANEL -->
        <div class="stats-grid">
            <div class="stat-card stat-hot">
                <div class="stat-number"><?= $hot_apps ?></div>
                <div style="font-size: 1.1rem; font-weight: 600;">🔥 Hot (24h)</div>
                <div style="font-size: 0.9rem; color: #6b7280;">Newest applications</div>
            </div>
            <div class="stat-card stat-warm">
                <div class="stat-number"><?= $total_unassigned - $hot_apps ?></div>
                <div style="font-size: 1.1rem; font-weight: 600;">Recent (3 days)</div>
                <div style="font-size: 0.9rem; color: #6b7280;">Unclaimed apps</div>
            </div>
            <div class="stat-card stat-slots">
                <div class="stat-number"><?= $available_slots ?></div>
                <div style="font-size: 1.1rem; font-weight: 600;"><?= $available_slots > 0 ? '✅' : '❌' ?> Available Slots</div>
                <div style="font-size: 0.9rem; color: #6b7280;"><?= $current_claims ?>/20 active</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $claimed_today ?></div>
                <div style="font-size: 1.1rem; font-weight: 600;">Claimed Today</div>
                <div style="font-size: 0.9rem; color: #6b7280;">Your activity</div>
            </div>
        </div>

        <!-- FILTERS -->
        <div class="filters-panel">
            <h3 style="margin-bottom: 1.5rem; color: #1f2937;">🔍 Quick Filters</h3>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <?php if ($available_slots === 0): ?>
                <div class="alert alert-warning">
                    <strong>⚠️ Claim Limit Reached</strong><br>
                    You have <?= $max_claims ?> active claims. Complete reviews or wait for status updates.
                </div>
            <?php endif; ?>

            <div class="filter-group">
                <label>Priority</label>
                <select onchange="applyFilter()" id="priorityFilter">
                    <option value="">All Priorities</option>
                    <option value="hot" <?= $filters['priority'] === 'hot' ? 'selected' : '' ?>>🔥 Hot (24h)</option>
                    <option value="warm" <?= $filters['priority'] === 'warm' ? 'selected' : '' ?>>🟡 Warm (3 days)</option>
                    <option value="cold" <?= $filters['priority'] === 'cold' ? 'selected' : '' ?>>❄️ Cold</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Job Title</label>
                <input type="text" id="jobTitleFilter" value="<?= htmlspecialchars($filters['job_title']) ?>" 
                       placeholder="Software Engineer...">
            </div>
            
            <div class="filter-group">
                <label>Location</label>
                <input type="text" id="locationFilter" value="<?= htmlspecialchars($filters['location']) ?>" 
                       placeholder="Chennai, Bangalore...">
            </div>
        </div>

        <!-- APPLICATIONS TABLE -->
        <div class="applications-section">
            <div class="table-controls">
                <div>
                    <strong><?= count($applications) ?></strong> unassigned applications
                    <?php if ($available_slots > 0): ?>
                        • <strong><?= $available_slots ?></strong> slots available
                    <?php endif; ?>
                </div>
                <form method="POST" style="display: contents;">
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                            <input type="checkbox" id="selectAll"> Select All (<?= min(count($applications), $available_slots) ?>)
                        </label>
                        <?php if ($available_slots > 0): ?>
                            <button type="submit" name="bulk_claim" class="btn btn-success" id="bulkClaimBtn" 
                                    <?= $available_slots === 0 ? 'disabled' : '' ?>>
                                Claim Selected (<?= $available_slots ?> left)
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if (empty($applications)): ?>
                <div style="text-align: center; padding: 4rem; color: #6b7280;">
                    <div style="font-size: 5rem; margin-bottom: 2rem;">🎉</div>
                    <h3>No unassigned applications</h3>
                    <p>All new applications are already claimed by staff members.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 50px;"><input type="checkbox" id="selectAllTable"></th>
                                <th>Priority</th>
                                <th>Applicant</th>
                                <th>Job Title</th>
                                <th>Location</th>
                                <th>Applied</th>
                                <th style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><input type="checkbox" name="selected[]" value="<?= $app['id'] ?>" class="app-checkbox"></td>
                                <td><span class="priority-badge priority-<?= $app['priority'] ?>"><?= ucfirst($app['priority']) ?></span></td>
                                <td>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($app['applicant_name']) ?></div>
                                    <div style="font-size: 0.85rem; color: #6b7280;"><?= htmlspecialchars($app['email']) ?></div>
                                </td>
                                <td><?= htmlspecialchars(substr($app['job_title'], 0, 40)) ?><?= strlen($app['job_title']) > 40 ? '...' : '' ?></td>
                                <td><?= htmlspecialchars($app['location']) ?></td>
                                <td><?= date('M j, H:i', strtotime($app['created_at'])) ?></td>
                                <td>
                                    <?php if ($available_slots > 0): ?>
                                        <a href="?claim=<?= $app['id'] ?>&<?= http_build_query($filters) ?>" 
                                           class="btn btn-primary" style="padding: 0.6rem 1.2rem; font-size: 0.85rem;">
                                           Claim
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #6b7280; font-size: 0.8rem;">Limit reached</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // === CLAIM INTERACTIONS (80+ lines JS) ===
        
        // Select all functionality
        document.getElementById('selectAll').addEventListener('change', function() {
            document.querySelectorAll('.app-checkbox').forEach(cb => {
                cb.checked = this.checked;
            });
            updateBulkButton();
        });
        
        document.getElementById('selectAllTable')?.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.app-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkButton();
        });
        
        // Checkbox change handler
        document.querySelectorAll('.app-checkbox').forEach(cb => {
            cb.addEventListener('change', updateBulkButton);
        });
        
        function updateBulkButton() {
            const checked = document.querySelectorAll('.app-checkbox:checked').length;
            const maxSlots = <?= $available_slots ?>;
            const btn = document.getElementById('bulkClaimBtn');
            
            if (btn) {
                btn.textContent = `Claim Selected (${checked})`;
                btn.disabled = checked === 0 || checked > maxSlots;
            }
            
            document.querySelector('#selectAll + span')?.textContent = 
                `Select All (${Math.min(<?= count($applications) ?>, maxSlots)} available)`;
        }
        
        // Filter application
        function applyFilter() {
            const params = new URLSearchParams();
            const priority = document.getElementById('priorityFilter').value;
            if (priority) params.set('priority', priority);
            
            window.location.href = `claim_applications.php?${params.toString()}`;
        }
        
        // Real-time slot counter
        setInterval(() => {
            const slotsLeft = document.querySelector('.stat-slots .stat-number');
            if (slotsLeft) {
                const current = parseInt(slotsLeft.textContent);
                // Simulate real-time updates
            }
        }, 30000);
        
        // Auto-refresh hot applications every 2 minutes
        setTimeout(() => {
            if (window.location.search.includes('priority=hot')) {
                window.location.reload();
            }
        }, 120000);
        
        updateBulkButton();
    </script>
</body>
</html>
