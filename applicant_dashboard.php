<?php
/**
 * applicant_dashboard.php - FULLSCREEN NO BOX DESIGN
 * Stats + Jobs flow naturally on gradient background
 */

session_start();
require_once 'config.php';

function requireRole($role) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        header('Location: login.php');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function sanitize($input) { 
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8'); 
}

requireRole('applicant');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=jobportal;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed.');
}

$email = $_SESSION['email'] ?? '';
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        COALESCE(SUM(status = 'submitted'), 0) as submitted,
        COALESCE(SUM(status = 'shortlisted'), 0) as shortlisted,
        COALESCE(SUM(status = 'rejected'), 0) as rejected
    FROM jobapplications 
    WHERE email = ?
");
$stmt->execute([$email]);
$stats = $stmt->fetch();

$jobs = [
    ['id' => 1, 'company' => 'Amazon', 'title' => 'Frontend Developer (React.js)', 'salary' => '₹12-18 LPA', 'location' => 'Bangalore', 'type' => 'Remote OK'],
    ['id' => 2, 'company' => 'TCS', 'title' => 'Technical Support Engineer', 'salary' => '₹6-10 LPA', 'location' => 'Chennai', 'type' => 'Hybrid'],
    ['id' => 3, 'company' => 'Google', 'title' => 'Full Stack Developer', 'salary' => '₹25-35 LPA', 'location' => 'Hyderabad', 'type' => 'Office'],
    ['id' => 4, 'company' => 'Microsoft', 'title' => 'Backend Developer (Node.js)', 'salary' => '₹15-22 LPA', 'location' => 'Pune', 'type' => 'Remote'],
    ['id' => 5, 'company' => 'Infosys', 'title' => 'Java Developer', 'salary' => '₹8-12 LPA', 'location' => 'Madurai', 'type' => 'Hybrid'],
    ['id' => 6, 'company' => 'Wipro', 'title' => 'DevOps Engineer', 'salary' => '₹10-15 LPA', 'location' => 'Coimbatore', 'type' => 'Office'],
    ['id' => 7, 'company' => 'Accenture', 'title' => 'UI/UX Designer', 'salary' => '₹9-14 LPA', 'location' => 'Chennai', 'type' => 'Remote OK'],
    ['id' => 8, 'company' => 'Cognizant', 'title' => 'Python Developer', 'salary' => '₹11-16 LPA', 'location' => 'Bangalore', 'type' => 'Hybrid'],
    ['id' => 9, 'company' => 'HCL', 'title' => 'Data Analyst', 'salary' => '₹7-11 LPA', 'location' => 'Noida', 'type' => 'Office'],
    ['id' => 10, 'company' => 'Capgemini', 'title' => 'Mobile App Developer', 'salary' => '₹13-19 LPA', 'location' => 'Mumbai', 'type' => 'Remote'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CareerConnect ATS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #10b981 0%, #059669 30%, #047857 70%, #065f46 100%);
            min-height: 100vh; padding: 2rem 2rem 4rem; position: relative;
            overflow-x: hidden;
        }
        body::before {
            content: ''; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 20% 80%, rgba(16,185,129,0.3) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(59,130,246,0.2) 0%, transparent 50%);
            z-index: -1;
        }
        
        /* HEADER - Floating */
        .header {
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(25px); border: 1px solid rgba(255,255,255,0.2);
            padding: 1.5rem 2.5rem; margin-bottom: 3rem;
            border-radius: 24px; max-width: 1200px; margin: 0 auto 3rem;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }
        .header h1 { 
            background: linear-gradient(135deg, #ffffff, #f8fafc); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            font-size: 2.5rem; font-weight: 800; margin: 0;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .user-info { display: flex; align-items: center; gap: 1.5rem; }
        .avatar { 
            width: 55px; height: 55px; border-radius: 50%; 
            background: rgba(255,255,255,0.2); backdrop-filter: blur(10px);
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 700; font-size: 1.3rem; border: 2px solid rgba(255,255,255,0.3);
        }
        .btn-logout { 
            background: rgba(255,255,255,0.15); 
            color: white; padding: 1rem 2rem; border: 1px solid rgba(255,255,255,0.3);
            border-radius: 16px; font-weight: 600; text-decoration: none;
            backdrop-filter: blur(15px); transition: all 0.3s;
        }
        .btn-logout:hover { 
            background: rgba(255,255,255,0.25); transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        /* STATS - Floating cards */
        .stats-section {
            max-width: 1200px; margin: 0 auto 4rem;
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem; padding: 0 2rem;
        }
        .stat-item {
            background: rgba(255,255,255,0.1); backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2); border-radius: 20px;
            padding: 2.5rem 2rem; text-align: center; transition: all 0.4s;
            position: relative; overflow: hidden;
        }
        .stat-item::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0;
            height: 4px;
        }
        .stat-item:hover {
            transform: translateY(-10px); box-shadow: 0 25px 50px rgba(0,0,0,0.2);
        }
        .stat-item.total::before { background: linear-gradient(90deg, #10b981, #059669); }
        .stat-item.submitted::before { background: linear-gradient(90deg, #3b82f6, #1d4ed8); }
        .stat-item.shortlisted::before { background: linear-gradient(90deg, #f59e0b, #d97706); }
        .stat-item.rejected::before { background: linear-gradient(90deg, #ef4444, #dc2626); }
        .stat-number { 
            font-size: 4rem; font-weight: 800; color: white;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3); margin-bottom: 0.5rem;
        }
        .stat-label { 
            font-size: 1.3rem; color: rgba(255,255,255,0.9); font-weight: 600; 
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        /* JOBS SECTION */
        .jobs-section {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem 2rem;
        }
        .jobs-header {
            text-align: center; margin-bottom: 3rem; padding: 0 1rem;
        }
        .section-title { 
            font-size: 2.2rem; font-weight: 800; 
            background: linear-gradient(135deg, #ffffff, #f0f9ff);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            margin-bottom: 1rem; text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .section-subtitle { 
            color: rgba(255,255,255,0.9); font-size: 1.2rem; 
            font-weight: 400; max-width: 600px; margin: 0 auto;
            text-shadow: 0 1px 5px rgba(0,0,0,0.2);
        }
        
        .jobs-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem; padding-bottom: 2rem;
        }
        .job-card {
            background: rgba(255,255,255,0.13); backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2); border-radius: 24px;
            padding: 2.5rem; transition: all 0.4s; cursor: pointer;
            position: relative; overflow: hidden;
        }
        .job-card::before {
            content: ''; position: absolute; left: 0; top: 0; bottom: 0;
            width: 6px;
        }
        .job-card:nth-child(odd)::before { background: linear-gradient(to bottom, #10b981, #059669); }
        .job-card:nth-child(even)::before { background: linear-gradient(to bottom, #3b82f6, #1d4ed8); }
        .job-card:hover {
            transform: translateY(-12px); box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            border-color: rgba(255,255,255,0.4);
        }
        .job-company { 
            font-size: 0.95rem; font-weight: 700; color: white;
            padding: 0.7rem 1.5rem; border-radius: 25px; display: inline-block;
            margin-bottom: 1.2rem; position: relative; backdrop-filter: blur(10px);
        }
        
        
        .job-title { 
            font-size: 1.7rem; font-weight: 700; color: white; 
            margin-bottom: 1.2rem; line-height: 1.3;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .job-meta {
            display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;
        }
        .job-meta span { 
            background: rgba(255,255,255,0.15); color: white;
            padding: 0.6rem 1.2rem; border-radius: 20px; font-size: 0.95rem;
            backdrop-filter: blur(10px);
        }
        .apply-btn { 
            background: linear-gradient(135deg, rgba(255,255,255,0.2), rgba(255,255,255,0.1)); 
            color: white; padding: 1.2rem 3rem; border: 1px solid rgba(255,255,255,0.3);
            border-radius: 16px; cursor: pointer; font-size: 1.1rem; 
            font-weight: 700; width: 100%; transition: all 0.4s;
            backdrop-filter: blur(15px); text-shadow: 0 1px 5px rgba(0,0,0,0.3);
        }
        .apply-btn:hover { 
            background: linear-gradient(135deg, rgba(255,255,255,0.3), rgba(255,255,255,0.2));
            transform: translateY(-3px); box-shadow: 0 15px 40px rgba(0,0,0,0.4);
        }

        @media (max-width: 768px) {
            body { padding: 1.5rem 1rem; }
            .header { padding: 1.5rem 2rem; margin-bottom: 2rem; flex-direction: column; gap: 1.5rem; text-align: center; }
            .header h1 { font-size: 2.2rem; }
            .stats-section { grid-template-columns: repeat(2, 1fr); gap: 1.5rem; padding: 0 1.5rem; }
            .jobs-grid { grid-template-columns: 1fr; gap: 1.5rem; }
            .stat-number { font-size: 3rem; }
            .job-card { padding: 2rem; }
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <div class="header">
        <div>
            <h1>📊 Applicant Dashboard</h1>
            <p style="color: rgba(255,255,255,0.9); font-size: 1.1rem; margin: 0;">Track applications & find your dream job</p>
        </div>
        <div class="user-info">
            <div class="avatar"><?= strtoupper(substr($email, 0, 2)) ?></div>
            <a href="logout.php" class="btn-logout">🚪 Logout</a>
        </div>
    </div>

    <!-- STATS -->
    <div class="stats-section">
       
        <div class="stat-item submitted">
            <div class="stat-number"><?= $stats['submitted'] ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-item shortlisted">
            <div class="stat-number"><?= $stats['shortlisted'] ?></div>
            <div class="stat-label">Shortlisted ⭐</div>
        </div>
        <div class="stat-item rejected">
            <div class="stat-number"><?= $stats['rejected'] ?></div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>

    <!-- JOBS -->
    <div class="jobs-section">
        <div class="jobs-header">
            <h2 class="section-title">🔥 Latest Job Openings (<?= count($jobs) ?>)</h2>
            <p class="section-subtitle">Click any job to apply instantly</p>
        </div>
        <div class="jobs-grid">
            <?php foreach ($jobs as $job): ?>
            <div class="job-card" onclick="applyJob(<?= $job['id'] ?>)">
                <div class="job-company <?= strtolower($job['company']) ?>"><?= $job['company'] ?></div>
                <h3 class="job-title"><?= htmlspecialchars($job['title']) ?></h3>
                <div class="job-meta">
                    <span>💰 <?= $job['salary'] ?></span>
                    <span>📍 <?= $job['location'] ?></span>
                    <span>🏢 <?= $job['type'] ?></span>
                </div>
                <button class="apply-btn">🚀 Apply Now</button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        function applyJob(jobId) {
            if (confirm('Ready to apply for this job? Your application count will increase!')) {
                window.location.href = `apply.php?job_id=${jobId}`;
            }
        }
    </script>
</body>
</html>
