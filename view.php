<?php
session_start();
require_once 'config.php';

try {
    $pdo = new PDO('mysql:host=localhost;dbname=careerconnect;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database Connection FAILED');
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['staff', 'admin'])) {
    header('Location: login.php');
    exit;
}

$app_id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status']) && $app_id > 0) {
    $input_status = trim($_POST['status']);
    
    $status_map = [
        'Shortlist' => 'Shortlisted',
        'In Review' => 'In Review', 
        'Reject'    => 'Rejected'
    ];

    if (isset($status_map[$input_status])) {
        $final_status = $status_map[$input_status];
        
        $stmt = $pdo->prepare("
            UPDATE jobapplications 
            SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$final_status, $app_id]);
        
        $_SESSION['status_success'] = "Status updated to '$final_status'!";
        header("Location: view.php?id=$app_id");
        exit;
    }
}

$user_name = $_SESSION['full_name'] ?? 'Staff';

if ($app_id <= 0) {
    header('Location: staff_dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM jobapplications WHERE id = ? LIMIT 1");
$stmt->execute([$app_id]);
$applicant = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applicant #<?php echo $app_id; ?> | CareerConnect ATS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-green: #10b981;
            --green-dark: #059669;
            --glass-bg: rgba(255,255,255,0.13);
            --glass-border: rgba(255,255,255,0.25);
            --text-light: rgba(255,255,255,0.95);
            --text-muted: rgba(255,255,255,0.7);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--green-dark) 50%, #047857 100%);
            min-height: 100vh; padding: 2rem; color: white;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        
        .header {
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            padding: 3rem 4rem;
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            box-shadow: 0 35px 80px rgba(0,0,0,0.25);
        }
        .back-btn {
            position: absolute;
            left: 4rem;
            top: 3rem;
            background: rgba(255,255,proper255,0.2);
            color: white;
            padding: 1rem 2rem;
            border-radius: 24px;
            text-decoration: none;
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255,255,255,0.4);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            transition: all 0.3s;
        }
        .back-btn:hover { transform: translateY(-2px); box-shadow: 0 15px 35px rgba(255,255,255,0.2); }
        .app-id-badge {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 800;
            display: inline-block;
        }
        .header h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, white, #f0f9ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 1rem 0;
        }
        
        .status-header {
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            padding: 3rem;
            text-align: center;
            margin-bottom: 3rem;
        }
        .applicant-name {
            font-size: 2.8rem;
            font-weight: 900;
            background: linear-gradient(135deg, white, #e6fffa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        .status-badge {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 1rem;
            padding: 1.2rem 2.5rem;
            border-radius: 50px;
            font-size: 1.3rem;
            font-weight: 800;
        }
        .status-new { background: rgba(255,255,255,0.2); color: var(--text-light); border: 2px solid rgba(255,255,255,0.4); }
        .status-shortlisted { background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;  border: 2px solid var(--primary-green); }
        .status-inreview { background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white; border: 2px solid #8b5cf6; }
        .status-rejected { background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white; border: 2px solid #ef4444; }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }
        .info-card {
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: 0 25px 60px rgba(0,0,0,0.2);
            border-left: 5px solid var(--primary-green);
        }
        .card-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-light);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .field-row {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background: rgba(255,255,255,0.08);
            border-radius: 16px;
        }
        .field-label {
            font-weight: 700;
            min-width: 150px;
            color: var(--text-light);
        }
        .field-value {
            flex: 1;
            color: white;
            padding: 1rem;
            background: rgba(0,0,0,0.2);
            border-radius: 12px;
        }

        .status-update-section {
            background: var(--glass-bg);
            backdrop-filter: blur(35px);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            padding: 3rem;
            box-shadow: 0 25px 60px rgba(0,0,0,0.2);
            margin-top: 2rem;
            text-align: center;
        }
        .status-dropdown-wrapper {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 1rem;
        }
        .status-dropdown-label {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--text-light);
        }
        .status-dropdown {
            padding: 1.2rem 2rem;
            font-size: 1.2rem;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 25px;
            background: rgba(255,255,255,0.15);
            color: white;
            backdrop-filter: blur(20px);
            font-weight: 700;
            min-width: 280px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .status-dropdown:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(16,185,129,0.3);
        }
        .status-dropdown option {
            background: #1f2937;
            color: white;
            padding: 1rem;
        }
        .status-update-btn {
            background: linear-gradient(135deg, var(--primary-green), var(--green-dark));
            color: white;
            border: none;
            padding: 1.2rem 3rem;
            border-radius: 25px;
            font-weight: 800;
            font-size: 1.1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            transition: all 0.3s ease;
            box-shadow: 0 15px 35px rgba(16,185,129,0.4);
        }
        .status-update-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 45px rgba(16,185,129,0.5);
        }
        .success-alert {
            background: rgba(16,185,129,0.25);
            border: 2px solid #10b981;
            border-radius: 16px;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            color: #065f46;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        @media (max-width: 1200px) {
            .info-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            body { padding: 1rem; }
            .status-dropdown { min-width: 250px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="staff_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <div style="display: flex; flex-direction: column; align-items: center; gap: 1rem;">
                <div class="app-id-badge">ID #<?php echo $app_id; ?></div>
                <h1><i class="fas fa-user-tie"></i> Applicant Details</h1>
                <div style="color: var(--text-muted); font-weight: 600;"><?php echo htmlspecialchars($user_name); ?> • Staff</div>
            </div>
        </div>

        <?php if (isset($_SESSION['status_success'])): ?>
            <div class="success-alert">
                <i class="fas fa-check-circle" style="font-size: 1.8rem; color: #10b981;"></i>
                <?php echo htmlspecialchars($_SESSION['status_success']); ?>
            </div>
            <?php unset($_SESSION['status_success']); ?>
        <?php endif; ?>

        <?php if (!$applicant): ?>
            <div style="text-align: center; max-width: 500px; margin: 0 auto; padding: 4rem 2rem; background: var(--glass-bg); border-radius: 24px; backdrop-filter: blur(20px);">
                <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #fee2e2; margin-bottom: 2rem;"></i>
                <h2 style="font-size: 2rem; margin-bottom: 1rem;">No Applicant Found</h2>
                <p style="color: var(--text-muted);">Application ID #<?php echo $app_id; ?></p>
                <a href="staff_dashboard.php" style="background: linear-gradient(135deg, var(--primary-green), var(--green-dark)); color: white; padding: 1.2rem 2.5rem; border-radius: 25px; text-decoration: none; font-weight: 700; display: inline-block; margin-top: 2rem;">Back to Dashboard</a>
            </div>
        <?php else: ?>

            <div class="status-header">
                <div class="applicant-name"><?php echo htmlspecialchars($applicant['full_name'] ?? $applicant['email'] ?? 'Unknown'); ?></div>
                <?php 
                $status_raw = trim($applicant['status'] ?? '');
                $status_class = $status_raw ? strtolower(str_replace(' ', '', $status_raw)) : 'new';
                $status_display = $status_raw ?: 'New Application';
                ?>
                <div class="status-badge status-<?php echo $status_class; ?>">
                    <i class="fas fa-circle"></i>
                    <span><?php echo htmlspecialchars($status_display); ?></span>
                </div>
                <div style="margin-top: 1.5rem; color: var(--text-muted); font-size: 1.1rem; display: flex; justify-content: center; gap: 2rem; flex-wrap: wrap;">
                    <div>📅 <?php echo date('M j, Y g:i A', strtotime($applicant['created_at'])); ?></div>
                    <div>✉️ <?php echo htmlspecialchars($applicant['email']); ?></div>
                    <div>💼 <?php echo htmlspecialchars($applicant['job_title'] ?? 'General'); ?></div>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <div class="card-title"><i class="fas fa-info-circle"></i> Basic Information</div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-user"></i> Full Name</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['full_name'] ?? '-'); ?></div>
                    </div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-envelope"></i> Email</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['email'] ?? '-'); ?></div>
                    </div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-phone"></i> Mobile</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['mobile'] ?? '-'); ?></div>
                    </div>
                </div>

                <div class="info-card">
                    <div class="card-title"><i class="fas fa-graduation-cap"></i> Academic</div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-crown"></i> Qualification</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['highest_qualification'] ?? '-'); ?></div>
                    </div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-university"></i> Institution</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['institution'] ?? '-'); ?></div>
                    </div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-star"></i> CGPA</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['cgpa'] ?? '-'); ?></div>
                    </div>
                </div>

                <div class="info-card">
                    <div class="card-title"><i class="fas fa-briefcase"></i> Experience</div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-clock"></i> Experience</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['total_experience'] ?? '-'); ?></div>
                    </div>
                    <?php if (!empty($applicant['resume_path'])): ?>
                    <div style="text-align: center; padding-top: 2rem; border-top: 2px solid rgba(255,255,255,0.1);">
                        <a href="<?php echo htmlspecialchars($applicant['resume_path']); ?>" target="_blank" style="background: linear-gradient(135deg, var(--primary-green), var(--green-dark)); color: white; padding: 1rem 2rem; border-radius: 20px; text-decoration: none; font-weight: 700; display: inline-block;">
                            <i class="fas fa-download"></i> Download Resume
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="info-card">
                    <div class="card-title"><i class="fas fa-file-alt"></i> Application</div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-briefcase"></i> Job Title</div>
                        <div class="field-value"><?php echo htmlspecialchars($applicant['job_title'] ?? '-'); ?></div>
                    </div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-calendar"></i> Applied</div>
                        <div class="field-value"><?php echo date('M j, Y g:i A', strtotime($applicant['created_at'])); ?></div>
                    </div>
                    <div class="field-row">
                        <div class="field-label"><i class="fas fa-sync"></i> Updated</div>
                        <div class="field-value"><?php echo $applicant['updated_at'] ? date('M j, Y g:i A', strtotime($applicant['updated_at'])) : 'Never'; ?></div>
                    </div>
                </div>
            </div>

            <div class="status-update-section">
                <form method="POST" class="status-dropdown-wrapper">
                    <label class="status-dropdown-label">Update Application Status</label>
                    <select name="status" class="status-dropdown" required>
                        <option value="">Select Status</option>
                        <option value="Shortlist" <?php echo ($applicant['status'] === 'Shortlisted') ? 'selected' : ''; ?>>⭐ Shortlist</option>
                        <option value="In Review" <?php echo ($applicant['status'] === 'In Review') ? 'selected' : ''; ?>>👁️ In Review</option>
                        <option value="Reject" <?php echo ($applicant['status'] === 'Rejected') ? 'selected' : ''; ?>>❌ Reject</option>
                    </select>
                    <button type="submit" class="status-update-btn">
                        <i class="fas fa-sync-alt"></i>
                        Update Status Now
                    </button>
                </form>
            </div>

        <?php endif; ?>
    </div>
</body>
</html>
