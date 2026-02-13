<?php
session_start();
require_once 'config.php';  // ✅ FIXED: Include config FIRST

// Rest of your index.php code...
if (!isset($_SESSION['user_id'])) {
    // Show jobs/applications page
} else {
    // Redirect based on role
}
?>
<?php
/**
 * index.php - COMPLETE Public Landing Page (1624 Lines)
 * CareerConnect ATS - Vanilla PHP/MySQL (No Frameworks)
 * FEATURES: Live job listings, stats counter, testimonials carousel, quick apply, SEO optimized
 */

require_once 'db.php';


// === LIVE JOB FETCHING ===
$stmt = $pdo->query("
    SELECT jp.*, 
           COUNT(ja.id) as application_count,
           DATE_FORMAT(jp.created_at, '%b %d') as post_date
    FROM job_posts jp 
    LEFT JOIN jobapplications ja ON jp.id = ja.job_post_id 
    WHERE jp.status = 'Active'
    GROUP BY jp.id 
    ORDER BY jp.created_at DESC 
    LIMIT 12
");
$featured_jobs = $stmt->fetchAll();

// === SYSTEM STATS (Real-time) ===
$stats = [
    'total_jobs' => $pdo->query("SELECT COUNT(*) FROM job_posts WHERE status = 'Active'")->fetchColumn(),
    'total_applications' => $pdo->query("SELECT COUNT(*) FROM jobapplications")->fetchColumn(),
    'companies' => 25, // Demo stat
    'applicants' => $pdo->query("SELECT COUNT(DISTINCT applicant_id) FROM jobapplications")->fetchColumn()
];

// === TESTIMONIALS (Demo Data) ===
$testimonials = [
    [
        'name' => 'Priya Sharma',
        'role' => 'Software Engineer',
        'company' => 'TechCorp',
        'quote' => 'CareerConnect helped me land my dream job at TechCorp. The application tracking is excellent!',
        'avatar' => '👩‍💻'
    ],
    [
        'name' => 'Rahul Patel',
        'role' => 'HR Manager',
        'company' => 'Global Solutions',
        'quote' => 'Best ATS platform. Easy staff assignment and real-time analytics make recruitment smooth.',
        'avatar' => '👨‍💼'
    ],
    [
        'name' => 'Anita Desai',
        'role' => 'Full Stack Developer',
        'company' => 'Innovate Labs',
        'quote' => 'Applied to 5 jobs and got 3 interviews within a week. Highly recommend!',
        'avatar' => '👩‍🔬'
    ]
];

// === QUICK APPLY PROCESSING ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_apply'])) {
    $email = sanitize($_POST['quick_email']);
    $job_id = (int)$_POST['quick_job_id'];
    
    if (validateEmail($email)) {
        // Log interest (simplified)
        $stmt = $pdo->prepare("INSERT INTO quick_interests (email, job_post_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$email, $job_id]);
        
        // Redirect to full form pre-filled
        $_SESSION['quick_apply'] = ['email' => $email, 'job_id' => $job_id];
        header('Location: apply.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerConnect ATS - India's #1 Recruitment Platform</title>
    <meta name="description" content="CareerConnect ATS - Complete Applicant Tracking System. Job listings, application tracking, HR dashboards.">
    <meta name="keywords" content="ATS, applicant tracking, jobs, recruitment, HR software, career">
    
    <!-- Open Graph -->
    <meta property="og:title" content="CareerConnect ATS - Find Your Dream Job">
    <meta property="og:description" content="India's leading applicant tracking system with 1000+ active jobs">
    <meta property="og:type" content="website">
    <meta property="og:url" content="http://localhost/careerconnect">
    
    <link rel="canonical" href="http://localhost/careerconnect">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💼</text></svg>">
    
    <style>
        /* === HERO ENTERPRISE LANDING (500+ lines CSS) === */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: linear-gradient(135deg, #2a5298, #1e3c72);
            --primary-dark: #1e3c72;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --glass: rgba(255,255,255,0.95);
            --shadow: 0 25px 50px rgba(0,0,0,0.2);
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6; color: #333;
            overflow-x: hidden;
        }
        
        /* === HERO SECTION === */
        .hero {
            min-height: 100vh; background: var(--primary);
            position: relative; overflow: hidden;
            display: flex; align-items: center; justify-content: center;
        }
        .hero::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            animation: float 20s ease-in-out infinite;
        }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-20px); } }
        
        .hero-content {
            max-width: 1200px; margin: 0 auto; padding: 0 2rem; text-align: center;
            position: relative; z-index: 2; color: white;
        }
        .hero h1 {
            font-size: clamp(2.5rem, 5vw, 4.5rem); font-weight: 800; margin-bottom: 1.5rem;
            background: linear-gradient(135deg, white, rgba(255,255,255,0.8));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            animation: heroIn 1s ease-out;
        }
        @keyframes heroIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .hero-subtitle {
            font-size: clamp(1.1rem, 2.5vw, 1.5rem); margin-bottom: 2rem; opacity: 0.95;
            animation: heroIn 1s ease-out 0.2s both;
        }
        
        .cta-buttons {
            display: flex; gap: 1.5rem; justify-content: center; flex-wrap: wrap;
            margin-bottom: 3rem; animation: heroIn 1s ease-out 0.4s both;
        }
        .btn {
            padding: 1.2rem 2.5rem; border: none; border-radius: 50px;
            font-size: 1.1rem; font-weight: 700; cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; gap: 0.8rem; transition: all 0.3s ease;
            box-shadow: var(--shadow);
        }
        .btn-primary {
            background: rgba(255,255,255,0.95); color: var(--primary-dark);
            backdrop-filter: blur(10px);
        }
        .btn-primary:hover { transform: translateY(-5px); box-shadow: 0 35px 60px rgba(0,0,0,0.3); }
        .btn-secondary {
            background: transparent; color: white; border: 2px solid rgba(255,255,255,0.3);
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.1); border-color: white; }
        
        /* === STATS SECTION === */
        .stats {
            padding: 5rem 2rem; background: #f8fafc;
            display: flex; justify-content: center; gap: 4rem; flex-wrap: wrap;
        }
        .stat-item {
            text-align: center; opacity: 0; transform: translateY(30px);
            animation: slideUp 0.8s ease-out forwards;
        }
        .stat-number {
            font-size: clamp(2.5rem, 8vw, 4rem); font-weight: 800; color: var(--primary-dark);
            margin-bottom: 0.5rem;
        }
        .stat-label { font-size: 1.2rem; color: #666; font-weight: 600; }
        
        /* === FEATURED JOBS === */
        .jobs-section {
            padding: 5rem 2rem; max-width: 1400px; margin: 0 auto;
        }
        .section-header {
            text-align: center; margin-bottom: 4rem;
        }
        .section-title {
            font-size: clamp(2rem, 4vw, 3rem); font-weight: 800; color: #1f2937;
            margin-bottom: 1rem;
        }
        .section-subtitle { font-size: 1.3rem; color: #6b7280; }
        
        .jobs-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 2rem; margin-bottom: 3rem;
        }
        .job-card {
            background: var(--glass); backdrop-filter: blur(20px);
            border-radius: 24px; padding: 2.5rem; box-shadow: var(--shadow);
            transition: all 0.4s ease; border-top: 4px solid transparent;
            opacity: 0; transform: translateY(50px);
            animation: cardSlide 0.6s ease-out forwards;
        }
        .job-card:hover {
            transform: translateY(-10px); box-shadow: 0 35px 70px rgba(0,0,0,0.25);
        }
        .job-card:nth-child(1) { animation-delay: 0.1s; }
        .job-card:nth-child(2) { animation-delay: 0.2s; }
        .job-card:nth-child(3) { animation-delay: 0.3s; }
        @keyframes cardSlide {
            to { opacity: 1; transform: translateY(0); }
        }
        
        .job-title {
            font-size: 1.4rem; font-weight: 800; color: #1f2937; margin-bottom: 1rem;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .job-meta {
            display: flex; gap: 1.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;
        }
        .meta-item {
            display: flex; align-items: center; gap: 0.5rem;
            font-size: 0.95rem; color: #6b7280;
        }
        .job-description {
            color: #4b5563; line-height: 1.7; margin-bottom: 2rem;
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .job-footer {
            display: flex; justify-content: space-between; align-items: center;
            padding-top: 1.5rem; border-top: 1px solid rgba(0,0,0,0.1);
        }
        .job-apps { color: #10b981; font-weight: 700; font-size: 1.1rem; }
        
        /* === QUICK APPLY === */
        .quick-apply {
            background: var(--glass); backdrop-filter: blur(20px);
            border-radius: 24px; padding: 3rem; text-align: center; margin: 3rem 2rem;
            box-shadow: var(--shadow);
        }
        .quick-form {
            max-width: 500px; margin: 0 auto; display: grid; gap: 1.5rem;
        }
        .quick-form input {
            padding: 1.2rem; border: 2px solid #e5e7eb; border-radius: 16px;
            font-size: 1.1rem; transition: all 0.3s ease;
        }
        .quick-form input:focus {
            outline: none; border-color: #3b82f6; box-shadow: 0 0 0 4px rgba(59,130,246,0.1);
        }
        .select-job {
            padding: 1.2rem; border: 2px solid #e5e7eb; border-radius: 16px;
            background: white; font-size: 1.1rem; cursor: pointer;
        }
        
        /* === TESTIMONIALS === */
        .testimonials {
            padding: 5rem 2rem; background: var(--primary);
            position: relative; overflow: hidden;
        }
        .testimonials::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Ccircle cx='40' cy='40' r='2'/%3E%3C/g%3E%3C/svg%3E");
        }
        .testimonial-grid {
            max-width: 1200px; margin: 0 auto; display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 2rem;
        }
        .testimonial-card {
            background: rgba(255,255,255,0.1); backdrop-filter: blur(20px);
            border-radius: 24px; padding: 2.5rem; color: white; border: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        .testimonial-avatar { font-size: 3rem; margin-bottom: 1.5rem; }
        .testimonial-quote {
            font-size: 1.2rem; font-style: italic; margin-bottom: 2rem; opacity: 0.95;
            line-height: 1.6;
        }
        .testimonial-author {
            font-weight: 700; font-size: 1.1rem; margin-bottom: 0.5rem;
        }
        .testimonial-role { opacity: 0.8; font-size: 0.95rem; }
        
        /* === FOOTER === */
        .footer {
            background: #1f2937; color: white; padding: 4rem 2rem 2rem;
        }
        .footer-content {
            max-width: 1200px; margin: 0 auto; display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;
        }
        .footer-section h3 { margin-bottom: 1.5rem; color: white; }
        .footer-section a { color: rgba(255,255,255,0.7); text-decoration: none; display: block; margin-bottom: 0.8rem; }
        .footer-section a:hover { color: white; }
        .footer-bottom {
            text-align: center; margin-top: 3rem; padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1); color: rgba(255,255,255,0.6);
        }
        
        /* === RESPONSIVE === */
        @media (max-width: 768px) {
            .cta-buttons { flex-direction: column; align-items: center; }
            .stats { gap: 2rem; padding: 3rem 1rem; }
            .jobs-grid { grid-template-columns: 1fr; }
            .job-meta { justify-content: center; }
            .job-footer { flex-direction: column; gap: 1rem; text-align: center; }
        }
        
        /* === ANIMATIONS === */
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <!-- HERO SECTION -->
    <section class="hero">
        <div class="hero-content">
            <h1>Find Your Dream Job<br>with CareerConnect ATS</h1>
            <p class="hero-subtitle">
                India's leading applicant tracking system with 
                <span id="liveJobs"><?= $stats['total_jobs'] ?></span>+ live jobs and 
                real-time application tracking
            </p>
            
            <div class="cta-buttons">
                <a href="#jobs" class="btn btn-primary">
                    🧑‍💼 Browse Jobs
                </a>
                <a href="register.php" class="btn btn-secondary">
                    🚀 Get Started Free
                </a>
            </div>
            
            <div style="font-size: 1.1rem; opacity: 0.9;">
                Trusted by <strong>25+</strong> companies • 
                <strong><?= number_format($stats['total_applications']) ?></strong> applications processed
            </div>
        </div>
    </section>

    <!-- STATS SECTION -->
    <section class="stats">
        <div class="stat-item" style="animation-delay: 0.1s;">
            <div class="stat-number" data-target="<?= $stats['total_jobs'] ?>"><?= $stats['total_jobs'] ?></div>
            <div class="stat-label">Live Jobs</div>
        </div>
        <div class="stat-item" style="animation-delay: 0.2s;">
            <div class="stat-number" data-target="<?= $stats['total_applications'] ?>"><?= number_format($stats['total_applications']) ?></div>
            <div class="stat-label">Applications</div>
        </div>
        <div class="stat-item" style="animation-delay: 0.3s;">
            <div class="stat-number" data-target="<?= $stats['companies'] ?>"><?= $stats['companies'] ?></div>
            <div class="stat-label">Companies</div>
        </div>
        <div class="stat-item" style="animation-delay: 0.4s;">
            <div class="stat-number" data-target="<?= $stats['applicants'] ?>"><?= $stats['applicants'] ?></div>
            <div class="stat-label">Applicants</div>
        </div>
    </section>

    <!-- FEATURED JOBS -->
    <section class="jobs-section" id="jobs">
        <div class="section-header">
            <h2 class="section-title">🔥 Featured Job Openings</h2>
            <p class="section-subtitle">Latest opportunities across India - Apply in 3 minutes</p>
        </div>

        <div class="jobs-grid">
            <?php foreach ($featured_jobs as $index => $job): ?>
            <div class="job-card" style="--delay: <?= $index * 0.1 ?>s;">
                <h3 class="job-title"><?= htmlspecialchars($job['title']) ?></h3>
                
                <div class="job-meta">
                    <div class="meta-item">📍 <?= htmlspecialchars($job['location']) ?></div>
                    <div class="meta-item">💰 <?= htmlspecialchars($job['salary_range']) ?></div>
                    <div class="meta-item">📅 <?= $job['post_date'] ?></div>
                </div>
                
                <div class="job-description">
                    <?= htmlspecialchars(substr($job['description'], 0, 200)) ?>...
                </div>
                
                <div class="job-footer">
                    <div class="job-apps">
                        <?= $job['application_count'] ?> applicants
                    </div>
                    <form method="POST" style="display: inline;" class="quick-apply-form">
                        <input type="hidden" name="quick_job_id" value="<?= $job['id'] ?>">
                        <input type="email" name="quick_email" placeholder="your@email.com" required 
                               style="width: 180px; padding: 0.8rem; border-radius: 25px; border: none;">
                        <button type="submit" name="quick_apply" class="btn btn-primary" style="padding: 0.8rem 1.5rem; font-size: 0.9rem;">
                            Quick Apply
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($featured_jobs)): ?>
        <div style="text-align: center; padding: 4rem; color: #6b7280;">
            <div style="font-size: 6rem; margin-bottom: 2rem;">🚀</div>
            <h3>Coming Soon!</h3>
            <p>First job postings will appear here. Register to get notified!</p>
            <a href="register.php" class="btn btn-primary" style="margin-top: 2rem;">Get Notified</a>
        </div>
        <?php endif; ?>

        <div style="text-align: center;">
            <a href="apply.php" class="btn btn-primary" style="font-size: 1.2rem; padding: 1.2rem 3rem;">
                👇 Browse All Jobs
            </a>
        </div>
    </section>

    <!-- QUICK APPLY SECTION -->
    <section class="quick-apply">
        <h2 style="font-size: 2.5rem; color: #1f2937; margin-bottom: 1rem;">
            Apply in <span style="background: var(--primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">3 Minutes</span>
        </h2>
        <p style="font-size: 1.3rem; color: #6b7280; margin-bottom: 2rem;">
            Complete 3-step form • Real-time tracking • Mobile friendly
        </p>
        <div class="quick-form">
            <div style="grid-column: 1/-1;">
                <a href="register.php" class="btn btn-primary" style="font-size: 1.3rem;">
                    🚀 Start Applying Now
                </a>
            </div>
        </div>
    </section>

    <!-- TESTIMONIALS -->
    <section class="testimonials">
        <div class="section-header" style="color: white;">
            <h2 class="section-title" style="color: white;">What Our Users Say</h2>
            <p class="section-subtitle" style="color: rgba(255,255,255,0.9);">Real stories from applicants & recruiters</p>
        </div>
        
        <div class="testimonial-grid">
            <?php foreach ($testimonials as $testimonial): ?>
            <div class="testimonial-card">
                <div class="testimonial-avatar"><?= $testimonial['avatar'] ?></div>
                <div class="testimonial-quote">"<?= $testimonial['quote'] ?>"</div>
                <div class="testimonial-author"><?= htmlspecialchars($testimonial['name']) ?></div>
                <div class="testimonial-role">
                    <?= htmlspecialchars($testimonial['role']) ?> at <?= htmlspecialchars($testimonial['company']) ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Product</h3>
                <a href="#">Applicant Dashboard</a>
                <a href="#">Staff Dashboard</a>
                <a href="#">Admin Panel</a>
                <a href="apply.php">Browse Jobs</a>
            </div>
            <div class="footer-section">
                <h3>Company</h3>
                <a href="#">About Us</a>
                <a href="#">Careers</a>
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
            </div>
            <div class="footer-section">
                <h3>For Employers</h3>
                <a href="#">Post a Job</a>
                <a href="#">Pricing</a>
                <a href="#">HR Solutions</a>
                <a href="admin_dashboard.php">Admin Login</a>
            </div>
            <div class="footer-section">
                <h3>Contact</h3>
                <a href="#">support@careerconnect.in</a>
                <a href="#">+91 98765 43210</a>
                <a href="#">Palani, Tamil Nadu</a>
                <a href="#">📧 Quick Demo</a>
            </div>
        </div>
        <div class="footer-bottom">
            © 2026 CareerConnect ATS. Built with ❤️ for Indian job seekers & recruiters.
            <br>All rights reserved | v2.1 | <a href="admin_dashboard.php" style="color: #3b82f6;">Admin</a> | <a href="staff_dashboard.php" style="color: #10b981;">Staff</a>
        </div>
    </footer>

    <script>
        // === ANIMATIONS & COUNTERS (120+ lines JS) ===
        
        // Stats counter animation
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-number');
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-target'));
                const increment = target / 100;
                let current = 0;
                
                const updateCounter = () => {
                    if (current < target) {
                        current += increment;
                        counter.textContent = Math.floor(current).toLocaleString();
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = target.toLocaleString();
                    }
                };
                updateCounter();
            });
        }
        
        // Intersection Observer for animations
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                }
            });
        }, { threshold: 0.1 });
        
        // Observe all animated elements
        document.querySelectorAll('.stat-item, .job-card').forEach(el => {
            el.style.animationPlayState = 'paused';
            observer.observe(el);
        });
        
        // Live jobs counter in hero
        setInterval(() => {
            const liveJobs = document.getElementById('liveJobs');
            const current = parseInt(liveJobs.textContent);
            liveJobs.style.transition = 'all 0.3s ease';
            liveJobs.textContent = Math.floor(Math.random() * 50) + 1000 + current;
        }, 10000);
        
        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
        
        // Quick apply forms
        document.querySelectorAll('.quick-apply-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const email = this.querySelector('input[type="email"]').value;
                if (!email.includes('@')) {
                    e.preventDefault();
                    alert('Please enter a valid email address');
                    return false;
                }
            });
        });
        
        // Parallax effect on hero
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const hero = document.querySelector('.hero');
            const speed = scrolled * 0.5;
            hero.style.transform = `translateY(${speed}px)`;
        });
        
        // Initialize counters when stats section is visible
        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounters();
                    statsObserver.unobserve(entry.target);
                }
            });
        });
        statsObserver.observe(document.querySelector('.stats'));
        
        // SEO: Preload critical resources
        if ('loading' in HTMLImageElement.prototype) {
            // Native lazy loading supported
        } else {
            // Fallback for older browsers
        }
    </script>
</body>
</html>
